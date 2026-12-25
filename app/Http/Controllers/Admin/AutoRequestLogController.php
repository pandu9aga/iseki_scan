<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutoRequestLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Facades\DataTables;

class AutoRequestLogController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->format('Y-m-d');
        $areas = AutoRequestLog::select('area')->distinct()->orderBy('area')->pluck('area');
        $tractors = AutoRequestLog::select('type_tractor')->distinct()->orderBy('type_tractor')->pluck('type_tractor');

        return view('admins.auto_request_logs.index', compact('today', 'areas', 'tractors'));
    }

    public function data(Request $request)
    {
        $query = AutoRequestLog::with(['request.member', 'request.user'])
            ->orderBy('log_date', 'desc')
            ->orderBy('log_time', 'desc')
            ->orderBy('id', 'desc');

        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        if ($date !== '') {
            $query->whereDate('log_date', $date);
        }

        if ($request->filled('location') && $request->location !== 'ALL') {
            $query->where('location', $request->location);
        }
        if ($request->filled('area') && $request->area !== 'ALL') {
            $query->where('area', $request->area);
        }
        if ($request->filled('type_tractor') && $request->type_tractor !== 'ALL') {
            $query->where('type_tractor', $request->type_tractor);
        }
        if ($request->filled('status') && $request->status !== 'ALL') {
            $query->where('status', $request->status);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('part_info', function ($row) {
                return '<strong>' . e($row->code_rack) . '</strong><br><small class="text-muted">' . e($row->item_code ?? '-') . ' - ' . e($row->part_name ?? '-') . '</small>';
            })
            ->addColumn('stock_info', function ($row) {
                return 'Sisa: <strong>' . (int) $row->current_qty . '</strong> / ' . (int) $row->max_qty . '<br><small class="text-muted">Pack: ' . (int) $row->qty_per_pack . ' | Req: ' . (int) $row->suggested_sum_request . '</small>';
            })
            ->addColumn('status_badge', function ($row) {
                if ($row->status === 'requested') {
                    return '<span class="badge badge-success">Requested</span>';
                }
                return '<span class="badge badge-warning">Skipped</span><br><small class="text-danger">' . e($row->reason) . '</small>';
            })
            ->addColumn('request_detail', function ($row) {
                $req = $row->request;
                if (! $req) {
                    return '<span class="text-muted">-</span>';
                }
                $by = $req->display_name ?: '-';
                $time = trim(($req->Day_Request ?? '') . ' ' . ($req->Time_Request ?? ''));
                return 'Sum: <strong>' . (int) $req->Sum_Request . '</strong> (' . e($req->Status_Request) . ')<br><small class="text-muted">Oleh: ' . e($by) . '<br>' . e($time) . '</small>';
            })
            ->rawColumns(['part_info', 'stock_info', 'status_badge', 'request_detail'])
            ->make(true);
    }
}
