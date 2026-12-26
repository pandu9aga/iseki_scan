@extends('layouts.main')

@section('content')
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 mb-0 text-gray-800">Rack Stock</h1>
        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
            <div class="d-flex flex-wrap align-items-center mr-2" style="gap: 6px;">
                <span class="small font-weight-bold">Area Aktif:</span>
                @foreach(['M', 'W', 'E', 'I', 'P', 'GR'] as $areaOpt)
                    <label class="small mb-0 d-flex align-items-center" style="cursor: pointer; gap: 2px;">
                        <input type="checkbox" class="active-area-checkbox" value="{{ $areaOpt }}" {{ in_array($areaOpt, $activeAreas ?? []) ? 'checked' : '' }}>
                        <span>{{ $areaOpt }}</span>
                    </label>
                @endforeach
            </div>
            <div class="d-flex align-items-center mr-2">
                <button type="button" class="btn btn-outline-dark btn-sm mr-1" data-toggle="modal" data-target="#thresholdRulesModal">
                    <i class="fas fa-sliders-h mr-1"></i> Atur Batas (%)
                </button>
                <button type="button" class="btn btn-dark btn-sm" id="btnSaveThreshold" title="Simpan Pengaturan Area & Batas">
                    <i class="fas fa-save"></i>
                </button>
            </div>
            <a href="{{ route('admin.rack_stock.export') }}" id="btnExportRackStock" class="btn btn-success btn-sm">
                <i class="fas fa-file-excel mr-1"></i> Export Excel
            </a>
            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#importRackStockModal">
                <i class="fas fa-file-upload mr-1"></i> Import Excel
            </button>
            <button type="button" class="btn btn-primary btn-sm" id="btnSyncLabel">
                <i class="fas fa-sync-alt mr-1"></i> Sync dari iseki_label
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
            {{ session('success') }}
            <button type="button" class="close py-2" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-2 d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Kapasitas &amp; Stok Part per Rak/Cell</h6>
            <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                <div class="d-flex align-items-center">
                    <label for="filterAreaPrefix" class="small mb-0 mr-2 font-weight-bold">Filter Area:</label>
                <select id="filterAreaPrefix" class="form-control form-control-sm" style="width: 170px;">
                    <option value="ALL">Semua Area</option>
                    <option value="M">M (Tengah)</option>
                    <option value="E">E (Timur)</option>
                    <option value="W">W (Barat)</option>
                    <option value="I">I (Inspeksi)</option>
                    <option value="GR">GR (Gear)</option>
                    <option value="P">P (Painting)</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-hover" id="rackStockTable" width="100%" cellspacing="0" style="font-size: 13px;">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-center" style="width:40px;">No</th>
                            <th>Rack No</th>
                            <th>Item Code</th>
                            <th>Part Name</th>
                            <th>Lokasi (Rack Cell)</th>
                            <th class="text-center">Qty / Pack</th>
                            <th class="text-center">Max Qty</th>
                            <th class="text-center">Current Qty</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Atur Batas Auto Req Dinamis -->
<div class="modal fade" id="thresholdRulesModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-sliders-h mr-1"></i> Pengaturan Batas Auto Request (%)</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-3">
                    <label for="inputMinPercent" class="small font-weight-bold">Persentase Default (%) <small class="text-muted">(dipakai jika tidak ada rule yang cocok)</small></label>
                    <input type="number" id="inputMinPercent" class="form-control form-control-sm" min="1" max="100" value="{{ $minPercent ?? 30 }}">
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small font-weight-bold">Aturan per Range Max Capacity (Max Qty):</span>
                    <button type="button" class="btn btn-primary btn-xs" id="btnAddThresholdRule">
                        <i class="fas fa-plus"></i> Tambah Rule
                    </button>
                </div>
                <table class="table table-bordered table-sm mb-0" style="font-size: 12px;">
                    <thead class="thead-light">
                        <tr>
                            <th>Min Max Qty</th>
                            <th>Max Max Qty <small>(kosong = &infin;)</small></th>
                            <th>Batas (%)</th>
                            <th class="text-center" style="width: 40px;">#</th>
                        </tr>
                    </thead>
                    <tbody id="thresholdRulesBody">
                        @foreach($thresholdRules ?? [] as $rule)
                            <tr>
                                <td><input type="number" class="form-control form-control-sm rule-min" min="0" value="{{ $rule['min_qty'] ?? 0 }}"></td>
                                <td><input type="number" class="form-control form-control-sm rule-max" min="0" value="{{ $rule['max_qty'] ?? '' }}" placeholder="∞"></td>
                                <td><input type="number" class="form-control form-control-sm rule-percent" min="1" max="100" value="{{ $rule['percent'] ?? 30 }}"></td>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-remove-rule">&times;</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-dark btn-sm" id="btnSaveThresholdModal"><i class="fas fa-save mr-1"></i> Simpan Pengaturan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="importRackStockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-file-upload mr-1"></i> Import Update / Create Rack Stock</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('admin.rack_stock.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Pilih File Excel (.xlsx / .xls)</label>
                        <input type="file" name="excel" class="form-control-file" accept=".xlsx,.xls" required>
                    </div>
                    <small class="text-muted d-block">
                        Format kolom: <strong>No | Rack No | Location | Qty Per Pack | Max Qty | Current Qty</strong>.<br>
                        - Kolom Location diisi abjad awal lokasi (misal: M, W, E, P, GR).<br>
                        - Kolom Qty yang dikosongkan tidak akan diubah; jika diisi <strong>0</strong> akan diupdate menjadi 0.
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

<!-- Modal Edit Stok Rak -->
<div class="modal fade" id="editStockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-edit mr-1"></i> Edit Stok Rak</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editStockForm">
                @csrf
                <input type="hidden" id="editStockId">
                <div class="modal-body">
                    <div class="small text-muted mb-2" id="editStockInfo"></div>
                    <div class="form-group mb-2">
                        <label class="small mb-1">Satuan Kemasan (Qty / Pack)</label>
                        <input type="number" class="form-control form-control-sm" id="editQtyPerPack" min="0" required>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small mb-1">Max Qty di Rak</label>
                        <input type="number" class="form-control form-control-sm" id="editMaxQty" min="0" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small mb-1">Current Qty (Saat Ini)</label>
                        <input type="number" class="form-control form-control-sm" id="editCurrentQty" min="0" required>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm" id="btnSaveStock">Simpan</button>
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
var rackStockTable;
$(document).ready(function() {
    rackStockTable = $('#rackStockTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.rack_stock.data") }}',
            data: function(d) {
                d.area_prefix = $('#filterAreaPrefix').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'rack_no', name: 'rack_no' },
            { data: 'item_code', name: 'item_code' },
            { data: 'part_name', name: 'part_name' },
            { data: 'lokasi', name: 'rack' },
            { data: 'qty_per_pack', name: 'qty_per_pack', className: 'text-center font-weight-bold' },
            { data: 'max_qty', name: 'max_qty', className: 'text-center font-weight-bold' },
            { data: 'current_qty', name: 'current_qty', className: 'text-center font-weight-bold' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
        ]
    });

    $('#filterAreaPrefix').on('change', function() {
        var prefix = $(this).val();
        $('#btnExportRackStock').attr('href', '{{ route("admin.rack_stock.export") }}?area_prefix=' + encodeURIComponent(prefix));
        rackStockTable.ajax.reload();
    });

    $('#btnAddThresholdRule').on('click', function() {
        $('#thresholdRulesBody').append(
            '<tr>' +
            '<td><input type="number" class="form-control form-control-sm rule-min" min="0" value="0"></td>' +
            '<td><input type="number" class="form-control form-control-sm rule-max" min="0" placeholder="∞"></td>' +
            '<td><input type="number" class="form-control form-control-sm rule-percent" min="1" max="100" value="30"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-remove-rule">&times;</button></td>' +
            '</tr>'
        );
    });

    $(document).on('click', '.btn-remove-rule', function() {
        $(this).closest('tr').remove();
    });

    function saveThresholdSettings(btn) {
        var val = $('#inputMinPercent').val();
        var activeAreas = [];
        $('.active-area-checkbox:checked').each(function() {
            activeAreas.push($(this).val());
        });
        var rules = [];
        $('#thresholdRulesBody tr').each(function() {
            var minQ = $(this).find('.rule-min').val();
            var maxQ = $(this).find('.rule-max').val();
            var pct = $(this).find('.rule-percent').val();
            if (minQ !== '' && pct !== '') {
                rules.push({
                    min_qty: parseInt(minQ, 10),
                    max_qty: maxQ !== '' ? parseInt(maxQ, 10) : null,
                    percent: parseInt(pct, 10)
                });
            }
        });
        btn.prop('disabled', true);
        $.post('{{ route("admin.rack_stock.threshold") }}', {
            _token: '{{ csrf_token() }}',
            min_percent: val,
            active_areas: activeAreas,
            threshold_rules: rules
        }, function(res) {
            btn.prop('disabled', false);
            $('#thresholdRulesModal').modal('hide');
            alert(res.message);
        }).fail(function() {
            btn.prop('disabled', false);
            alert('Gagal menyimpan pengaturan.');
        });
    }

    $('#btnSaveThreshold, #btnSaveThresholdModal').on('click', function() {
        saveThresholdSettings($(this));
    });

    $('#btnSyncLabel').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Syncing...');
        $.post('{{ route("admin.rack_stock.sync") }}', { _token: '{{ csrf_token() }}' }, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-sync-alt mr-1"></i> Sync dari iseki_label');
            alert(res.message);
            rackStockTable.ajax.reload(null, false);
        }).fail(function() {
            btn.prop('disabled', false).html('<i class="fas fa-sync-alt mr-1"></i> Sync dari iseki_label');
            alert('Gagal melakukan sinkronisasi.');
        });
    });

    $('#editStockForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#editStockId').val();
        var btn = $('#btnSaveStock');
        btn.prop('disabled', true).text('Menyimpan...');
        $.post('{{ url("/admin/rack-stock") }}/' + id, {
            _token: '{{ csrf_token() }}',
            qty_per_pack: $('#editQtyPerPack').val(),
            max_qty: $('#editMaxQty').val(),
            current_qty: $('#editCurrentQty').val()
        }, function(res) {
            btn.prop('disabled', false).text('Simpan');
            if (res.success) {
                $('#editStockModal').modal('hide');
                rackStockTable.ajax.reload(null, false);
            }
        }).fail(function() {
            btn.prop('disabled', false).text('Simpan');
            alert('Gagal menyimpan data.');
        });
    });
});

function openEditStockModal(id, rackNo, itemCode, lokasi, qtyPerPack, maxQty, currentQty) {
    $('#editStockId').val(id);
    $('#editStockInfo').html('<strong>' + rackNo + '</strong> | ' + (itemCode || '-') + '<br>Lokasi: ' + (lokasi || '-'));
    $('#editQtyPerPack').val(qtyPerPack);
    $('#editMaxQty').val(maxQty);
    $('#editCurrentQty').val(currentQty);
    $('#editStockModal').modal('show');
}
</script>
@endsection
