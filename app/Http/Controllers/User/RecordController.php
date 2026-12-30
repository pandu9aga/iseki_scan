<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helper\LabelRackHelper;
use App\Http\Controllers\Helper\WaQueueController;
use App\Models\Member;
use App\Models\Rack;
use App\Models\RackPartList;
use App\Models\Record;
use App\Models\Request as RequestModel;
use App\Models\SumMismatch;
use App\Models\WaQueue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecordController extends Controller
{
    public function index()
    {
        $member = Member::find(session('Id_Member'));
        $isBulkAllowed = $member && trim((string)$member->NIK_Member) === '111111';

        return view('users.records.index', compact('isBulkAllowed'));
    }

    public function bulkCreate(Request $request)
    {
        $member = Member::find(session('Id_Member'));
        if (!$member || trim((string)$member->NIK_Member) !== '111111') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk fitur ini.',
            ], 403);
        }

        $request->validate([
            'bulk_text' => 'required|string',
            'area' => 'required|string',
        ], [
            'bulk_text.required' => 'Input text rack code wajib diisi.',
            'area.required' => 'Area supply wajib dipilih.',
        ]);

        $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($request->input('area'));
        $areaNames = $locPrefix ? \App\Http\Controllers\Helper\AreaRackHelper::areaNamesForLocation($locPrefix) : [];

        $rawText = $request->input('bulk_text');
        $lines = preg_split('/\r\n|\r|\n/', $rawText);

        $date = Carbon::today();
        $timeNow = Carbon::now()->format('H:i:s');
        $Id_User = session('Id_Member');

        $successItems = [];
        $skippedItems = [];

        DB::beginTransaction();
        try {
            foreach ($lines as $index => $line) {
                $codeRack = trim($line);
                if ($codeRack === '') {
                    continue;
                }

                // Cari request waiting berdasarkan Code_Rack
                // Prioritas pertama: request waiting terlama (FIFO)
                $matchingQuery = RequestModel::where('Code_Rack', $codeRack)
                    ->where('Status_Request', 'Waiting')
                    ->orderBy('Id_Request', 'asc');
                if (! empty($areaNames)) {
                    $matchingQuery->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(Area_Request)'), $areaNames);
                }
                $matchingRequest = $matchingQuery->first();

                if (!$matchingRequest) {
                    $skippedItems[] = [
                        'line' => $index + 1,
                        'code_rack' => $codeRack,
                        'reason' => 'Tidak ada request berstatus Waiting di area ' . ($locPrefix ?? $request->input('area')),
                    ];
                    continue;
                }

                // Set Sum_Record = Sum_Request
                $sumQty = (int) $matchingRequest->Sum_Request;

                // Ambil code item dari request atau fallback rak
                $codeItem = $matchingRequest->Code_Item_Rack;
                if (!$codeItem) {
                    $cleanItem = preg_replace('/[^\p{L}\p{N}]/u', '', $codeRack);
                    $codeItem = substr($cleanItem, 0, 12);
                }

                // Update status request menjadi Done
                $matchingRequest->update(['Status_Request' => 'Done']);

                // Buat record baru
                $record = Record::create([
                    'Day_Record' => $date,
                    'Time_Record' => $timeNow,
                    'Code_Item_Rack' => $codeItem,
                    'Code_Rack' => $matchingRequest->Code_Rack,
                    'Correctness_Record' => 1,
                    'Sum_Record' => $sumQty,
                    'Id_User' => $Id_User,
                    'Id_Request' => $matchingRequest->Id_Request,
                ]);

                if ($locPrefix) {
                    $stock = \App\Models\RackPartStock::where('rack_no', $matchingRequest->Code_Rack)
                        ->where('rack', 'like', $locPrefix . '%')
                        ->first();
                    if ($stock && \App\Http\Controllers\Helper\AreaRackHelper::isRackStockAreaActive($stock->rack)) {
                        $stock->increment('current_qty', $sumQty);
                    }
                }

                $successItems[] = [
                    'line' => $index + 1,
                    'code_rack' => $matchingRequest->Code_Rack,
                    'code_item' => $codeItem,
                    'sum_record' => $sumQty,
                    'id_request' => $matchingRequest->Id_Request,
                    'id_record' => $record->Id_Record,
                ];
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'total_processed' => count($successItems) + count($skippedItems),
                'success_count' => count($successItems),
                'skipped_count' => count($skippedItems),
                'success_items' => $successItems,
                'skipped_items' => $skippedItems,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses bulk record: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function create(Request $request)
    {
        $date = Carbon::today();
        $timeNow = Carbon::now()->format('H:i:s');
        $Id_User = session('Id_Member');

        // Validasi input
        $validated = $request->validate([
            'Code_Item' => 'required',
            'Code_Rack' => 'required',
            'Sum_Record' => 'required|integer|min:1',
        ], [
            'Code_Item.required' => 'Kode item wajib diisi',
            'Code_Rack.required' => 'Kode rack wajib diisi',
            'Sum_Record.required' => 'Jumlah permintaan wajib diisi',
            'Sum_Record.integer' => 'Jumlah permintaan harus berupa angka',
            'Sum_Record.min' => 'Jumlah permintaan minimal 1',
        ]);

        // Bersihkan input Code_Item
        $rawItem = $validated['Code_Item'];
        $cleanItem = preg_replace('/[^\p{L}\p{N}]/u', '', $rawItem);
        $codeItem = substr($cleanItem, 0, 12);

        DB::beginTransaction();
        try {
            $Id_Request = null;
            $matchingRequest = null;

            // Jika form mengirim Id_Request → cek request terkait
            if ($request->filled('Id_Request')) {
                $matchingRequest = RequestModel::find($request->input('Id_Request'));

                if ($matchingRequest && $matchingRequest->Status_Request === 'Waiting') {
                    $matchingRequest->update(['Status_Request' => 'Done']);
                    $Id_Request = $matchingRequest->Id_Request;
                }
            }

            // Jika tidak ada request waiting, correctness langsung dianggap Correct (1)
            $correctness = $Id_Request ? $request->input('Correctness') : 1;

            // Insert record baru (record selalu masuk tabel records + Id_Request)
            $record = Record::create([
                'Day_Record' => $date,
                'Time_Record' => $timeNow,
                'Code_Item_Rack' => $codeItem,
                'Code_Rack' => $validated['Code_Rack'],
                'Correctness_Record' => $correctness,
                'Sum_Record' => $validated['Sum_Record'],
                'Id_User' => $Id_User,
                'Id_Request' => $Id_Request, // bisa null kalau tidak ada
            ]);

            if ($request->hasFile('photos')) {
                $request->validate([
                    'photos' => 'array',
                    'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
                ]);
                $this->saveRecordPhotos($record, $request->file('photos'));
            }

            // Tambah current_qty di rack_part_stocks
            $stockId = $request->input('rack_part_stock_id');
            if ($stockId) {
                $stock = \App\Models\RackPartStock::find($stockId);
            } elseif ($matchingRequest && $matchingRequest->Area_Request) {
                $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($matchingRequest->Area_Request);
                $stock = $locPrefix
                    ? \App\Models\RackPartStock::where('rack_no', $validated['Code_Rack'])->where('rack', 'like', $locPrefix . '%')->first()
                    : null;
                if (! $stock) {
                    $stock = \App\Models\RackPartStock::where('rack_no', $validated['Code_Rack'])->first();
                }
            } else {
                $stock = \App\Models\RackPartStock::where('rack_no', $validated['Code_Rack'])->first();
            }
            if ($stock && \App\Http\Controllers\Helper\AreaRackHelper::isRackStockAreaActive($stock->rack)) {
                $stock->increment('current_qty', (int) $validated['Sum_Record']);
            }

            // Auto-deteksi Part Sum Not Match: Sum_Request - Sum_Record >= 5
            $mismatchCreated = false;
            if (
                $Id_Request && $matchingRequest
                && ($matchingRequest->Sum_Request - $validated['Sum_Record']) >= 5
            ) {
                SumMismatch::create([
                    'Id_Request' => $Id_Request,
                    'Id_Record' => $record->Id_Record,
                    'Code_Item_Rack' => $codeItem,
                    'Code_Rack' => $validated['Code_Rack'],
                    'Sum_Request' => $matchingRequest->Sum_Request,
                    'Received_Qty' => $validated['Sum_Record'],
                    'Outstanding_Qty' => $matchingRequest->Sum_Request - $validated['Sum_Record'],
                    'Status' => 'open',
                    'Time_Mismatch' => Carbon::now()->format('Y-m-d H:i:s'),
                    'Reported_By' => $Id_User,
                ]);
                $mismatchCreated = true;
            }

            DB::commit();

            if ($mismatchCreated) {
                return redirect()->back()->with('success', 'Record berhasil dibuat. Selisih barang tercatat sebagai "Part Sum Not Match", menunggu MC melengkapi sisa barang.');
            }

            return redirect()->back()->with('success', 'Record berhasil dibuat.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Gagal membuat record: ' . $e->getMessage());
        }
    }

    public function check(Request $request)
    {
        $codeRack = trim((string) $request->input('Code_Rack'));
        $rawItem = (string) $request->input('Code_Item');
        $cleanItem = preg_replace('/[^\p{L}\p{N}]/u', '', $rawItem);
        $codeItem = substr($cleanItem, 0, 12); // Ambil sampai 12 karakter

        $exists = false;
        $cell = null;
        $rackLocation = null;
        $partName = null;
        $expectedRack = null;

        // Helper memformat array JSON (misal ["1A"]) atau string biasa
        $formatLabelField = function ($val) {
            if (!$val) return null;
            $decoded = json_decode($val, true);
            if (is_array($decoded)) {
                return implode(', ', array_filter($decoded));
            }
            return trim($val, '[]"\' ');
        };

        // 1. Prioritas: Cek pencocokan langsung di iseki_label (rack_part_lists)
        try {
            $labelDirect = RackPartList::where('rack_no', $codeRack)
                ->where(function ($q) use ($cleanItem, $codeItem) {
                    $q->where('item_code', $cleanItem)
                      ->orWhere('item_code', $codeItem);
                })
                ->first();

            if (!$labelDirect) {
                $labelDirect = RackPartList::where('rack_no', $codeRack)
                    ->where('item_code', 'LIKE', '%' . $codeItem . '%')
                    ->first();
            }

            if ($labelDirect) {
                $exists = true;
                $cell = $formatLabelField($labelDirect->cell);
                $rackLocation = $formatLabelField($labelDirect->rack);
                $partName = $labelDirect->part_name;
                $expectedRack = $labelDirect->rack_no;
            }
        } catch (\Throwable $e) {
            // fallback bila koneksi label bermasalah
        }

        // 2. Cek di tabel racks lokal iseki_scan
        if (!$exists) {
            $rackItem = DB::table('racks')
                ->where('Code_Rack', $codeRack)
                ->where(function ($q) use ($cleanItem, $codeItem) {
                    $q->where('Code_Item_Rack', $cleanItem)
                      ->orWhere('Code_Item_Rack', $codeItem);
                })
                ->first();

            if (!$rackItem) {
                $rackItem = DB::table('racks')
                    ->where('Code_Rack', $codeRack)
                    ->where('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%')
                    ->first();
            }

            if ($rackItem) {
                $exists = true;
                $partName = $rackItem->Name_Item_Rack;
            }
        }

        // 3. Cek di tabel requests aktif (Waiting)
        if (!$exists) {
            $exists = RequestModel::where('Code_Rack', $codeRack)
                ->where(function ($q) use ($cleanItem, $codeItem) {
                    $q->where('Code_Item_Rack', $cleanItem)
                      ->orWhere('Code_Item_Rack', $codeItem)
                      ->orWhere('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%');
                })
                ->where('Status_Request', 'Waiting')
                ->exists();
        }

        // 4. Cek request design changes
        if (!$exists) {
            $exists = RequestModel::where('Code_Rack', $codeRack)
                ->where('Status_Request', 'Waiting')
                ->whereNotNull('Design_Changes_Request')
                ->where('Design_Changes_Request', '!=', '')
                ->exists();
        }

        // 5. Selalu cari Cell dari iseki_label bila belum terambil
        try {
            if (!$cell && $codeRack !== '') {
                $labelByRack = RackPartList::where('rack_no', $codeRack)->first();
                if ($labelByRack && $labelByRack->cell) {
                    $cell = $formatLabelField($labelByRack->cell);
                    $rackLocation = $formatLabelField($labelByRack->rack);
                    if (!$partName) {
                        $partName = $labelByRack->part_name;
                    }
                }
            }

            if (!$cell && $cleanItem !== '') {
                $labelByItem = RackPartList::where('item_code', $cleanItem)
                    ->orWhere('item_code', $codeItem)
                    ->first();

                if (!$labelByItem) {
                    $labelByItem = RackPartList::where('item_code', 'LIKE', '%' . $codeItem . '%')->first();
                }

                if ($labelByItem) {
                    if (!$cell && $labelByItem->cell) {
                        $cell = $formatLabelField($labelByItem->cell);
                        $rackLocation = $formatLabelField($labelByItem->rack);
                    }
                    if (!$partName && $labelByItem->part_name) {
                        $partName = $labelByItem->part_name;
                    }
                    $expectedRack = $labelByItem->rack_no;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $hasWaitingRequest = RequestModel::where('Code_Rack', $codeRack)
            ->where(function ($q) use ($cleanItem, $codeItem) {
                $q->where('Code_Item_Rack', $cleanItem)
                  ->orWhere('Code_Item_Rack', $codeItem)
                  ->orWhere('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%');
            })
            ->where('Status_Request', 'Waiting')
            ->exists();

        if (!$hasWaitingRequest) {
            $hasWaitingRequest = RequestModel::where('Code_Rack', $codeRack)
                ->where('Status_Request', 'Waiting')
                ->whereNotNull('Design_Changes_Request')
                ->where('Design_Changes_Request', '!=', '')
                ->exists();
        }

        return response()->json([
            'status' => $exists ? 'correct' : 'incorrect',
            'has_waiting_request' => $hasWaitingRequest,
            'cell' => $cell,
            'rack' => $rackLocation,
            'part_name' => $partName,
            'rack_no' => $codeRack,
            'expected_rack' => $expectedRack,
        ]);
    }

    /**
     * Preview informasi rak dan cell dari iseki_label saat kode item discan/diinput.
     */
    public function getItemInfo(Request $request)
    {
        $rawItem = (string) $request->input('Code_Item');
        $cleanItem = preg_replace('/[^\p{L}\p{N}]/u', '', $rawItem);
        $codeItem = substr($cleanItem, 0, 12);

        if ($cleanItem === '') {
            return response()->json(['found' => false]);
        }

        $formatLabelField = function ($val) {
            if (!$val) return null;
            $decoded = json_decode($val, true);
            if (is_array($decoded)) {
                return implode(', ', array_filter($decoded));
            }
            return trim($val, '[]"\' ');
        };

        try {
            // Prioritaskan exact match
            $label = RackPartList::where('item_code', $cleanItem)
                ->orWhere('item_code', $codeItem)
                ->first();

            if (!$label) {
                $label = RackPartList::where('item_code', 'LIKE', '%' . $codeItem . '%')->first();
            }

            if ($label) {
                return response()->json([
                    'found' => true,
                    'rack_no' => $label->rack_no,
                    'cell' => $formatLabelField($label->cell),
                    'rack' => $formatLabelField($label->rack),
                    'part_name' => $label->part_name,
                    'type_tractor' => $label->type_tractor,
                ]);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Fallback ke racks lokal
        $localRack = DB::table('racks')
            ->where('Code_Item_Rack', $cleanItem)
            ->orWhere('Code_Item_Rack', $codeItem)
            ->first();

        if (!$localRack) {
            $localRack = DB::table('racks')->where('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%')->first();
        }

        if ($localRack) {
            return response()->json([
                'found' => true,
                'rack_no' => $localRack->Code_Rack,
                'cell' => null,
                'rack' => null,
                'part_name' => $localRack->Name_Item_Rack,
                'type_tractor' => $localRack->Type_Tractor_Rack,
            ]);
        }

        return response()->json(['found' => false]);
    }

    public function getData(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $myId = session('Id_Member');

        $query = Record::withCount('photos')
            ->with(['member', 'user'])
            ->whereDate('Day_Record', $date)
            ->orderBy('Time_Record', 'desc');

        return \Yajra\DataTables\Facades\DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('rack_cell', function ($r) {
                static $cache = [];
                $key = $r->Code_Rack ?? '';
                if (! isset($cache[$key])) {
                    $pl = RackPartList::where('rack_no', $key)->first();
                    $cache[$key] = $pl ? \App\Http\Controllers\Helper\LabelRackHelper::buildNoRack($pl->rack, $pl->cell) : '-';
                }
                return $cache[$key];
            })
            ->addColumn('sum_display', function ($r) use ($myId) {
                $editBtn = '';
                if ($r->Id_User == $myId && ! $r->Is_User) {
                    $editBtn = '<button class="btn btn-sm btn-link text-warning p-0 ml-2" onclick="openEditSum('
                        . $r->Id_Record . ',' . (int) $r->Sum_Record . ',\'' . e($r->Code_Rack) . '\',\'' . e($r->Code_Item_Rack) . '\',' . ($r->Id_Request ?? 0) . ')" title="Edit Sum">'
                        . '<i class="fas fa-edit"></i></button>';
                }
                return '<div class="d-flex justify-content-center align-items-center"><span>' . (int) $r->Sum_Record . '</span>' . $editBtn . '</div>';
            })
            ->addColumn('correctness_badge', function ($r) {
                if ($r->Correctness_Record == 1) {
                    return '<span class="badge badge-success">Correct</span>';
                } elseif ($r->Correctness_Record == 2) {
                    return '<span class="badge badge-danger">Incorrect</span>';
                }
                return '<span class="badge badge-secondary">-</span>';
            })
            ->addColumn('time_short', function ($r) {
                return $r->Time_Record ? substr($r->Time_Record, 0, 5) : '-';
            })
            ->addColumn('user_name', function ($r) {
                return $r->display_name ?: '-';
            })
            ->filterColumn('user_name', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->whereHas('member', fn ($m) => $m->where('Name_Member', 'like', "%{$keyword}%"))
                      ->orWhereHas('user', fn ($u) => $u->where('Name_User', 'like', "%{$keyword}%"));
                });
            })
            ->addColumn('foto_btn', function ($r) {
                return '<button type="button" class="btn btn-info btn-xs mr-1" onclick="openUploadRecordPhotosModal(' . $r->Id_Record . ')" title="Upload Foto"><i class="fas fa-camera"></i></button>'
                    . '<button type="button" class="btn btn-primary btn-xs" onclick="openRecordPhotosModal(' . $r->Id_Record . ', true)" title="Lihat Foto"><i class="fas fa-images"></i> (' . ($r->photos_count ?? 0) . ')</button>';
            })
            ->rawColumns(['sum_display', 'correctness_badge', 'foto_btn'])
            ->make(true);
    }

    /**
     * Edit Sum_Record dan otomatis recalculate Part Sum Not Match.
     */
    public function updateSum(Request $request, $id)
    {
        $request->validate([
            'Sum_Record' => 'required|integer|min:1',
        ]);

        $myId = session('Id_Member');
        $record = Record::find($id);

        if (!$record) {
            return response()->json(['success' => false, 'message' => 'Record tidak ditemukan.'], 404);
        }

        // Pastikan record ini milik member yang sedang login
        if ($record->Id_User != $myId || $record->Is_User) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak mengedit record ini.'], 403);
        }

        $newSum = (int) $request->input('Sum_Record');

        DB::beginTransaction();
        try {
            // Update Sum_Record
            $record->update([
                'Sum_Record'        => $newSum,
                'Updated_At_Record' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);

            // Jika record ini terkait dengan sebuah request, recalculate mismatch
            if ($record->Id_Request) {
                $matchingRequest = RequestModel::find($record->Id_Request);

                if ($matchingRequest) {
                    // Hitung total semua sum_record dari semua record yang punya Id_Request sama
                    $totalSupplied = Record::where('Id_Request', $record->Id_Request)
                        ->sum('Sum_Record');

                    $selisih = $matchingRequest->Sum_Request - $totalSupplied;

                    // Cari SumMismatch yang masih open untuk request ini
                    $existingMismatch = SumMismatch::where('Id_Request', $record->Id_Request)
                        ->where('Status', 'open')
                        ->first();

                    if ($selisih >= 5) {
                        // Masih mismatch
                        if ($existingMismatch) {
                            // Update angka di mismatch yang sudah ada
                            $existingMismatch->update([
                                'Received_Qty'   => $totalSupplied,
                                'Outstanding_Qty' => $selisih,
                                'Updated_At_Sum'  => Carbon::now()->format('Y-m-d H:i:s'),
                                'Updated_By'      => $myId,
                            ]);
                        } else {
                            // Buat SumMismatch baru (sebelumnya tidak ada karena sum dulu cukup)
                            SumMismatch::create([
                                'Id_Request'     => $record->Id_Request,
                                'Id_Record'      => $record->Id_Record,
                                'Code_Item_Rack' => $record->Code_Item_Rack,
                                'Code_Rack'      => $record->Code_Rack,
                                'Sum_Request'    => $matchingRequest->Sum_Request,
                                'Received_Qty'   => $totalSupplied,
                                'Outstanding_Qty' => $selisih,
                                'Status'         => 'open',
                                'Time_Mismatch'  => Carbon::now()->format('Y-m-d H:i:s'),
                                'Reported_By'    => $myId,
                            ]);
                        }
                    } else {
                        // Selisih < 5: hapus permanen dari tabel sum_mismatches
                        if ($existingMismatch) {
                            $existingMismatch->delete();
                        }
                    }
                }
            }

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Sum Record berhasil diperbarui.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    public function checkMultiple(Request $request)
    {
        $codeRack = $request->input('Code_Rack');
        $rawItem = $request->input('Code_Item');

        $cleanItem = preg_replace('/[^\p{L}\p{N}]/u', '', $rawItem);
        $codeItem = substr($cleanItem, 0, 12);

        // 1. Pencocokan berdasarkan code rack dan code item dengan status request waiting
        $requests = RequestModel::where('Code_Rack', $codeRack)
            ->where(function ($q) use ($cleanItem, $codeItem) {
                $q->where('Code_Item_Rack', $cleanItem)
                  ->orWhere('Code_Item_Rack', $codeItem)
                  ->orWhere('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%');
            })
            ->where('Status_Request', 'Waiting')
            ->get(['Id_Request', 'Area_Request']);

        // 2. Jika tidak ada yang cocok, lakukan pengecekan terhadap request dengan code rack yang sama dengan status request waiting
        // jika ada cek apakah Design_Changes_Request nya terisi atau tidak, jika terisi maka gunakan Id_Request itu
        if ($requests->isEmpty()) {
            $requests = RequestModel::where('Code_Rack', $codeRack)
                ->where('Status_Request', 'Waiting')
                ->whereNotNull('Design_Changes_Request')
                ->where('Design_Changes_Request', '!=', '')
                ->get(['Id_Request', 'Area_Request']);
        }

        return response()->json([
            'count' => $requests->count(),
            'requests' => $requests->map(function ($r) {
                return [
                    'id' => $r->Id_Request,
                    'area' => $r->Area_Request ?: '',
                ];
            }),
            'no_request_info' => $requests->isEmpty()
                ? $this->buildNoRequestInfo($codeRack, $cleanItem, $codeItem)
                : null,
        ]);
    }

    /**
     * Info tambahan saat tidak ada request:
     * - No Rack yang match dengan kode part (fallback ke kode rack yang discan)
     * - Riwayat record terakhir (tanggal, jam, oleh siapa)
     */
    private function buildNoRequestInfo(string $codeRack, string $cleanItem, string $codeItem): array
    {
        $rackNo = null;
        $source = null;

        // 1. Berdasarkan kode part -> cari No Rack di iseki_label
        try {
            if ($cleanItem !== '') {
                $label = RackPartList::where('item_code', $cleanItem)
                    ->orWhere('item_code', $codeItem)
                    ->first();

                if (!$label) {
                    $label = RackPartList::where('item_code', 'LIKE', '%' . $codeItem . '%')->first();
                }

                if ($label) {
                    $noRack = LabelRackHelper::buildNoRack($label->rack, $label->cell);
                    if ($noRack !== '' && $noRack !== '-') {
                        $rackNo = $noRack;
                        $source = 'item';
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan bila koneksi label bermasalah
        }

        // 1b. Fallback kode part -> racks lokal
        if (!$rackNo) {
            $localRack = DB::table('racks')
                ->where('Code_Item_Rack', $cleanItem)
                ->orWhere('Code_Item_Rack', $codeItem)
                ->first();

            if (!$localRack) {
                $localRack = DB::table('racks')
                    ->where('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%')
                    ->first();
            }

            if ($localRack) {
                $rackNo = $localRack->Code_Rack;
                $source = 'item';
            }
        }

        // 2. Kode part tidak punya No Rack -> fallback ke kode rack yang discan
        if (!$rackNo) {
            try {
                $labelByRack = RackPartList::where('rack_no', $codeRack)->first();

                if ($labelByRack) {
                    $noRack = LabelRackHelper::buildNoRack($labelByRack->rack, $labelByRack->cell);
                    if ($noRack !== '' && $noRack !== '-') {
                        $rackNo = $noRack;
                        $source = 'rack';
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan bila koneksi label bermasalah
            }
        }

        // 2b. Fallback kode rack -> racks lokal
        if (!$rackNo) {
            $localRackByRack = DB::table('racks')->where('Code_Rack', $codeRack)->first();
            if ($localRackByRack) {
                $rackNo = $localRackByRack->Code_Rack;
                $source = 'rack';
            }
        }

        // 3. Riwayat record terakhir
        $recordQuery = Record::with(['member', 'user']);

        if ($source === 'item') {
            $recordQuery->where(function ($q) use ($cleanItem, $codeItem) {
                $q->where('Code_Item_Rack', $cleanItem)
                    ->orWhere('Code_Item_Rack', $codeItem);

                if ($codeItem !== '') {
                    $q->orWhere('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%');
                }
            });
        } elseif ($source === 'rack') {
            $recordQuery->where('Code_Rack', $codeRack);
        } elseif ($cleanItem !== '') {
            $recordQuery->where('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%');
        } else {
            $recordQuery->where('Code_Rack', $codeRack);
        }

        $lastRecord = $recordQuery
            ->orderByDesc('Day_Record')
            ->orderByDesc('Time_Record')
            ->orderByDesc('Id_Record')
            ->first();

        return [
            'rack_no' => $rackNo,
            'rack_found' => !empty($rackNo),
            'source' => $source,
            'code_item' => $cleanItem,
            'code_rack' => $codeRack,
            'last_record' => $lastRecord ? [
                'day' => $lastRecord->Day_Record,
                'time' => $lastRecord->Time_Record,
                'user' => $lastRecord->display_name ?: '-',
            ] : null,
        ];
    }

    /**
     * Kirim permintaan label WMS ke grup WA melalui antrian wa_queues (User/Member version).
     */
    public function requestLabel(Request $request)
    {
        $validated = $request->validate([
            'Code_Rack' => 'required|string|max:255',
        ], [
            'Code_Rack.required' => 'Rack Code wajib diisi sebelum meminta label WMS.',
        ]);

        $codeRack = trim($validated['Code_Rack']);
        $codeItem = '';

        // Lokasi, item & nama part dari iseki_label.rack_part_lists
        $location = '-';
        $partName = '';
        try {
            $rackPartList = RackPartList::where('rack_no', $codeRack)->first();
            if ($rackPartList) {
                $rack = str_replace(['"', '[', ']', '{', '}'], '', $rackPartList->rack ?? '-');
                $cell = str_replace(['"', '[', ']', '{', '}'], '', $rackPartList->cell ?? '-');
                $location = trim($rack . ' / ' . $cell, ' /') ?: '-';

                if ($codeItem === '' && !empty($rackPartList->item_code)) {
                    $codeItem = $rackPartList->item_code;
                }
                if (!empty($rackPartList->part_name)) {
                    $partName = trim($rackPartList->part_name);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil data dari iseki_label: ' . $e->getMessage());
        }

        $memberName = session('Name_Member');
        $memberNik = session('NIK_Member');
        $pic = $memberName ? "{$memberName} (Member - {$memberNik})" : 'Member';
        $timeNow = Carbon::now()->format('d/m/Y H:i');

        $message = "🏷️ *REQUEST LABEL WMS*\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "No Rack   : {$codeRack}\n";
        if ($codeItem !== '') {
            $message .= "Item      : {$codeItem}\n";
        }
        if ($partName !== '') {
            $message .= "Nama Part : {$partName}\n";
        }
        $message .= "Lokasi    : {$location}\n";
        $message .= "PIC       : {$pic}\n";
        $message .= "Waktu     : {$timeNow}\n";
        $message .= 'Mohon dibuatkan label WMS untuk part di atas.';

        WaQueue::create([
            'message' => $message,
            'group_id' => WaQueueController::WA_GROUP_ID,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Permintaan label WMS untuk rak ' . $codeRack . ' sudah masuk antrian WhatsApp.');
    }

    /**
     * Upload multiple photos for a record and convert to .webp
     */
    public function uploadPhotos(Request $request, $idRecord)
    {
        $request->validate([
            'photos' => 'required|array',
            'photos.*' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        $record = Record::findOrFail($idRecord);
        $uploadedCount = $this->saveRecordPhotos($record, $request->file('photos'));

        return response()->json([
            'success' => true,
            'message' => "$uploadedCount foto berhasil diupload.",
            'count' => $record->photos()->count(),
        ]);
    }

    /**
     * Helper to convert and save multiple uploaded photos as .webp for a record
     */
    private function saveRecordPhotos(Record $record, array $files): int
    {
        $now = Carbon::now();
        $relativeDir = 'uploads/' . $now->format('Y') . '/' . $now->format('m') . '/' . $now->format('d');
        $targetDir = public_path($relativeDir);

        if (! \Illuminate\Support\Facades\File::exists($targetDir)) {
            \Illuminate\Support\Facades\File::makeDirectory($targetDir, 0755, true, true);
        }

        $uploadedCount = 0;

        foreach ($files as $index => $file) {
            $filename = 'rec_' . $record->Id_Record . '_' . time() . '_' . $index . '_' . uniqid() . '.webp';
            $fullPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
            $relativePath = $relativeDir . '/' . $filename;

            $imageContent = file_get_contents($file->getPathname());
            $gdImage = @imagecreatefromstring($imageContent);

            if ($gdImage !== false) {
                if (function_exists('imagepalettetotruecolor')) {
                    imagepalettetotruecolor($gdImage);
                }
                imagealphablending($gdImage, true);
                imagesavealpha($gdImage, true);
                imagewebp($gdImage, $fullPath, 80);
                imagedestroy($gdImage);
            } else {
                $file->move($targetDir, $filename);
            }

            \App\Models\RecordPhoto::create([
                'Id_Record' => $record->Id_Record,
                'Photo_Path' => $relativePath,
                'Created_At' => $now->format('Y-m-d H:i:s'),
            ]);

            $uploadedCount++;
        }

        return $uploadedCount;
    }

    /**
     * Get all photos for a specific record (JSON for modal)
     */
    public function getPhotos($idRecord)
    {
        $record = Record::find($idRecord);

        $photos = \App\Models\RecordPhoto::where('Id_Record', $idRecord)
            ->orderBy('Id_Record_Photo', 'desc')
            ->get()
            ->map(function ($photo) {
                return [
                    'id' => $photo->Id_Record_Photo,
                    'url' => asset('public/' . ltrim($photo->Photo_Path, '/')),
                    'created_at' => $photo->Created_At,
                ];
            });

        $prevId = \App\Models\RecordPhoto::where('Id_Record', '<', $idRecord)->max('Id_Record');
        $nextId = \App\Models\RecordPhoto::where('Id_Record', '>', $idRecord)->min('Id_Record');

        return response()->json([
            'success' => true,
            'record' => $record ? [
                'code_rack' => $record->Code_Rack,
                'sum_record' => $record->Sum_Record,
                'time_record' => trim(($record->Day_Record ?? '') . ' ' . ($record->Time_Record ?? '')),
            ] : null,
            'prev_id' => $prevId,
            'next_id' => $nextId,
            'photos' => $photos,
        ]);
    }

    /**
     * Delete a specific record photo
     */
    public function deletePhoto($idPhoto)
    {
        $photo = \App\Models\RecordPhoto::findOrFail($idPhoto);
        $fullPath = public_path($photo->Photo_Path);
        if (\Illuminate\Support\Facades\File::exists($fullPath)) {
            \Illuminate\Support\Facades\File::delete($fullPath);
        }
        $photo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Foto berhasil dihapus.',
        ]);
    }

    /**
     * Get rack_part_stocks slots for a given Code_Rack
     */
    public function getStockSlots(Request $request)
    {
        $codeRack = trim((string) $request->input('Code_Rack', ''));
        if ($codeRack === '') {
            return response()->json(['slots' => []]);
        }

        $areaLabels = [
            'M'  => 'M - Sub Assy & Main Line',
            'W'  => 'W - Transmisi & Sub Engine',
            'E'  => 'E - Mower Collector',
            'I'  => 'I - Inspeksi',
            'P'  => 'P - Painting',
            'GR' => 'GR - Gear',
        ];

        $slots = \App\Models\RackPartStock::where('rack_no', $codeRack)
            ->get()
            ->map(function ($s) use ($areaLabels) {
                $upper = strtoupper(trim((string) $s->rack));
                $prefix = str_starts_with($upper, 'GR') ? 'GR' : ($upper !== '' ? $upper[0] : '');
                $areaLabel = $areaLabels[$prefix] ?? ($prefix !== '' ? $prefix : 'Lainnya');
                $lokasi = trim($s->rack . ' ' . $s->cell);

                return [
                    'id' => $s->id,
                    'rack' => $s->rack,
                    'cell' => $s->cell,
                    'lokasi' => $lokasi !== '' ? $lokasi : '-',
                    'area_label' => $areaLabel,
                ];
            });

        return response()->json(['slots' => $slots]);
    }
}
