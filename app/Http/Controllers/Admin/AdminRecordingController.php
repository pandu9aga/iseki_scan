<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helper\WaQueueController;
use App\Models\RackPartList;
use App\Models\Record;
use App\Models\Request as RequestModel;
use App\Models\SumMismatch;
use App\Models\WaQueue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminRecordingController extends Controller
{
    public function index()
    {
        return view('admins.recording.index');
    }

    public function create(Request $request)
    {
        $date = Carbon::today();
        $timeNow = Carbon::now()->format('H:i:s');

        // Ambil ID admin dari session (dari tabel users)
        $adminId = session('Id_User');

        // Validasi: ID admin harus ada, tidak boleh null
        if (!$adminId) {
            return redirect()->back()->with('error', 'Session admin tidak ditemukan. Silakan login ulang.');
        }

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

            // Insert record baru (record selalu masuk tabel records + Id_Request)
            $record = Record::create([
                'Day_Record' => $date,
                'Time_Record' => $timeNow,
                'Code_Item_Rack' => $codeItem,
                'Code_Rack' => $validated['Code_Rack'],
                'Correctness_Record' => $request->input('Correctness'),
                'Sum_Record' => $validated['Sum_Record'],
                'Id_User' => $adminId,   // ID admin dari tabel users
                'Id_Request' => $Id_Request,
                'Is_User' => 1,          // Flag: ini dari admin
            ]);

            if ($request->hasFile('photos')) {
                $request->validate([
                    'photos' => 'array',
                    'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
                ]);
                $now = Carbon::now();
                $relativeDir = 'uploads/' . $now->format('Y') . '/' . $now->format('m') . '/' . $now->format('d');
                $targetDir = public_path($relativeDir);
                if (! \Illuminate\Support\Facades\File::exists($targetDir)) {
                    \Illuminate\Support\Facades\File::makeDirectory($targetDir, 0755, true, true);
                }
                foreach ($request->file('photos') as $index => $file) {
                    $filename = 'rec_' . $record->Id_Record . '_' . time() . '_' . $index . '_' . uniqid() . '.webp';
                    $fullPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
                    $relativePath = $relativeDir . '/' . $filename;
                    $gdImage = @imagecreatefromstring(file_get_contents($file->getPathname()));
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
                }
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
            if ($Id_Request && $matchingRequest
                && ($matchingRequest->Sum_Request - $validated['Sum_Record']) >= 5) {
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
                    'Reported_By' => $adminId,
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

            return redirect()->back()->with('error', 'Gagal membuat record: '.$e->getMessage());
        }
    }

    /**
     * Kirim permintaan label WMS ke grup WA melalui antrian wa_queues.
     * No Rack diisi manual oleh admin pada form permintaan.
     * Pesan dikirim oleh halaman WA Queue (Auto-Send) memakai device & proxy yang sama
     * dengan WA otomatis part urgent.
     */
    public function requestLabel(Request $request)
    {
        $validated = $request->validate([
            'No_Rack' => 'required|string|max:255',
        ], [
            'No_Rack.required' => 'No Rack wajib diisi untuk meminta label WMS.',
        ]);

        $codeRack = trim($validated['No_Rack']);
        $codeItem = '';

        // Lokasi, item & nama part dari iseki_label.rack_part_lists
        $location = '-';
        $partName = '';
        try {
            $rackPartList = RackPartList::where('rack_no', $codeRack)->first();
            if ($rackPartList) {
                $rack = str_replace(['"', '[', ']', '{', '}'], '', $rackPartList->rack ?? '-');
                $cell = str_replace(['"', '[', ']', '{', '}'], '', $rackPartList->cell ?? '-');
                $location = trim($rack.' / '.$cell, ' /') ?: '-';

                if ($codeItem === '' && !empty($rackPartList->item_code)) {
                    $codeItem = $rackPartList->item_code;
                }
                if (!empty($rackPartList->part_name)) {
                    $partName = trim($rackPartList->part_name);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal mengambil data dari iseki_label: ' . $e->getMessage());
        }

        $pic = session('Username_User', 'Admin');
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
        $message .= "PIC       : {$pic} (Admin)\n";
        $message .= "Waktu     : {$timeNow}\n";
        $message .= 'Mohon dibuatkan label WMS untuk part di atas.';

        WaQueue::create([
            'message' => $message,
            'group_id' => WaQueueController::WA_GROUP_ID,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Permintaan label WMS untuk rak '.$codeRack.' sudah masuk antrian WhatsApp.');
    }

    public function check(Request $request)
    {
        $codeRack = $request->input('Code_Rack');
        $rawItem = (string) $request->input('Code_Item');
        $cleanItem = preg_replace('/[^\p{L}\p{N}]/u', '', $rawItem);
        $codeItem = substr($cleanItem, 0, 12);

        $exists = DB::table('racks')
            ->where('Code_Rack', $codeRack)
            ->where(function ($q) use ($cleanItem, $codeItem) {
                $q->where('Code_Item_Rack', $cleanItem)
                  ->orWhere('Code_Item_Rack', $codeItem)
                  ->orWhere('Code_Item_Rack', 'LIKE', '%'.$codeItem.'%');
            })
            ->exists();

        if (! $exists) {
            $exists = DB::connection('label')->table('rack_part_lists')
                ->where('rack_no', $codeRack)
                ->where(function ($q) use ($cleanItem, $codeItem) {
                    $q->where('item_code', $cleanItem)
                      ->orWhere('item_code', $codeItem)
                      ->orWhere('item_code', 'LIKE', '%'.$codeItem.'%');
                })
                ->exists();
        }

        if (! $exists) {
            $exists = RequestModel::where('Code_Rack', $codeRack)
                ->where(function ($q) use ($cleanItem, $codeItem) {
                    $q->where('Code_Item_Rack', $cleanItem)
                      ->orWhere('Code_Item_Rack', $codeItem)
                      ->orWhere('Code_Item_Rack', 'LIKE', '%'.$codeItem.'%');
                })
                ->where('Status_Request', 'Waiting')
                ->exists();
        }

        if (! $exists) {
            $exists = RequestModel::where('Code_Rack', $codeRack)
                ->where('Status_Request', 'Waiting')
                ->whereNotNull('Design_Changes_Request')
                ->where('Design_Changes_Request', '!=', '')
                ->exists();
        }

        return response()->json([
            'status' => $exists ? 'correct' : 'incorrect',
        ]);
    }

    public function getData(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));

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
                    $pl = \App\Models\RackPartList::where('rack_no', $key)->first();
                    $cache[$key] = $pl ? \App\Http\Controllers\Helper\LabelRackHelper::buildNoRack($pl->rack, $pl->cell) : '-';
                }
                return $cache[$key];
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
                if (($r->photos_count ?? 0) > 0) {
                    return '<button type="button" class="btn btn-primary btn-xs" onclick="openRecordPhotosModal(' . $r->Id_Record . ', false)"><i class="fas fa-images"></i> ' . $r->photos_count . '</button>';
                }
                return '<span class="text-muted">-</span>';
            })
            ->rawColumns(['correctness_badge', 'foto_btn'])
            ->make(true);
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
                  ->orWhere('Code_Item_Rack', 'LIKE', '%'.$codeItem.'%');
            })
            ->where('Status_Request', 'Waiting')
            ->get(['Id_Request', 'Area_Request', 'Sum_Request']);

        // 2. Jika tidak ada yang cocok, cek Design_Changes_Request
        if ($requests->isEmpty()) {
            $requests = RequestModel::where('Code_Rack', $codeRack)
                ->where('Status_Request', 'Waiting')
                ->whereNotNull('Design_Changes_Request')
                ->where('Design_Changes_Request', '!=', '')
                ->get(['Id_Request', 'Area_Request', 'Sum_Request']);
        }

        return response()->json([
            'count' => $requests->count(),
            'requests' => $requests->map(function ($r) {
                return [
                    'id' => $r->Id_Request,
                    'area' => $r->Area_Request ?: '',
                    'sum_request' => $r->Sum_Request,
                ];
            }),
        ]);
    }
}
