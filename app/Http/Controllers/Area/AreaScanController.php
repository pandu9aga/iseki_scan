<?php

namespace App\Http\Controllers\Area;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Mistake;
use App\Models\Rack;
use App\Models\Record;
use App\Models\Request as RequestModel;
use App\Models\Urgent;
use App\Models\User;
use App\Models\WaQueue;
use App\Models\Withdrawal;
use App\Models\StockItem;
use Carbon\Carbon;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class AreaScanController extends Controller
{
    public function index()
    {
        return view('areas.scan');
    }

    public function marshallingEmpty(HttpRequest $request)
    {
        $codeRack = $request->input('code_rack');
        $idMember = $request->input('id_member');
        $sequenceNoRecord = $request->input('sequence_no_record');
        $idTypeUser = 4;
        $now = $request->filled('time_urgent')
            ? Carbon::parse($request->input('time_urgent'))
            : Carbon::now();
        $nowDate = $now->format('Y-m-d');
        $nowTime = $now->format('Y-m-d H:i:s');

        // Pengecekan switch penutupan request part urgent
        if (Urgent::isUrgentClosed()) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur request part urgent saat ini sedang ditutup. Data tidak diinsert.',
                'closed' => true,
            ]);
        }

        if (! $codeRack) {
            return response()->json(['success' => false, 'message' => 'Code Rack tidak boleh kosong']);
        }

        if (! $idMember) {
            return response()->json(['success' => false, 'message' => 'ID Member tidak boleh kosong']);
        }

        $reporter = DB::connection('rifa')->table('employees')->find($idMember);
        $reporterName = $reporter ? $reporter->nama : 'Marshalling User';

        $recentUrgent = Urgent::where('Code_Rack', $codeRack)
            ->where('Time_Urgent', '>=', Carbon::now()->subSeconds(5)->format('Y-m-d H:i:s'))
            ->first();

        if ($recentUrgent) {
            return response()->json(['success' => true, 'message' => 'Scan sedang diproses atau sudah berhasil (Double Input dicegah).']);
        }

        $checkDuplicateToday = function ($targetPicMemberId = null) use ($codeRack) {
            // Cek apakah rak ini sudah pernah dilaporkan urgent hari ini di iseki_scan oleh siapa pun (baik member iseki_scan maupun marshalling)
            return Urgent::where('Code_Rack', $codeRack)
                ->whereDate('Time_Urgent', Carbon::today())
                ->exists();
        };

        $qcOverride = false;
        $telatReturnRackOverride = false;
        $stockOverride = false;
        $rackForOverride = Rack::where('Code_Rack', $codeRack)->first();
        if ($rackForOverride) {
            $activeWithdrawal = Withdrawal::where('Code_Item_Withdrawal', $rackForOverride->Code_Item_Rack)
                ->whereNull('Date_Return')
                ->orderBy('Id_Withdrawal', 'desc')
                ->first();
            if ($activeWithdrawal) {
                if (($activeWithdrawal->Arrive_Qc || $activeWithdrawal->Oke_Receiving) && !$activeWithdrawal->Finish_Receiving) {
                    $qcOverride = true;
                } elseif ($activeWithdrawal->Finish_Receiving) {
                    $telatReturnRackOverride = true;
                }
            }
        }
        $stockItemCheck = StockItem::where('Code_Rack_Stock_Item', $codeRack)->first();
        if ($stockItemCheck) {
            $stockOverride = true;
        }

        $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($request->input('area'));
        $waitingRequest = \App\Http\Controllers\Helper\AreaRackHelper::findActiveRequestForLocation($codeRack, $locPrefix);

        $marshallingUrgentFields = [
            'Is_Marshalling' => 1,
            'Sequence_No_Record' => $sequenceNoRecord,
            'Area_Urgent' => $locPrefix,
        ];

        // ============================================================
        // PRIORITAS 1: Request berstatus QC (label dari MC) → salah MC
        // ============================================================
        if ($waitingRequest && $waitingRequest->Qc_Request !== null) {
            $bossMcMember = Member::where('Name_Member', 'Boss MC')->first();
            if ($bossMcMember && $bossMcMember->Status_Non_Active == 1) {
                $systemMember = Member::where('Name_Member', 'system')->first();
                $idMcPic = $systemMember ? $systemMember->Id_Member : 35;
                $nameMcPic = 'system';
            } else {
                $idMcPic = $bossMcMember ? $bossMcMember->Id_Member : 32;
                $nameMcPic = 'Boss MC';
            }

            if ($checkDuplicateToday()) {
                return response()->json(['success' => false, 'message' => 'Double Input dicegah (Sudah ada laporan urgent untuk Kode Rak ini hari ini di iseki_scan).']);
            }

            $namePartQc = $rackForOverride ? ($rackForOverride->Name_Item_Rack ?? '-') : '-';
            $codeItemQc = $rackForOverride ? ($rackForOverride->Code_Item_Rack ?? '-') : '-';

            $mistake = Mistake::create([
                'Id_Request' => $waitingRequest->Id_Request,
                'PIC' => $nameMcPic,
                'Category_Mistake' => 'cek kualitas',
                'Day_Mistake' => $nowDate,
                'Status_Mistake' => 0,
            ]);

            Urgent::create(array_merge([
                'Id_User' => $idMember,
                'Id_Type_User' => $idTypeUser,
                'Code_Rack' => $codeRack,
                'Id_Request' => $waitingRequest->Id_Request,
                'Id_Member' => $idMcPic,
                'Time_Urgent' => $nowTime,
                'Id_Mistake' => $mistake->Id_Mistake,
            ], $marshallingUrgentFields));

            $this->queueWaMessage([
                'time_urgent' => $nowTime,
                'code_rack' => $codeRack,
                'pic' => $nameMcPic,
                'reporter' => $reporterName,
                'code_item' => $codeItemQc,
                'name_part' => $namePartQc,
                'sum_request' => $waitingRequest->Sum_Request,
                'category' => 'cek kualitas',
                'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
            ]);

            return response()->json(['success' => true, 'message' => 'Scan Code Rack '.$codeRack.' berhasil diproses (Cek Kualitas).']);
        }

        if ($stockOverride || $qcOverride || $telatReturnRackOverride) {
            if ($stockOverride) {
                $category = 'stock';
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRecordPic($codeRack);
                $displayCategory = 'STOCK';
                $badgeClass = 'secondary';
            } elseif ($qcOverride) {
                $category = 'telat qc';
                $systemMemberQc = Member::where('Name_Member', 'system')->first();
                $idMemberTarget = $systemMemberQc ? $systemMemberQc->Id_Member : 35;
                $nameMemberTarget = 'QC';
                $displayCategory = 'TELAT QC';
                $badgeClass = 'pink';
            } else {
                $category = 'telat return rack';
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRecordPic($codeRack);
                $displayCategory = 'TELAT RETURN RACK';
                $badgeClass = 'secondary';
            }

            if ($checkDuplicateToday()) {
                return response()->json(['success' => false, 'message' => 'Double Input dicegah (Sudah ada laporan urgent untuk Kode Rak ini hari ini di iseki_scan).']);
            }

            $namePart = $rackForOverride ? ($rackForOverride->Name_Item_Rack ?? '-') : '-';
            $codeItem = $rackForOverride ? ($rackForOverride->Code_Item_Rack ?? '-') : '-';

            $idRequest = $waitingRequest ? $waitingRequest->Id_Request : null;
            $isWithdrawal = false;

            if (($qcOverride || $telatReturnRackOverride) && $activeWithdrawal) {
                $idRequest = $activeWithdrawal->Id_Withdrawal;
                $isWithdrawal = true;
            }

            $mistake = Mistake::create([
                'Id_Request' => $idRequest,
                'PIC' => $nameMemberTarget,
                'Category_Mistake' => $category,
                'Day_Mistake' => $nowDate,
                'Status_Mistake' => 0,
                'Is_Withdrawal' => $isWithdrawal,
            ]);

            Urgent::create(array_merge([
                'Id_User' => $idMember,
                'Id_Type_User' => $idTypeUser,
                'Code_Rack' => $codeRack,
                'Id_Request' => $idRequest,
                'Id_Member' => $idMemberTarget,
                'Time_Urgent' => $nowTime,
                'Id_Mistake' => $mistake->Id_Mistake,
            ], $marshallingUrgentFields));

            if ($category !== 'stock') {
                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameMemberTarget,
                    'reporter' => $reporterName,
                    'code_item' => $codeItem,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest ? $waitingRequest->Sum_Request : '-',
                    'category' => $category,
                    'time_request' => $waitingRequest ? ($waitingRequest->Day_Request.' '.$waitingRequest->Time_Request) : '-',
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Scan Code Rack '.$codeRack.' berhasil diproses.']);
        }

        if ($waitingRequest) {
            $rackModel = Rack::where('Code_Rack', $codeRack)->first();
            $namePart = $rackModel ? ($rackModel->Name_Item_Rack ?? '-') : '-';
            $idRequest = $waitingRequest->Id_Request;

            $requestDate = Carbon::parse($waitingRequest->Day_Request)->startOfDay();
            $urgentDate = Carbon::parse($nowDate)->startOfDay();
            $readyDate = $waitingRequest->Ready_Request !== null ? Carbon::parse($waitingRequest->Ready_Request)->startOfDay() : null;

            $readyFast = $readyDate !== null && $readyDate->lessThan(\App\Models\SpecialDate::addWorkdays($requestDate, 2));
            $pastReady1 = $readyDate !== null && $urgentDate->greaterThanOrEqualTo(\App\Models\SpecialDate::addWorkdays($readyDate, 1));
            $pastReq2 = $urgentDate->greaterThanOrEqualTo(\App\Models\SpecialDate::addWorkdays($requestDate, 2));

            if ($readyFast && $pastReady1) {
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRecordPic($codeRack);

                if ($checkDuplicateToday($idMemberTarget)) {
                    return response()->json(['success' => false, 'message' => 'Double Input dicegah (Sudah ada laporan urgent untuk Kode Rak ini hari ini di iseki_scan).']);
                }

                $category = 'telat supply';
                $manualDetail = null;

                $mistake = Mistake::create([
                    'Id_Request' => $idRequest,
                    'PIC' => $nameMemberTarget,
                    'Category_Mistake' => $category,
                    'Day_Mistake' => $nowDate,
                    'Status_Mistake' => 0,
                ]);

                Urgent::create(array_merge([
                    'Id_User' => $idMember,
                    'Id_Type_User' => $idTypeUser,
                    'Code_Rack' => $codeRack,
                    'Id_Request' => $idRequest,
                    'Id_Member' => $idMemberTarget,
                    'Time_Urgent' => $nowTime,
                    'Id_Mistake' => $mistake->Id_Mistake,
                ], $marshallingUrgentFields));

                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameMemberTarget,
                    'reporter' => $reporterName,
                    'code_item' => $waitingRequest->Code_Item_Rack,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest->Sum_Request,
                    'category' => $category,
                    'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
                ]);

                $pic = $nameMemberTarget;

            } elseif (($readyDate !== null && !$readyFast) || ($readyDate === null && $pastReq2)) {
                $bossMcMember = Member::where('Name_Member', 'Boss MC')->first();
                if ($bossMcMember && $bossMcMember->Status_Non_Active == 1) {
                    $systemMember = Member::where('Name_Member', 'system')->first();
                    $idBossMc = $systemMember ? $systemMember->Id_Member : 35;
                    $nameBossMc = 'system';
                } else {
                    $idBossMc = $bossMcMember ? $bossMcMember->Id_Member : 32;
                    $nameBossMc = 'Boss MC';
                }

                if ($checkDuplicateToday()) {
                    return response()->json(['success' => false, 'message' => 'Double Input dicegah (Sudah ada scan untuk Kode Rak oleh Anda hari ini).']);
                }

                $category = 'telat supply mc';
                $manualDetail = null;
                if ($waitingRequest->Production_Area_Request !== null) {
                    $category = 'lain-lain';
                    $manualDetail = 'produksi';
                } elseif ($waitingRequest->Design_Changes_Request !== null) {
                    $category = 'perubahan desain';
                } elseif ($waitingRequest->Shipping_Request !== null) {
                    $category = 'shipping';
                }

                $mistake = Mistake::create([
                    'Id_Request' => $idRequest,
                    'PIC' => $nameBossMc,
                    'Category_Mistake' => $category,
                    'Manual_Category_Detail' => $manualDetail,
                    'Day_Mistake' => $nowDate,
                    'Status_Mistake' => 0,
                ]);

                Urgent::create(array_merge([
                    'Id_User' => $idMember,
                    'Id_Type_User' => $idTypeUser,
                    'Code_Rack' => $codeRack,
                    'Id_Request' => $idRequest,
                    'Id_Member' => $idBossMc,
                    'Time_Urgent' => $nowTime,
                    'Id_Mistake' => $mistake->Id_Mistake,
                ], $marshallingUrgentFields));

                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameBossMc,
                    'reporter' => $reporterName,
                    'code_item' => $waitingRequest->Code_Item_Rack,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest->Sum_Request,
                    'category' => $category,
                    'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
                ]);

                $pic = $nameBossMc;

            } else {
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRequestPic($codeRack);

                if ($checkDuplicateToday($idMemberTarget)) {
                    return response()->json(['success' => false, 'message' => 'Double Input dicegah (Sudah ada scan untuk Kode Rak & PIC yang sama hari ini).']);
                }

                $reporterLower = strtolower($reporterName);

                $category = 'telat request';
                $manualDetail = null;

                if (str_starts_with(strtoupper($codeRack), 'LO') && (
                    str_contains($reporterLower, 'transmisi') ||
                    str_contains($reporterLower, 'subengine') ||
                    str_contains($reporterLower, 'sub engine') ||
                    str_contains($reporterLower, 'mower')
                )) {
                    $category = 'store tengah';
                }

                $mistake = Mistake::create([
                    'Id_Request' => $idRequest,
                    'PIC' => $nameMemberTarget,
                    'Category_Mistake' => $category,
                    'Day_Mistake' => $nowDate,
                    'Status_Mistake' => 0,
                ]);

                Urgent::create(array_merge([
                    'Id_User' => $idMember,
                    'Id_Type_User' => $idTypeUser,
                    'Code_Rack' => $codeRack,
                    'Id_Request' => $idRequest,
                    'Id_Member' => $idMemberTarget,
                    'Time_Urgent' => $nowTime,
                    'Id_Mistake' => $mistake->Id_Mistake,
                ], $marshallingUrgentFields));

                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameMemberTarget,
                    'reporter' => $reporterName,
                    'code_item' => $waitingRequest->Code_Item_Rack,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest->Sum_Request,
                    'category' => $category,
                    'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
                ]);

                $pic = $nameMemberTarget;
            }

            $cat = strtolower($category ?? 'telat supply');
            $mDetail = strtolower($manualDetail ?? '');

            $displayCategory = strtoupper($cat);
            $badgeClass = 'secondary';

            if ($cat == 'perubahan desain') {
                $displayCategory = 'DESIGN CHANGE';
                $badgeClass = 'warning';
            } elseif ($cat == 'shipping') {
                $displayCategory = 'SHIPPING';
                $badgeClass = 'info';
            } elseif ($cat == 'lain-lain' && $mDetail == 'produksi') {
                $displayCategory = 'PRODUCTION';
                $badgeClass = 'primary';
            } elseif ($cat == 'telat supply' || $cat == 'telat request' || $cat == 'telat supply mc' || $cat == 'store tengah') {
                $badgeClass = 'secondary';
            }

            $scanSuccessData = [
                'category' => $displayCategory,
                'badge_class' => $badgeClass,
                'time_request' => $waitingRequest->Time_Request,
                'sum_request' => $waitingRequest->Sum_Request,
                'pic' => $pic,
                'code_rack' => $codeRack,
            ];

            return response()->json(['success' => true, 'message' => 'Scan Code Rack '.$codeRack.' berhasil diproses.', 'data' => $scanSuccessData]);

        } else {
            [$idMemberTarget, $nameMemberTarget] = $this->getLastRequestPic($codeRack);

            if ($checkDuplicateToday($idMemberTarget)) {
                return response()->json(['success' => false, 'message' => 'Double Input dicegah (Sudah ada laporan urgent untuk Kode Rak ini hari ini di iseki_scan).']);
            }

            $lastReq = RequestModel::where('Code_Rack', $codeRack)->orderBy('Id_Request', 'desc')->first();
            $sumRequest = 1;
            if ($lastReq && $lastReq->Sum_Request) {
                $sumRequest = $lastReq->Sum_Request;
            }

            $rack = Rack::where('Code_Rack', $codeRack)->first();
            $codeItemRack = $rack ? $rack->Code_Item_Rack : ($lastReq ? $lastReq->Code_Item_Rack : null);

            if (! $codeItemRack) {
                return response()->json(['success' => false, 'message' => 'Kode Rack "'.$codeRack.'" tidak ditemukan di Data Rack. Silakan cek kembali atau hubungi Admin.']);
            }

            $reporterLower = strtolower($reporterName);
            $urgentCategory = 'telat request';

            if (str_starts_with(strtoupper($codeRack), 'LO') && (
                str_contains($reporterLower, 'transmisi') ||
                str_contains($reporterLower, 'subengine') ||
                str_contains($reporterLower, 'sub engine') ||
                str_contains($reporterLower, 'mower')
            )) {
                $urgentCategory = 'store tengah';
            }

            $idRequestNew = null;
            if ($urgentCategory !== 'store tengah') {
                $systemMember = Member::where('Name_Member', 'system')->first();
                $idSystem = $systemMember ? $systemMember->Id_Member : 35;

                $newReq = new RequestModel;
                $newReq->Day_Request = $nowDate;
                $newReq->Time_Request = $nowTime;
                $newReq->Code_Item_Rack = $codeItemRack;
                $newReq->Code_Rack = $codeRack;
                $newReq->Id_User = $idSystem;
                $newReq->Status_Request = 'Waiting';
                $newReq->Sum_Request = $sumRequest;
                $newReq->Urgent_Request = 1;
                if ($locPrefix) {
                    $newReq->Area_Request = $locPrefix;
                }
                $newReq->save();

                $idRequestNew = $newReq->Id_Request;
            } else {
                $idRequestNew = $lastReq ? $lastReq->Id_Request : null;
            }

            $mistake = Mistake::create([
                'Id_Request' => $idRequestNew,
                'PIC' => $nameMemberTarget,
                'Category_Mistake' => $urgentCategory,
                'Day_Mistake' => $nowDate,
                'Status_Mistake' => 0,
            ]);

            Urgent::create(array_merge([
                'Id_User' => $idMember,
                'Id_Type_User' => $idTypeUser,
                'Code_Rack' => $codeRack,
                'Id_Request' => $idRequestNew,
                'Id_Member' => $idMemberTarget,
                'Time_Urgent' => $nowTime,
                'Id_Mistake' => $mistake->Id_Mistake,
            ], $marshallingUrgentFields));

            $namePart = $rack ? ($rack->Name_Item_Rack ?? '-') : '-';
            $this->queueWaMessage([
                'time_urgent' => $nowTime,
                'code_rack' => $codeRack,
                'pic' => $nameMemberTarget,
                'reporter' => $reporterName,
                'code_item' => $codeItemRack,
                'name_part' => $namePart,
                'sum_request' => $sumRequest,
                'category' => $urgentCategory,
                'time_request' => $nowTime,
            ]);

            $dispCat = strtoupper($urgentCategory);
            $dispBadge = 'secondary';

            $scanSuccessData = [
                'category' => $dispCat,
                'badge_class' => $dispBadge,
                'time_request' => $nowTime,
                'sum_request' => $sumRequest,
                'pic' => $nameMemberTarget,
                'code_rack' => $codeRack,
            ];

            return response()->json(['success' => true, 'message' => 'Scan Code Rack '.$codeRack.' berhasil diproses.', 'data' => $scanSuccessData]);
        }
    }

    public function process(HttpRequest $request)
    {
        $codeRack = $request->input('Code_Rack');
        $idUserLogged = session('Id_User'); // ID_User of type 4 logged in
        $now = $request->filled('time_urgent')
            ? Carbon::parse($request->input('time_urgent'))
            : Carbon::now();
        $nowDate = $now->format('Y-m-d');
        $nowTime = $now->format('Y-m-d H:i:s');

        // Pengecekan switch penutupan request part urgent
        if (Urgent::isUrgentClosed()) {
            return redirect()->back()->with('error', 'Fitur scan part urgent saat ini sedang ditutup.');
        }

        if (! $codeRack) {
            return redirect()->back()->with('error', 'Code Rack tidak boleh kosong');
        }

        // Mencegah double input dalam rentang waktu 5 detik
        $recentUrgent = Urgent::where('Code_Rack', $codeRack)
            ->where('Time_Urgent', '>=', Carbon::now()->subSeconds(5)->format('Y-m-d H:i:s'))
            ->first();

        if ($recentUrgent) {
            return redirect()->back()->with('success', 'Scan sedang diproses atau sudah berhasil (Double Input dicegah).');
        }

        // Helper function to check for duplicates today during business hours (07:00 - 17:00)
        $checkDuplicateToday = function () use ($codeRack, $idUserLogged) {
            if (Carbon::now()->between('07:00', '17:00')) {
                $exists = Urgent::where('Code_Rack', $codeRack)
                    ->whereDate('Time_Urgent', Carbon::today())
                    ->where('Id_User', $idUserLogged)
                    ->where('Id_Type_User', session('Id_Type_User'))
                    ->exists();

                if ($exists) {
                    return true;
                }
            }
            return false;
        };

        // Check for QC withdrawal and Stock item overrides
        $qcOverride = false;
        $telatReturnRackOverride = false;
        $stockOverride = false;
        $rackForOverride = Rack::where('Code_Rack', $codeRack)->first();
        if ($rackForOverride) {
            // Check if item is in active QC withdrawal (not yet returned)
            $activeWithdrawal = Withdrawal::where('Code_Item_Withdrawal', $rackForOverride->Code_Item_Rack)
                ->whereNull('Date_Return')
                ->orderBy('Id_Withdrawal', 'desc')
                ->first();
            if ($activeWithdrawal) {
                if (($activeWithdrawal->Arrive_Qc || $activeWithdrawal->Oke_Receiving) && !$activeWithdrawal->Finish_Receiving) {
                    // Hanya salah QC jika status sudah "ditaruh di QC" atau "diterima QC" tapi belum selesai
                    $qcOverride = true;
                } elseif ($activeWithdrawal->Finish_Receiving) {
                    // QC sudah selesai tapi belum dikembalikan DST = salah DST
                    $telatReturnRackOverride = true;
                }
                // Jika belum ditaruh/diterima QC, jangan override
                // Biarkan jatuh ke logika request status biasa (telat supply, telat mc, dll)
            }
        }
        // Check if Code_Rack is in stock_items
        $stockItemCheck = StockItem::where('Code_Rack_Stock_Item', $codeRack)->first();
        if ($stockItemCheck) {
            $stockOverride = true;
        }

        // Cari waiting request yang ada (TIDAK buat baru di sini)
        $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($request->input('area'));
        $waitingRequest = \App\Http\Controllers\Helper\AreaRackHelper::findActiveRequestForLocation($codeRack, $locPrefix);

        // ============================================================
        // PRIORITAS 1: Request berstatus QC (label dari MC) → salah MC
        // ============================================================
        if ($waitingRequest && $waitingRequest->Qc_Request !== null) {
            $bossMcMember = Member::where('Name_Member', 'Boss MC')->first();
            if ($bossMcMember && $bossMcMember->Status_Non_Active == 1) {
                $systemMember = Member::where('Name_Member', 'system')->first();
                $idMcPic = $systemMember ? $systemMember->Id_Member : 35;
                $nameMcPic = 'system';
            } else {
                $idMcPic = $bossMcMember ? $bossMcMember->Id_Member : 32;
                $nameMcPic = 'Boss MC';
            }

            if ($checkDuplicateToday()) {
                return redirect()->back()->with('error', 'Double Input dicegah (Sudah ada scan untuk Kode Rak oleh Anda hari ini).');
            }

            $namePartQc = $rackForOverride ? ($rackForOverride->Name_Item_Rack ?? '-') : '-';
            $codeItemQc = $rackForOverride ? ($rackForOverride->Code_Item_Rack ?? '-') : '-';

            $mistake = Mistake::create([
                'Id_Request' => $waitingRequest->Id_Request,
                'PIC' => $nameMcPic,
                'Category_Mistake' => 'cek kualitas',
                'Day_Mistake' => $nowDate,
                'Status_Mistake' => 0,
            ]);

            Urgent::create([
                'Id_User' => $idUserLogged,
                'Id_Type_User' => session('Id_Type_User'),
                'Code_Rack' => $codeRack,
                'Id_Request' => $waitingRequest->Id_Request,
                'Id_Member' => $idMcPic,
                'Time_Urgent' => $nowTime,
                'Id_Mistake' => $mistake->Id_Mistake,
            ]);

            $reporter = User::find($idUserLogged);
            $this->queueWaMessage([
                'time_urgent' => $nowTime,
                'code_rack' => $codeRack,
                'pic' => $nameMcPic,
                'reporter' => $reporter ? $reporter->Name_User : 'Area User',
                'code_item' => $codeItemQc,
                'name_part' => $namePartQc,
                'sum_request' => $waitingRequest->Sum_Request,
                'category' => 'cek kualitas',
                'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
            ]);

            return redirect()->back()->with([
                'success' => 'Urgent Scan Code Rack '.$codeRack.' berhasil diproses (Cek Kualitas).',
                'scan_success_data' => [
                    'category' => 'CEK KUALITAS',
                    'badge_class' => 'danger',
                    'time_request' => $waitingRequest->Time_Request,
                    'sum_request' => $waitingRequest->Sum_Request,
                    'pic' => $nameMcPic,
                    'code_rack' => $codeRack,
                ],
            ]);
        }

        // ============================================================
        // PRIORITAS 2: Stock → PRIORITAS 3: QC/Return Rack
        // Jika terdeteksi, langsung proses & return (early return)
        // ============================================================
        if ($stockOverride || $qcOverride || $telatReturnRackOverride) {
            if ($stockOverride) {
                $category = 'stock';
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRecordPic($codeRack);
                $displayCategory = 'STOCK';
                $badgeClass = 'secondary';
            } elseif ($qcOverride) {
                $category = 'telat qc';
                $systemMemberQc = Member::where('Name_Member', 'system')->first();
                $idMemberTarget = $systemMemberQc ? $systemMemberQc->Id_Member : 35;
                $nameMemberTarget = 'QC';
                $displayCategory = 'TELAT QC';
                $badgeClass = 'pink';
            } else {
                $category = 'telat return rack';
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRecordPic($codeRack);
                $displayCategory = 'TELAT RETURN RACK';
                $badgeClass = 'secondary';
            }

            if ($checkDuplicateToday()) {
                return redirect()->back()->with('error', 'Double Input dicegah (Sudah ada scan untuk Kode Rak oleh Anda hari ini).');
            }

            $namePart = $rackForOverride ? ($rackForOverride->Name_Item_Rack ?? '-') : '-';
            $codeItem = $rackForOverride ? ($rackForOverride->Code_Item_Rack ?? '-') : '-';

            $idRequest = $waitingRequest ? $waitingRequest->Id_Request : null;
            $isWithdrawal = false;

            if (($qcOverride || $telatReturnRackOverride) && $activeWithdrawal) {
                $idRequest = $activeWithdrawal->Id_Withdrawal;
                $isWithdrawal = true;
            }

            $mistake = Mistake::create([
                'Id_Request' => $idRequest,
                'PIC' => $nameMemberTarget,
                'Category_Mistake' => $category,
                'Day_Mistake' => $nowDate,
                'Status_Mistake' => 0,
                'Is_Withdrawal' => $isWithdrawal,
            ]);

            Urgent::create([
                'Id_User' => $idUserLogged,
                'Id_Type_User' => session('Id_Type_User'),
                'Code_Rack' => $codeRack,
                'Id_Request' => $idRequest,
                'Id_Member' => $idMemberTarget,
                'Time_Urgent' => $nowTime,
                'Id_Mistake' => $mistake->Id_Mistake,
            ]);

            if ($category !== 'stock') {
                $reporter = User::find($idUserLogged);
                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameMemberTarget,
                    'reporter' => $reporter ? $reporter->Name_User : 'Area User',
                    'code_item' => $codeItem,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest ? $waitingRequest->Sum_Request : '-',
                    'category' => $category,
                    'time_request' => $waitingRequest ? ($waitingRequest->Day_Request.' '.$waitingRequest->Time_Request) : '-',
                ]);
            }

            return redirect()->back()->with([
                'success' => 'Scan Code Rack '.$codeRack.' berhasil diproses.',
                'scan_success_data' => [
                    'category' => $displayCategory,
                    'badge_class' => $badgeClass,
                    'time_request' => $waitingRequest ? $waitingRequest->Time_Request : $nowTime,
                    'sum_request' => $waitingRequest ? $waitingRequest->Sum_Request : '-',
                    'pic' => $nameMemberTarget,
                    'code_rack' => $codeRack,
                ],
            ]);
        }

        // ============================================================
        // PRIORITAS 3: Cek Status Request (seperti biasa, tanpa override)
        // ============================================================
        if ($waitingRequest) {
            $rackModel = Rack::where('Code_Rack', $codeRack)->first();
            $namePart = $rackModel ? ($rackModel->Name_Item_Rack ?? '-') : '-';
            $idRequest = $waitingRequest->Id_Request;

            $requestDate = Carbon::parse($waitingRequest->Day_Request)->startOfDay();
            $urgentDate = Carbon::parse($nowDate)->startOfDay();
            $readyDate = $waitingRequest->Ready_Request !== null ? Carbon::parse($waitingRequest->Ready_Request)->startOfDay() : null;

            $readyFast = $readyDate !== null && $readyDate->lessThan(\App\Models\SpecialDate::addWorkdays($requestDate, 2));
            $pastReady1 = $readyDate !== null && $urgentDate->greaterThanOrEqualTo(\App\Models\SpecialDate::addWorkdays($readyDate, 1));
            $pastReq2 = $urgentDate->greaterThanOrEqualTo(\App\Models\SpecialDate::addWorkdays($requestDate, 2));

            if ($readyFast && $pastReady1) {
                // MC cepat bikin ready (< request+2wd), barang siap ≥ 1 hari kerja → supplier tidak ambil
                // "jika Ready_Request not null, maka cari Id_Member rata-rata di records untuk Code_Rack yang sama"
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRecordPic($codeRack);

                if ($checkDuplicateToday($idMemberTarget)) {
                    return redirect()->back()->with('error', 'Double Input dicegah (Sudah ada scan untuk Kode Rak & PIC yang sama hari ini).');
                }

                $category = 'telat supply';
                $manualDetail = null;



                // "insert di mistakes category telat supply dengan Id_Member tersebut"
                $mistake = Mistake::create([
                    'Id_Request' => $idRequest,
                    'PIC' => $nameMemberTarget,
                    'Category_Mistake' => $category,
                    'Day_Mistake' => $nowDate,
                    'Status_Mistake' => 0,
                ]);

                // "insert di urgents Id_Member itu juga"
                $urgent = Urgent::create([
                    'Id_User' => $idUserLogged,
                    'Id_Type_User' => session('Id_Type_User'),
                    'Code_Rack' => $codeRack,
                    'Id_Request' => $idRequest,
                    'Id_Member' => $idMemberTarget,
                    'Time_Urgent' => $nowTime,
                    'Id_Mistake' => $mistake->Id_Mistake,
                ]);

                // Queue WA notification
                $reporter = User::find($idUserLogged);
                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameMemberTarget,
                    'reporter' => $reporter ? $reporter->Name_User : 'Area User',
                    'code_item' => $waitingRequest->Code_Item_Rack,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest->Sum_Request,
                    'category' => $category,
                    'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
                ]);

                $pic = $nameMemberTarget;

            } elseif (($readyDate !== null && !$readyFast) || ($readyDate === null && $pastReq2)) {
                // MC lambat (Ready ≥ request+2wd) ATAU Ready tidak pernah dibuat & urgent ≥ request+2wd
                // "sedangkan jika status ready null maka insert ke urgents dan mistakes nya menggunakan Id_member dengan nama Boss MC"
                $bossMcMember = Member::where('Name_Member', 'Boss MC')->first();
                // Check if Boss MC is inactive
                if ($bossMcMember && $bossMcMember->Status_Non_Active == 1) {
                    $systemMember = Member::where('Name_Member', 'system')->first();
                    $idBossMc = $systemMember ? $systemMember->Id_Member : 35;
                    $nameBossMc = 'system';
                } else {
                    $idBossMc = $bossMcMember ? $bossMcMember->Id_Member : 32;
                    $nameBossMc = 'Boss MC';
                }

                if ($checkDuplicateToday()) {
                    return redirect()->back()->with('error', 'Double Input dicegah (Sudah ada scan untuk Kode Rak oleh Anda hari ini).');
                }

                $category = 'telat supply mc';
                $manualDetail = null;
                if ($waitingRequest->Production_Area_Request !== null) {
                    $category = 'lain-lain';
                    $manualDetail = 'produksi';
                } elseif ($waitingRequest->Design_Changes_Request !== null) {
                    $category = 'perubahan desain';
                } elseif ($waitingRequest->Shipping_Request !== null) {
                    $category = 'shipping';
                }



                $mistake = Mistake::create([
                    'Id_Request' => $idRequest,
                    'PIC' => $nameBossMc,
                    'Category_Mistake' => $category,
                    'Manual_Category_Detail' => $manualDetail,
                    'Day_Mistake' => $nowDate,
                    'Status_Mistake' => 0,
                ]);

                Urgent::create([
                    'Id_User' => $idUserLogged,
                    'Id_Type_User' => session('Id_Type_User'),
                    'Code_Rack' => $codeRack,
                    'Id_Request' => $idRequest,
                    'Id_Member' => $idBossMc,
                    'Time_Urgent' => $nowTime,
                    'Id_Mistake' => $mistake->Id_Mistake,
                ]);

                // Queue WA notification
                $reporter = User::find($idUserLogged);
                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameBossMc,
                    'reporter' => $reporter ? $reporter->Name_User : 'Area User',
                    'code_item' => $waitingRequest->Code_Item_Rack,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest->Sum_Request,
                    'category' => $category,
                    'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
                ]);

                $pic = $nameBossMc;

            } else {
                // Same business day or next business day → telat request
                [$idMemberTarget, $nameMemberTarget] = $this->getLastRequestPic($codeRack);

                if ($checkDuplicateToday($idMemberTarget)) {
                    return redirect()->back()->with('error', 'Double Input dicegah (Sudah ada scan untuk Kode Rak & PIC yang sama hari ini).');
                }

                $reporter = User::find($idUserLogged);
                $reporterName = $reporter ? $reporter->Name_User : 'Area User';
                $reporterLower = strtolower($reporterName);

                $category = 'telat request';
                $manualDetail = null;

                if (str_starts_with(strtoupper($codeRack), 'LO') && (
                    str_contains($reporterLower, 'transmisi') ||
                    str_contains($reporterLower, 'subengine') ||
                    str_contains($reporterLower, 'sub engine') ||
                    str_contains($reporterLower, 'mower')
                )) {
                    $category = 'store tengah';
                }

                $mistake = Mistake::create([
                    'Id_Request' => $idRequest,
                    'PIC' => $nameMemberTarget,
                    'Category_Mistake' => $category,
                    'Day_Mistake' => $nowDate,
                    'Status_Mistake' => 0,
                ]);

                Urgent::create([
                    'Id_User' => $idUserLogged,
                    'Id_Type_User' => session('Id_Type_User'),
                    'Code_Rack' => $codeRack,
                    'Id_Request' => $idRequest,
                    'Id_Member' => $idMemberTarget,
                    'Time_Urgent' => $nowTime,
                    'Id_Mistake' => $mistake->Id_Mistake,
                ]);

                // Queue WA notification
                $this->queueWaMessage([
                    'time_urgent' => $nowTime,
                    'code_rack' => $codeRack,
                    'pic' => $nameMemberTarget,
                    'reporter' => $reporterName,
                    'code_item' => $waitingRequest->Code_Item_Rack,
                    'name_part' => $namePart,
                    'sum_request' => $waitingRequest->Sum_Request,
                    'category' => $category,
                    'time_request' => $waitingRequest->Day_Request.' '.$waitingRequest->Time_Request,
                ]);

                $pic = $nameMemberTarget;
            }

            $cat = strtolower($category ?? 'telat supply'); // category is set in the logic above
            $mDetail = strtolower($manualDetail ?? '');

            $displayCategory = strtoupper($cat);
            $badgeClass = 'secondary';

            if ($cat == 'perubahan desain') {
                $displayCategory = 'DESIGN CHANGE';
                $badgeClass = 'warning';
            } elseif ($cat == 'shipping') {
                $displayCategory = 'SHIPPING';
                $badgeClass = 'info';
            } elseif ($cat == 'lain-lain' && $mDetail == 'produksi') {
                $displayCategory = 'PRODUCTION';
                $badgeClass = 'primary';
            } elseif ($cat == 'telat supply' || $cat == 'telat request' || $cat == 'telat supply mc' || $cat == 'store tengah') {
                $badgeClass = 'secondary';
            }

            $scanSuccessData = [
                'category' => $displayCategory,
                'badge_class' => $badgeClass,
                'time_request' => $waitingRequest->Time_Request,
                'sum_request' => $waitingRequest->Sum_Request,
                'pic' => $pic,
                'code_rack' => $codeRack,
            ];

            return redirect()->back()->with([
                'success' => 'Scan Code Rack '.$codeRack.' berhasil diproses.',
                'scan_success_data' => $scanSuccessData,
            ]);

        } else {
            [$idMemberTarget, $nameMemberTarget] = $this->getLastRequestPic($codeRack);

            if ($checkDuplicateToday($idMemberTarget)) {
                return redirect()->back()->with('error', 'Double Input dicegah (Sudah ada scan untuk Kode Rak & PIC yang sama hari ini).');
            }

            // "untuk sum request nya isi berdasarkan sum request terakhir dari kode rak yang sama, kalau tidak ada maka default isi 1"
            $lastReq = RequestModel::where('Code_Rack', $codeRack)->orderBy('Id_Request', 'desc')->first();
            $sumRequest = 1;
            if ($lastReq && $lastReq->Sum_Request) {
                $sumRequest = $lastReq->Sum_Request;
            }

            // Get Code_Item_Rack for the new request
            $rack = Rack::where('Code_Rack', $codeRack)->first();
            $codeItemRack = $rack ? $rack->Code_Item_Rack : ($lastReq ? $lastReq->Code_Item_Rack : null);

            if (! $codeItemRack) {
                return redirect()->back()->with('error', 'Kode Rack "'.$codeRack.'" tidak ditemukan di Data Rack. Silakan cek kembali atau hubungi Admin.');
            }

            $reporter = User::find($idUserLogged);
            $reporterName = $reporter ? $reporter->Name_User : 'Area User';
            $reporterLower = strtolower($reporterName);

            $urgentCategory = 'telat request';

            if (str_starts_with(strtoupper($codeRack), 'LO') && (
                str_contains($reporterLower, 'transmisi') ||
                str_contains($reporterLower, 'subengine') ||
                str_contains($reporterLower, 'sub engine') ||
                str_contains($reporterLower, 'mower')
            )) {
                $urgentCategory = 'store tengah';
            }

            $idRequestNew = null;
            if ($urgentCategory !== 'store tengah') {
                $systemMember = Member::where('Name_Member', 'system')->first();
                $idSystem = $systemMember ? $systemMember->Id_Member : 35;

                $newReq = new RequestModel;
                $newReq->Day_Request = $nowDate;
                $newReq->Time_Request = $nowTime;
                $newReq->Code_Item_Rack = $codeItemRack;
                $newReq->Code_Rack = $codeRack;
                $newReq->Id_User = $idSystem; // System ID
                $newReq->Status_Request = 'Waiting';
                $newReq->Sum_Request = $sumRequest;
                $newReq->Urgent_Request = 1;
                if ($locPrefix) {
                    $newReq->Area_Request = $locPrefix;
                }
                $newReq->save();

                $idRequestNew = $newReq->Id_Request;
            } else {
                $idRequestNew = $lastReq ? $lastReq->Id_Request : null;
            }

            $mistake = Mistake::create([
                'Id_Request' => $idRequestNew,
                'PIC' => $nameMemberTarget,
                'Category_Mistake' => $urgentCategory,
                'Day_Mistake' => $nowDate,
                'Status_Mistake' => 0,
            ]);

            Urgent::create([
                'Id_User' => $idUserLogged,
                'Id_Type_User' => session('Id_Type_User'),
                'Code_Rack' => $codeRack,
                'Id_Request' => $idRequestNew,
                'Id_Member' => $idMemberTarget,
                'Time_Urgent' => $nowTime,
                'Id_Mistake' => $mistake->Id_Mistake,
            ]);

            // Queue WA notification
            $namePart = $rack ? ($rack->Name_Item_Rack ?? '-') : '-';
            $this->queueWaMessage([
                'time_urgent' => $nowTime,
                'code_rack' => $codeRack,
                'pic' => $nameMemberTarget,
                'reporter' => $reporterName,
                'code_item' => $codeItemRack,
                'name_part' => $namePart,
                'sum_request' => $sumRequest,
                'category' => $urgentCategory,
                'time_request' => $nowTime,
            ]);

            $dispCat = strtoupper($urgentCategory);
            $dispBadge = 'secondary';

            $scanSuccessData = [
                'category' => $dispCat,
                'badge_class' => $dispBadge,
                'time_request' => $nowTime,
                'sum_request' => $sumRequest,
                'pic' => $nameMemberTarget,
                'code_rack' => $codeRack,
            ];

            return redirect()->back()->with([
                'success' => 'Scan Code Rack '.$codeRack.' berhasil diproses.',
                'scan_success_data' => $scanSuccessData,
            ]);
        }
    }

    /**
     * Format and save a WA notification message to the queue.
     */
    private function queueWaMessage(array $data): void
    {
        if (Urgent::isUrgentClosed()) {
            return;
        }

        $category = strtoupper($data['category']);
        if ($data['category'] == 'telat supply' || $data['category'] == 'telat request' || $data['category'] == 'store tengah') {
            $category .= ' DST';
        } elseif ($data['category'] == 'shipping' || $data['category'] == 'perubahan desain') {
            $category .= ' - MC';
        } elseif ($data['category'] == 'telat qc') {
            $category = 'TELAT QC';
        } elseif ($data['category'] == 'cek kualitas') {
            $category = 'CEK KUALITAS - MC';
        } elseif ($data['category'] == 'telat return rack') {
            $category = 'TELAT RETURN RACK - DST';
        } elseif ($data['category'] == 'stock') {
            $category = 'STOCK - DST';
        } elseif ($data['category'] == 'lain-lain' || $data['category'] == 'production') {
            $category = 'PRODUCTION - MC';
        }
        $message = "⚠️ *{$data['code_rack']}* *{$category}*\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "Time Urgent: {$data['time_urgent']}\n";
        $message .= "Time Request: {$data['time_request']}\n";
        $message .= "PIC: {$data['pic']}\n";
        $message .= "Reporter: {$data['reporter']}\n";
        $message .= "Request Details:\n";
        $namePart = $data['name_part'] ?? '-';
        $message .= "Item: {$data['code_item']} ({$namePart}) - Sum: {$data['sum_request']}";

        WaQueue::create([
            'message' => $message,
            'group_id' => '120363045467407165@g.us',
            'status' => 'pending',
        ]);
    }

    /**
     * Get the latest PIC for a rack based on the most recent record.
     */
    private function getLastRecordPic($codeRack)
    {
        $lastRecord = \App\Models\Record::where('Code_Rack', $codeRack)
            ->orderBy('Day_Record', 'desc')
            ->orderBy('Time_Record', 'desc')
            ->first();

        $targetUserId = $lastRecord ? $lastRecord->Id_User : null;

        return $this->resolvePicFromUserId($targetUserId);
    }

    /**
     * Get the latest PIC for a rack based on the most recent request.
     */
    private function getLastRequestPic($codeRack)
    {
        $lastRequest = RequestModel::where('Code_Rack', $codeRack)
            ->orderBy('Day_Request', 'desc')
            ->orderBy('Time_Request', 'desc')
            ->first();

        $targetUserId = $lastRequest ? $lastRequest->Id_User : null;

        return $this->resolvePicFromUserId($targetUserId);
    }

    private function resolvePicFromUserId($targetUserId)
    {
        $idMemberTarget = null;
        $nameMemberTarget = null;

        if ($targetUserId) {
            $member = Member::find($targetUserId);
            if ($member && $member->Status_Non_Active == 1) {
                // fall back to system
                $targetUserId = null;
            } else {
                $idMemberTarget = $targetUserId;
                $nameMemberTarget = $member ? $member->Name_Member : null;
            }
        }

        if (! $targetUserId) {
            $systemMember = Member::where('Name_Member', 'system')->first();
            $idMemberTarget = $systemMember ? $systemMember->Id_Member : 35;
            $nameMemberTarget = 'system';
        }

        return [$idMemberTarget, $nameMemberTarget];
    }
}
