@extends('layouts.main')

@section('content')
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 mb-0 text-gray-800">List Picking</h1>
        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#importPickingModal">
            <i class="fas fa-file-upload mr-1"></i> Upload List Excel
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
            {{ session('success') }}
            <button type="button" class="close py-2" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
            {{ session('error') }}
            <button type="button" class="close py-2" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-2 d-flex flex-wrap align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Data List Picking</h6>
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <select id="filterLocation" class="form-control form-control-sm" style="width: 140px;">
                    <option value="ALL">Semua Lokasi</option>
                    <option value="M">M (Sub/Main)</option>
                    <option value="I">I (Inspeksi)</option>
                    <option value="E">E (Mowcol)</option>
                    <option value="W">W (Trans/Axle/Eng)</option>
                </select>
                <select id="filterArea" class="form-control form-control-sm" style="width: 140px;">
                    <option value="ALL">Semua Area</option>
                    @foreach($areas as $area)
                        <option value="{{ $area }}">{{ $area }}</option>
                    @endforeach
                </select>
                <select id="filterTractor" class="form-control form-control-sm" style="width: 160px;">
                    <option value="ALL">Semua Tipe Traktor</option>
                    @foreach($tractors as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-hover" id="pickingTable" width="100%" cellspacing="0" style="font-size: 13px;">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-center" style="width:40px;">No</th>
                            <th>Part</th>
                            <th>Rack</th>
                            <th class="text-center">Area</th>
                            <th class="text-center">Location</th>
                            <th>Type Tractor</th>
                            <th class="text-center">Qty Pick</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Excel -->
<div class="modal fade" id="importPickingModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-file-upload mr-1"></i> Upload List Picking Excel</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('admin.picking_list.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Pilih File Excel (.xlsx / .xls)</label>
                        <input type="file" name="excel" class="form-control-file" accept=".xlsx,.xls" required>
                    </div>
                    <small class="text-muted d-block">
                        - Sheet: <code>sub_assy</code> / <code>main_line</code> (M), <code>inspeksi</code> (I), <code>mowcol</code> (E), <code>transmisi</code> / <code>front_axle</code> / <code>sub_engine</code> (W).<br>
                        - Row 8 (kolom R..dst sampai sel kosong): Type Tractor.<br>
                        - Row 9..dst: Kolom K = Code Rack, Kolom R..dst = Qty Pick.<br>
                        - Teks yang dicoret (strikethrough) otomatis dilewati.<br>
                        - Data lama pada pasangan (Area + Type Tractor) yang sama akan ditimpa.
                    </small>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info btn-sm">Upload &amp; Proses</button>
                </div>
            </form>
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
    var pickingTable = $('#pickingTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.picking_list.data") }}',
            data: function(d) {
                d.location = $('#filterLocation').val();
                d.area = $('#filterArea').val();
                d.type_tractor = $('#filterTractor').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'part_info', name: 'item_code' },
            { data: 'code_rack', name: 'code_rack' },
            { data: 'area', name: 'area', className: 'text-center' },
            { data: 'location', name: 'location', className: 'text-center font-weight-bold' },
            { data: 'type_tractor', name: 'type_tractor' },
            { data: 'qty_pick', name: 'qty_pick', className: 'text-center font-weight-bold' }
        ]
    });

    $('#filterLocation, #filterArea, #filterTractor').on('change', function() {
        pickingTable.ajax.reload();
    });
});
</script>
@endsection
