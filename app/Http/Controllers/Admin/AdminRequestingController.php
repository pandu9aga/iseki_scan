<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Request as RequestModel;

class AdminRequestingController extends Controller
{
    public function index(Request $request)
    {
        $area = $request->query('area');
        $check_id = $request->query('check_id');
        $code_rack = $request->query('code_rack');
        $code_item = $request->query('code_item');
        $filter_date = $request->query('date');
        $filter_month = $request->query('month');
        $filter_checker = $request->query('checker');

        return view('admins.requesting.index', compact('area', 'check_id', 'code_rack', 'code_item', 'filter_date', 'filter_month', 'filter_checker'));
    }

    public function create(Request $request)
    {
        $now = Carbon::now();

        // Ambil ID admin dari session (dari tabel users)
        $adminId = session('Id_User');

        // Validasi: ID admin harus ada, tidak boleh null
        if (!$adminId) {
            return redirect()->back()->with('error', 'Session admin tidak ditemukan. Silakan login ulang.');
        }

        $request->validate([
            'Code_Item' => 'required',
            'Code_Rack' => 'required',
            'Sum_Request' => 'required|integer|min:1',
            'Urgent_Request' => 'nullable|boolean',
        ], [
            'Code_Item.required' => 'Kode item wajib diisi',
            'Code_Rack.required' => 'Kode rack wajib diisi',
            'Sum_Request.required' => 'Jumlah permintaan wajib diisi',
            'Sum_Request.integer' => 'Jumlah permintaan harus berupa angka',
            'Sum_Request.min' => 'Jumlah permintaan minimal 1',
        ]);

        $codeItem = substr($request->input('Code_Item'), 0, 12);

        // Cek apakah sudah ada request dengan status belum di-Record pada area yang sama
        $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($request->input('Area_Request'));
        $existing = \App\Http\Controllers\Helper\AreaRackHelper::findActiveRequestForLocation($request->input('Code_Rack'), $locPrefix);

        if ($existing) {
            $msg = 'Item ini sudah pernah direquest dan masih menunggu.';

            $statusInfo = $existing->mcStatusInfo();
            if ($statusInfo['label']) {
                $msg .= " Status MC: {$statusInfo['label']}";
                if ($statusInfo['time']) {
                    $msg .= " ({$statusInfo['time']})";
                }
                $msg .= '.';
            }

            return redirect()->back()->with('error', $msg);
        }

        // Tentukan waktu efektif: Urgent bypass cutoff, non-urgent pakai aturan 15:30
        $isUrgent = $request->has('Urgent_Request') && $request->input('Urgent_Request');
        $shifted = false;

        if ($isUrgent) {
            $date = $now->format('Y-m-d');
            $timeNow = $now->format('H:i:s');
        } else {
            $effective = \App\Models\SpecialDate::resolveEffectiveRequestTime($now);
            $date = $effective['date'];
            $timeNow = $effective['time'];
            $shifted = $effective['shifted'];
        }

        $newRequest = new RequestModel();
        $newRequest->Day_Request = $date;
        $newRequest->Time_Request = $timeNow;
        $newRequest->Actual_Submitted_At = $now;
        $newRequest->Code_Item_Rack = $codeItem;
        $newRequest->Code_Rack = $request->input('Code_Rack');
        $newRequest->Id_User = $adminId;    // ID admin dari tabel users
        $newRequest->Is_User = 1;           // Flag: ini dari admin
        $newRequest->Status_Request = 'Waiting';
        $newRequest->Sum_Request = $request->input('Sum_Request');

        if ($request->filled('Correctness')) {
            $newRequest->Correctness_Request = $request->input('Correctness');
        }

        if ($request->input('Area_Request') !== '') {
            $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($request->input('Area_Request'));
        $newRequest->Area_Request = $locPrefix ?? $request->input('Area_Request');
        }

        // tambahkan urgent_request
        $newRequest->Urgent_Request = $isUrgent ? 1 : 0;

        $newRequest->save();

        $filterParams = array_filter($request->only(['date', 'month', 'checker']));

        if ($request->has('check_id') && !empty($request->input('check_id'))) {
            $check = \App\Models\Check::find($request->input('check_id'));
            if ($check) {
                $check->Status_Check = null;
                $check->save();
            }
            if ($request->input('return_to_check') == 1) {
                return redirect()->route('admin.check', $filterParams)->with('success', 'Request berhasil dibuat dan Check ditandai Selesai.');
            }
        }

        // Flash message: beritahu admin jika request digeser
        if ($shifted) {
            $msg = 'Request melewati jam 15:30, dicatat sebagai request tanggal '
                . Carbon::parse($date)->translatedFormat('d F Y') . ' jam 07:00.';
        } else {
            $msg = 'Request berhasil dibuat.';
        }

        return redirect()->back()->with('success', $msg);
    }

    public function check(Request $request)
    {
        $codeRack = $request->input('Code_Rack');
        $rawItem = (string) $request->input('Code_Item');
        $cleanItem = preg_replace('/[^\p{L}\p{N}]/u', '', $rawItem);
        $codeItem = substr($cleanItem, 0, 12);

        $exists = RequestModel::where('Code_Rack', $codeRack)
            ->where(function ($q) use ($cleanItem, $codeItem) {
                $q->where('Code_Item_Rack', $cleanItem)
                  ->orWhere('Code_Item_Rack', $codeItem)
                  ->orWhere('Code_Item_Rack', 'LIKE', '%' . $codeItem . '%');
            })
            ->exists();

        return response()->json([
            'status' => $exists ? 'correct' : 'incorrect'
        ]);
    }

    public function getData(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));

        $query = RequestModel::with(['member', 'user'])
            ->whereDate('Day_Request', $date)
            ->orderBy('Time_Request', 'desc');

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
            ->addColumn('status_badge', function ($r) {
                if ($r->Status_Request === 'Waiting') {
                    return '<span class="badge badge-warning">Waiting</span>';
                } elseif ($r->Status_Request === 'Done') {
                    return '<span class="badge badge-success">Done</span>';
                }
                return '<span class="badge badge-secondary">' . e($r->Status_Request ?? '-') . '</span>';
            })
            ->addColumn('time_short', function ($r) {
                return $r->Time_Request ? substr($r->Time_Request, 0, 5) : '-';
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
            ->rawColumns(['status_badge'])
            ->make(true);
    }

    public function checkDuplicate(Request $request)
    {
        $codeRack = $request->input('Code_Rack');
        $areaRequest = trim((string) $request->input('Area_Request', ''));
        $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($areaRequest);

        $existing = \App\Http\Controllers\Helper\AreaRackHelper::findActiveRequestForLocation($codeRack, $locPrefix);

        if ($existing) {
            // Jika Is_User = 1 → langsung tampilkan "Admin", tidak perlu lookup member
            $name = 'Unknown';
            if ($existing->Is_User == 1) {
                $name = 'Admin';
            } else {
                $name = optional($existing->member)->Name_Member ?? 'Unknown';
            }

            $statusInfo = $existing->mcStatusInfo();

            return response()->json([
                'exists' => true,
                'name' => $name,
                'day' => $existing->Day_Request,
                'time' => $existing->Time_Request,
                'status' => $statusInfo['label'],
                'status_badge' => $statusInfo['badge'],
                'status_time' => $statusInfo['time'],
                'status_note' => $statusInfo['note'],
            ]);
        }

        return response()->json(['exists' => false]);
    }
}
