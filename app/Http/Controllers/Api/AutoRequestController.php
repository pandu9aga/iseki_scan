<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AutoRequestLog;
use App\Models\Member;
use App\Models\PickingList;
use App\Models\RackPartStock;
use App\Models\Request as RequestModel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AutoRequestController extends Controller
{
    public function processPicking(Request $request)
    {
        $typeTractor = trim((string) $request->input('type_tractor', ''));
        $areasInput = $request->input('areas', $request->input('area'));

        if ($typeTractor === '' || empty($areasInput)) {
            return response()->json([
                'success' => false,
                'message' => 'type_tractor dan area wajib diisi.',
            ], 422);
        }

        // Normalisasi tipe traktor SXG324 / SXG327 agar cocok dengan kode di picking_lists
        $upperTractor = strtoupper($typeTractor);
        if (str_starts_with($upperTractor, 'SXG324') || str_starts_with($upperTractor, 'SXG327')) {
            $prefix = substr($upperTractor, 0, 6);
            $suffix = substr($upperTractor, 6);
            if (str_contains($suffix, 'K')) {
                $typeTractor = $prefix . 'KRE42S';
            } elseif (str_contains($suffix, 'G')) {
                $typeTractor = $prefix . 'GE42S';
            } else {
                $typeTractor = $prefix . 'E42S';
            }
        }

        $areas = is_array($areasInput) ? $areasInput : [$areasInput];
        $knownAreas = ['sub_assy', 'main_line', 'inspeksi', 'mowcol', 'transmisi', 'front_axle', 'sub_engine'];
        $normalizedAreas = [];
        foreach ($areas as $a) {
            $lower = strtolower(trim((string) $a));
            if ($lower === '') {
                continue;
            }
            $matched = $lower;
            foreach ($knownAreas as $ka) {
                if (str_contains($lower, $ka)) {
                    $matched = $ka;
                    break;
                }
            }
            $normalizedAreas[$matched] = true;
        }
        $areas = array_keys($normalizedAreas);

        $minPercent = 30;
        $activeAreas = [];
        $thresholdRules = [];
        try {
            $setting = DB::table('app_settings')->where('key', 'rack_stock_min_percent')->first();
            if ($setting) {
                $minPercent = (int) $setting->value;
            }
            $areaSetting = DB::table('app_settings')->where('key', 'rack_stock_active_areas')->first();
            if ($areaSetting) {
                $decoded = json_decode($areaSetting->value, true);
                if (is_array($decoded)) {
                    $activeAreas = array_map('strtoupper', $decoded);
                }
            }
            $rulesSetting = DB::table('app_settings')->where('key', 'rack_stock_threshold_rules')->first();
            if ($rulesSetting) {
                $decodedRules = json_decode($rulesSetting->value, true);
                if (is_array($decodedRules)) {
                    $thresholdRules = $decodedRules;
                }
            }
        } catch (\Throwable $e) {
            // fallback defaults
        }

        $pickingItems = PickingList::where('type_tractor', $typeTractor)
            ->whereIn('area', $areas)
            ->get();

        if ($pickingItems->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Tidak ada item di picking_lists untuk tipe traktor dan area tersebut.',
                'reduced' => 0,
                'requested' => 0,
                'skipped' => 0,
            ]);
        }

        $pronesMember = Member::where('Name_Member', 'prones2')->first();
        $idPrones = $pronesMember ? $pronesMember->Id_Member : 1;

        $now = Carbon::now();
        $nowDate = $now->format('Y-m-d');
        $nowTime = $now->format('H:i:s');

        $reducedCount = 0;
        $requestedCount = 0;
        $skippedCount = 0;
        $reducedDetails = [];
        $requestedDetails = [];
        $skippedDetails = [];

        foreach ($pickingItems as $item) {
            if (! in_array(strtoupper((string) $item->location), $activeAreas, true)) {
                continue;
            }

            $stock = RackPartStock::where('rack_no', $item->code_rack)
                ->where('rack', 'like', $item->location . '%')
                ->first();

            if (! $stock) {
                continue;
            }

            $newQty = max(0, (int) $stock->current_qty - (int) $item->qty_pick);
            $stock->update(['current_qty' => $newQty]);
            $reducedCount++;
            $reducedDetails[] = $item->code_rack . ' (-' . (int) $item->qty_pick . ', sisa: ' . $newQty . ')';

            if ($stock->max_qty <= 0) {
                continue;
            }

            $applicablePercent = $minPercent;
            foreach ($thresholdRules as $rule) {
                $rMin = (int) ($rule['min_qty'] ?? 0);
                $rMax = isset($rule['max_qty']) && $rule['max_qty'] !== null ? (int) $rule['max_qty'] : null;
                if ($stock->max_qty >= $rMin && ($rMax === null || $stock->max_qty <= $rMax)) {
                    $applicablePercent = (int) ($rule['percent'] ?? $minPercent);
                    break;
                }
            }

            $percentRemaining = ($newQty / $stock->max_qty) * 100;
            if ($percentRemaining > $applicablePercent) {
                continue;
            }

            if ($stock->qty_per_pack > 0) {
                $needed = max(0, (int) $stock->max_qty - $newQty);
                if ($stock->qty_per_pack > $stock->max_qty) {
                    $sumRequest = max(1, $needed);
                } else {
                    $packCount = (int) floor($needed / (int) $stock->qty_per_pack);
                    if ($packCount < 1) {
                        $packCount = 1;
                    }
                    $sumRequest = $packCount * (int) $stock->qty_per_pack;
                }
            } else {
                $sumRequest = max(1, (int) round((int) $stock->max_qty * 0.5));
            }

            // Cek apakah sudah ada request aktif (Waiting, Shipping, dll / selain Done)
            $existingRequest = RequestModel::where('Code_Rack', $item->code_rack)
                ->whereNotIn('Status_Request', ['Done', 'done', 'Selesai', 'Finish'])
                ->orderBy('Id_Request', 'desc')
                ->first();

            if ($existingRequest) {
                AutoRequestLog::create([
                    'log_date' => $nowDate,
                    'log_time' => $nowTime,
                    'code_rack' => $item->code_rack,
                    'item_code' => $stock->item_code ?? $item->item_code,
                    'part_name' => $stock->part_name ?? $item->part_name,
                    'area' => $item->area,
                    'location' => $item->location,
                    'type_tractor' => $typeTractor,
                    'current_qty' => $newQty,
                    'max_qty' => $stock->max_qty,
                    'qty_per_pack' => $stock->qty_per_pack,
                    'suggested_sum_request' => $sumRequest,
                    'status' => 'skipped',
                    'reason' => 'Sudah ada request berstatus ' . $existingRequest->Status_Request,
                    'id_request' => $existingRequest->Id_Request,
                ]);
                $skippedCount++;
                $skippedDetails[] = $item->code_rack . ' (' . $existingRequest->Status_Request . ')';
                continue;
            }

            $newReq = RequestModel::create([
                'Day_Request' => $nowDate,
                'Time_Request' => $nowTime,
                'Code_Item_Rack' => $stock->item_code ?? $item->item_code ?? '-',
                'Code_Rack' => $item->code_rack,
                'Id_User' => $idPrones,
                'Status_Request' => 'Waiting',
                'Sum_Request' => $sumRequest,
                'Area_Request' => $item->area,
            ]);

            AutoRequestLog::create([
                'log_date' => $nowDate,
                'log_time' => $nowTime,
                'code_rack' => $item->code_rack,
                'item_code' => $stock->item_code ?? $item->item_code,
                'part_name' => $stock->part_name ?? $item->part_name,
                'area' => $item->area,
                'location' => $item->location,
                'type_tractor' => $typeTractor,
                'current_qty' => $newQty,
                'max_qty' => $stock->max_qty,
                'qty_per_pack' => $stock->qty_per_pack,
                'suggested_sum_request' => $sumRequest,
                'status' => 'requested',
                'reason' => 'Auto request berhasil dibuat',
                'id_request' => $newReq->Id_Request,
            ]);
            $requestedCount++;
            $requestedDetails[] = $item->code_rack . ' (Req: ' . $sumRequest . ')';
        }

        return response()->json([
            'success' => true,
            'message' => "Proses selesai: $reducedCount rak dikurangi, $requestedCount auto-request dibuat, $skippedCount dilewati.",
            'reduced' => $reducedCount,
            'requested' => $requestedCount,
            'skipped' => $skippedCount,
            'details' => [
                'reduced' => $reducedDetails,
                'requested' => $requestedDetails,
                'skipped' => $skippedDetails,
            ],
        ]);
    }
}
