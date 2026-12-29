<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Request as RequestModel; // alias supaya tidak bentrok
use App\Models\Rack;

class RequestController extends Controller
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

        return view('users.requests.index', compact('area', 'check_id', 'code_rack', 'code_item', 'filter_date', 'filter_month', 'filter_checker'));
    }



    public function create(Request $request)
    {
        $now = Carbon::now();
        $Id_User = session('Id_Member');

        $request->validate([
            'Code_Rack' => 'required',
            'Sum_Request' => 'required|integer|min:1',
            'Urgent_Request' => 'nullable|boolean',
        ], [
            'Code_Rack.required' => 'Kode rack wajib diisi',
            'Sum_Request.required' => 'Jumlah permintaan wajib diisi',
            'Sum_Request.integer' => 'Jumlah permintaan harus berupa angka',
            'Sum_Request.min' => 'Jumlah permintaan minimal 1',
        ]);

        $codeRack = $request->input('Code_Rack');
        $rack = Rack::where('Code_Rack', $codeRack)->first();

        if (!$rack || empty($rack->Code_Item_Rack)) {
            return redirect()->back()->withInput()->with('error', "Kode rack '{$codeRack}' tidak ditemukan atau belum memiliki kode item.");
        }

        $codeItem = substr($rack->Code_Item_Rack, 0, 12);

        // Cek apakah sudah ada request untuk kode rack ini yang belum di-Record pada area yang sama
        $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($request->input('Area_Request'));
        $existing = \App\Http\Controllers\Helper\AreaRackHelper::findActiveRequestForLocation($codeRack, $locPrefix);

        if ($existing) {
            $memberName = $existing->member->Name_Member ?? 'Member lain';
            $waktu = $existing->Day_Request . ' ' . substr($existing->Time_Request, 0, 5);
            $msg = "Kode rack '{$codeRack}' sudah pernah direquest oleh {$memberName} ({$waktu}) dan belum di-Record.";

            $statusInfo = $existing->mcStatusInfo();
            if ($statusInfo['label']) {
                $msg .= " Status MC: {$statusInfo['label']}";
                if ($statusInfo['time']) {
                    $msg .= " ({$statusInfo['time']})";
                }
                $msg .= '.';
            }

            return redirect()->back()->withInput()->with('error', $msg);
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
        $newRequest->Code_Rack = $codeRack;
        $newRequest->Id_User = $Id_User;
        $newRequest->Status_Request = 'Waiting';
        $newRequest->Sum_Request = $request->input('Sum_Request');

        if ($request->filled('Correctness')) {
            $newRequest->Correctness_Request = $request->input('Correctness');
        }

        if ($request->input('Area_Request') !== '') {
            $locPrefix = \App\Http\Controllers\Helper\AreaRackHelper::locationFromAreaName($request->input('Area_Request'));
        $newRequest->Area_Request = $locPrefix ?? $request->input('Area_Request');
        }

        // Snapshot area member saat request dibuat
        if ($Id_User) {
            $member = \App\Models\Member::find($Id_User);
            if ($member && !empty($member->Member_Area)) {
                $newRequest->Member_Area_Request = $member->Member_Area;
            }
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
                return redirect()->route('user.check', $filterParams)->with('success', 'Request berhasil dibuat dan Check ditandai Selesai.');
            }
        }

        // Flash message: beritahu user jika request digeser
        if ($shifted) {
            $msg = 'Request melewati jam 15:30, dicatat sebagai request tanggal '
                . Carbon::parse($date)->translatedFormat('d F Y') . ' jam 07:00.';
        } else {
            $msg = 'Request berhasil dibuat.';
        }

        // return redirect()->route('submission')->with('success', 'Request berhasil dibuat.');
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
            $statusInfo = $existing->mcStatusInfo();

            return response()->json([
                'exists' => true,
                'name' => $existing->member->Name_Member ?? 'Unknown',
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
