@extends('layouts.main')

@section('content')
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 mb-0 text-gray-800">Auto Req Log</h1>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-2 d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
            <h6 class="m-0 font-weight-bold text-primary">Catatan Auto Request</h6>
            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                <input type="date" id="filterDate" class="form-control form-control-sm" value="{{ $today }}" style="width: 145px;">
                <select id="filterLocation" class="form-control form-control-sm" style="width: 120px;">
                    <option value="ALL">Semua Loc</option>
                    <option value="M">M</option>
                    <option value="I">I</option>
                    <option value="E">E</option>
                    <option value="W">W</option>
                </select>
                <select id="filterArea" class="form-control form-control-sm" style="width: 130px;">
                    <option value="ALL">Semua Area</option>
                    @foreach($areas as $a)
                        <option value="{{ $a }}">{{ $a }}</option>
                    @endforeach
                </select>
                <select id="filterTractor" class="form-control form-control-sm" style="width: 140px;">
                    <option value="ALL">Semua Traktor</option>
                    @foreach($tractors as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
                <select id="filterStatus" class="form-control form-control-sm" style="width: 125px;">
                    <option value="ALL">Semua Status</option>
                    <option value="skipped">Skipped</option>
                    <option value="requested">Requested</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-hover" id="autoReqLogTable" width="100%" cellspacing="0" style="font-size: 13px;">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-center" style="width:40px;">No</th>
                            <th>Waktu</th>
                            <th>Part &amp; Rack</th>
                            <th class="text-center">Area / Loc</th>
                            <th>Type Tractor</th>
                            <th>Stok &amp; Qty Req</th>
                            <th class="text-center">Status</th>
                            <th>Detail Request</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('style')
<link href="{{ asset('vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
@endsection

@section('script')
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
<script>
$(document).ready(function() {
    var table = $('#autoReqLogTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.auto_req_log.data") }}',
            data: function(d) {
                d.date = $('#filterDate').val();
                d.location = $('#filterLocation').val();
                d.area = $('#filterArea').val();
                d.type_tractor = $('#filterTractor').val();
                d.status = $('#filterStatus').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'log_time', name: 'log_time', className: 'text-center' },
            { data: 'part_info', name: 'code_rack' },
            { data: 'area', name: 'area', className: 'text-center', render: function(data, type, row) { return data + ' (' + row.location + ')'; } },
            { data: 'type_tractor', name: 'type_tractor' },
            { data: 'stock_info', name: 'current_qty', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status', className: 'text-center' },
            { data: 'request_detail', name: 'id_request', orderable: false, searchable: false }
        ]
    });

    $('#filterDate, #filterLocation, #filterArea, #filterTractor, #filterStatus').on('change', function() {
        table.ajax.reload();
    });
});
</script>
@endsection
