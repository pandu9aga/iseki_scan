@extends('layouts.mc')
@section('content')
    <div class="container-fluid">
        <h1 class="h3 mb-2 text-gray-800">Request</h1>
        <div class="d-sm-flex align-items-center justify-content-between mb-1">
            <a class="d-sm-inline-block btn btn-md btn-primary shadow-sm m-3" href="{{ route('mc_submission') }}">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back
            </a>
            <button class="d-sm-inline-block btn btn-md btn-success shadow-sm m-3" data-toggle="modal" data-target="#downloadExcelModal" type="button">
                <i class="fas fa-file-excel fa-sm text-white-50"></i> Download Excel
            </button>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Request Search</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-fixed table-bordered table-sm table-hover" id="dataTable" cellspacing="0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Area</th>
                                <th>Name</th>
                                <th>Item</th>
                                <th>Rack <span class="text-white">-------</span></th>
                                <th>No Rack</th>
                                <th>Type Tractor</th>
                                <th>Time Request</th>
                                <th>Ready Stock</th>
                                <th>Sum Stock</th>
                                <th>Estimation Date</th>
                                <th>OK Stock</th>
                                <th>Stock Shipping</th>
                                <th>Time Record</th>
                                <th>Status Request</th>
                                <th>Sum Request</th>
                                <th>Urgenity</th>
                                <th>Member Request</th>
                                <th>Sum Record</th>
                                <th>Member Record</th>
                                <th>Updated</th>
                                <th class="text-center">Foto</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Download Excel -->
    <div class="modal fade" id="downloadExcelModal" tabindex="-1" role="dialog" aria-labelledby="downloadExcelModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="downloadExcelModalLabel">
                        <i class="fas fa-file-excel mr-2"></i>Download Excel - Advanced Search
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('mc_submission.export_search') }}" method="GET" target="_blank" id="exportSearchForm">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="exportStatus"><strong>Status Ready <span class="text-danger">*</span></strong></label>
                            <select class="form-control" id="exportStatus" name="status" required>
                                <option value="">-- Pilih Status --</option>
                                <option value="no_status">No Status</option>
                                <option value="ready">Ready Stock</option>
                                <option value="shipping">Shipping</option>
                                <option value="design_change">Design Change</option>
                                <option value="production">Production</option>
                                <option value="qc">QC</option>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="exportStartDate"><strong>Start Date <span class="text-danger">*</span></strong></label>
                                <input type="date" class="form-control" id="exportStartDate" name="start_date" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="exportEndDate"><strong>End Date <span class="text-danger">*</span></strong></label>
                                <input type="date" class="form-control" id="exportEndDate" name="end_date" required>
                            </div>
                        </div>
                        <div class="alert alert-info py-2 mb-0">
                            <small><i class="fas fa-info-circle"></i> Data yang didownload akan difilter berdasarkan status dan range tanggal request yang dipilih.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-download mr-1"></i>Download
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@include('partials.record_photos_modal')
@endsection

@section('style')
    <link href="{{ asset('vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <style>
        /* Hanya atur font & padding */
        table.dataTable th,
        table.dataTable td {
            white-space: nowrap;
            padding: 0.3rem;
            font-size: 14px;
        }

        /* Optional: pastikan card tidak terlalu tinggi */
        .card-body {
            padding: 1rem;
        }

        #dataTable th.no-col,
        #dataTable td.no-col {
            width: 40px !important;
            min-width: 40px !important;
            max-width: 40px !important;
            text-align: center;
        }
    </style>
@endsection

@section('script')
    <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>

    <script>
        $(document).ready(function () {
            // Kirim daftar member ke JS
            const members = @json($members); // ← ini penting!

            if ($.fn.dataTable.isDataTable('#dataTable')) {
                $('#dataTable').DataTable().destroy();
            }

            var table = $('#dataTable').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 100,
                autoWidth: false,
                ajax: {
                    url: "{{ route('mc_submission.search') }}",
                    type: 'GET',
                    data: function (d) {
                        d.statusFilter = $('.status-filter').val();
                    },
                    error: function (xhr) {
                        console.error('AJAX Error:', xhr.responseText);
                        alert('Failed to load data. See console for details.');
                    }
                },
                columns: [
                    { data: null, name: 'No', orderable: false, searchable: false, width: '40px', className: 'text-center no-col' },
                    { data: 'Area_Request', name: 'Area_Request', searchable: true },
                    { data: 'Name', name: 'Name', searchable: false },
                    { data: 'Code_Item_Rack', name: 'Code_Item_Rack', searchable: true },
                    { data: 'Code_Rack', name: 'Code_Rack', searchable: true, width: 'auto' },
                    { data: 'No_Rack', name: 'No_Rack', searchable: false, orderable: false },
                    { data: 'Type_Tractor_Rack', name: 'Type_Tractor_Rack', searchable: false, orderable: false },
                    { data: 'Day_Request', name: 'Day_Request', searchable: true, orderable: true },
                    { data: 'ready_status_display', name: 'ready_status_display', searchable: true, orderable: true },
                    { data: 'Sum_Stock', name: 'Sum_Stock', searchable: false },
                    { data: 'Estimation_Stock', name: 'Estimation_Stock', searchable: false },
                    { data: 'Ok_Stock', name: 'Ok_Stock', searchable: false, className: 'text-center' },
                    { data: 'Stock_Shipping', name: 'Stock_Shipping', searchable: false, className: 'text-center' },
                    { data: 'Time_Record', name: 'Time_Record', searchable: false },
                    { data: 'Status_Request_Display', name: 'Status_Request_Display', searchable: false },
                    { data: 'Sum_Request', name: 'Sum_Request', searchable: false },
                    { data: 'Urgent_Request', name: 'Urgent_Request', searchable: false },
                    { data: 'Member_Request', name: 'Id_User', searchable: true }, // ← penting!
                    { data: 'Sum_Record', name: 'Sum_Record', searchable: false },
                    { data: 'Member_Record', name: 'Member_Record', searchable: false },
                    { data: 'Updated_At_Request', name: 'Updated_At_Request', searchable: false },
                    { data: 'Foto', name: 'Foto', orderable: false, searchable: false, className: 'text-center' }
                ],
                order: [[7, 'desc']], // urutkan berdasarkan Time Request
                drawCallback: function () {
                    this.api().column(0, { search: 'applied', order: 'applied' }).nodes().each(function (cell, i) {
                        cell.innerHTML = i + 1;
                    });
                },
                // Nonaktifkan fitur yang bentrok
                scrollY: '480px',
                scrollY: true,
                scrollX: true,
                scrollCollapse: true,
                initComplete: function () {
                    var api = this.api();
                    var header = $(api.table().header());

                    // Buat baris filter
                    if (header.find('tr').length === 1) {
                        var filterRow = $('<tr class="filter-row"></tr>');
                        header.append(filterRow);
                    }

                    var filterRow = header.find('tr.filter-row');
                    filterRow.empty();

                    const filterable = [1, 3, 4, 8, 17];

                    api.columns().every(function (index) {
                        var column = this;

                        if (!filterable.includes(index)) {
                            filterRow.append('<th></th>');
                            return;
                        }

                        if (index === 17) {
                            // Kolom Member Request → dropdown
                            var select = $(`<select class="form-control form-control-sm member-filter"><option value="">All</option></select>`);
                            members.forEach(member => {
                                select.append(`<option value="${member.Id_Member}">${member.Name_Member}</option>`);
                            });
                            select.on('change', function () {
                                column.search(this.value).draw();
                            });
                            filterRow.append($('<th>').append(select));
                        } else if (index === 8) {
                            // Kolom Ready Stock → status dropdown
                            var select = $(`<select class="form-control form-control-sm status-filter">
                                                                        <option value="">All Status</option>
                                                                        <option value="ready">Ready</option>
                                                                        <option value="shipping">Shipping</option>
                                                                        <option value="production">Production</option>
                                                                        <option value="design_change">Design Change</option>
                                                                        <option value="qc">QC</option>
                                                                    </select>`);
                            select.on('change', function () {
                                // Kirim ke server via custom parameter
                                table.ajax.reload();
                            });
                            filterRow.append($('<th>').append(select));
                        } else {
                            // Kolom lain → input text (debounce 400ms agar tidak spam request setiap ketikan)
                            var searchTimeout;
                            var input = $(`<input type="text" class="form-control form-control-sm" placeholder="Search" />`)
                                .on('keyup change clear', function () {
                                    var val = this.value;
                                    clearTimeout(searchTimeout);
                                    searchTimeout = setTimeout(function () {
                                        column.search(val).draw();
                                    }, 400);
                                });
                            filterRow.append($('<th>').append(input));
                        }
                    });
                }
            });

            function syncColumnWidths() {
                var headerTable = $('.DTFC_LeftHeadWrapper table, .dataTables_scrollHead table');
                var bodyTable = $('.DTFC_LeftBodyWrapper table, .dataTables_scrollBody table');

                // Ambil lebar tiap kolom dari body (yang akurat)
                bodyTable.find('tbody tr:first-child td').each(function (i) {
                    var width = $(this).outerWidth();
                    // Terapkan ke header
                    headerTable.find('thead th:eq(' + i + ')').outerWidth(width);
                });
            }

            // Panggil setelah draw
            $('#dataTable').on('draw.dt', function () {
                setTimeout(function () {
                    if (table.fixedColumns) {
                        table.fixedColumns().relayout();
                    }
                    syncColumnWidths(); // tambahan
                }, 100);
            });
            // OK Stock switch
            $(document).on('change', '.ok-stock-switch', function() {
                var input = $(this);
                var requestId = input.data('id');
                var isChecked = input.is(':checked') ? 1 : 0;
                
                $.ajax({
                    url: '{{ url("mc_submission/ok-stock") }}/' + requestId,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        status: isChecked
                    },
                    success: function(response) {
                        if(!response.success) {
                            alert(response.message || 'Gagal update status!');
                            input.prop('checked', !isChecked);
                        }
                    },
                    error: function() {
                        alert('Terjadi kesalahan saat menghubungi server!');
                        input.prop('checked', !isChecked);
                    }
                });
            });

            // Stock Shipping inline save on blur
            $(document).on('change', '.stock-shipping-input', function() {
                var input = $(this);
                var requestId = input.data('id');
                var value = input.val();
                
                $.ajax({
                    url: '{{ url("mc_submission/stock-shipping") }}/' + requestId,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        stock_shipping: value
                    },
                    success: function(response) {
                        if(response.success) {
                            // Enable/disable the OK switch based on stock shipping value
                            var okSwitch = $('#okSwitch_' + requestId);
                            var hintText = okSwitch.closest('td').find('small');
                            if(value && parseInt(value) > 0) {
                                okSwitch.prop('disabled', false);
                                hintText.hide();
                            } else {
                                okSwitch.prop('disabled', true);
                                okSwitch.prop('checked', false);
                                hintText.show();
                            }
                        } else {
                            alert('Gagal menyimpan Stock Shipping!');
                        }
                    },
                    error: function() {
                        alert('Terjadi kesalahan saat menghubungi server!');
                    }
                });
            });
        });
    </script>
@endsection
