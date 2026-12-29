@extends('layouts.main')
@section('content')
<!-- Begin Page Content -->
<div class="container-fluid">

    <h1 class="h3 mb-2 text-gray-800" id="top">Recording</h1>

    <div id="reader_item" class="mx-auto" style="max-width: 300px;"></div>
    <div id="reader_rack" class="mx-auto" style="max-width: 300px;"></div>
    <!-- DataTales Example -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col">
                    <div class="p-5">
                        @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <span class="badge bg-success">Success</span> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        @endif

                        @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <span class="badge bg-danger">Error</span> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        @endif
                        <form class="user text-center" action="{{ route('admin.recording.create') }}" id="recordForm"
                            method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="col-lg-6 col-md-6 text-center">
                                    <div class="form-group mb-2">
                                        <span style="font-size: small;">Item Code</span>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="Code_Item"
                                                onkeyup="this.value = this.value.toUpperCase();" id="Code_Item"
                                                class="form-control form-control-sm @error('Code_Item') is-invalid @enderror"
                                                value="{{ old('Code_Item') }}" required readonly>
                                            <div class="input-group-append">
                                                <a href="#top" class="btn btn-warning btn-sm" id="scanItem">
                                                    Scan
                                                </a>
                                            </div>
                                        </div>
                                        @error('Code_Item')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-lg-6 col-md-6 text-center">
                                    <div class="form-group mb-2">
                                        <span style="font-size: small;">Rack Code</span>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="Code_Rack"
                                                onkeyup="this.value = this.value.toUpperCase();" id="Code_Rack"
                                                class="form-control form-control-sm @error('Code_Rack') is-invalid @enderror"
                                                value="{{ old('Code_Rack') }}" required readonly>
                                            <div class="input-group-append">
                                                <a href="#top" class="btn btn-warning btn-sm" id="scanRack">
                                                    Scan
                                                </a>
                                            </div>
                                        </div>
                                        @error('Code_Rack')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 text-center">
                                    <div class="form-group mb-2">
                                        <label for="Sum_Record" style="font-size: small;" class="mb-1">Sum Record</label>
                                        <input type="number" name="Sum_Record" id="Sum_Record"
                                            class="form-control form-control-sm @error('Sum_Record') is-invalid @enderror"
                                            value="{{ old('Sum_Record', 1) }}" min="1" step="1" required>
                                        @error('Sum_Record')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 text-center" id="record_photos_wrapper" style="display: none;">
                                    <div class="form-group mb-2">
                                        <label style="font-size: small;" class="mb-1 d-block">Foto <span class="text-danger">*</span> (Wajib untuk GR)</label>
                                        <label for="record_photos" class="btn btn-outline-info btn-sm btn-block mb-0" style="border-style: dashed; border-width: 1.5px; cursor: pointer;">
                                            <i class="fas fa-camera mr-1"></i> Pilih / Tambah Foto
                                        </label>
                                        <input type="file" name="photos[]" id="record_photos"
                                            class="d-none @error('photos.*') is-invalid @enderror"
                                            multiple accept="image/*" capture="environment">
                                        <div id="record_photos_preview" class="d-flex flex-wrap justify-content-center mt-2" style="gap: 8px;"></div>
                                        @error('photos.*')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <input type="hidden" id="Correctness" name="Correctness" value="">
                            </div>
                            <hr>
                            <span id="status_code" class="status"></span>
                            <hr>
                            <div class="row">
                                <div class="col-lg-3 col-md-3 text-center"></div>
                                <div class="col-lg-6 col-md-6 text-center">
                                    <button type="button" id="saveBtn" class="btn btn-info btn-user"
                                        style="padding-left: 50px; padding-right: 50px;">
                                        Save
                                    </button>
                                </div>
                                <div class="col-lg-3 col-md-3 text-center"></div>
                            </div>
                        </form>

                        {{-- Request Label WMS — input No Rack manual, kirim ke grup WA (antrian wa_queues) --}}
                        <div class="row mt-2">
                            <div class="col-lg-3 col-md-3 text-center"></div>
                            <div class="col-lg-6 col-md-6 text-center">
                                <button type="button" class="btn btn-success btn-user" data-toggle="modal"
                                    data-target="#labelWmsModal" style="padding-left: 30px; padding-right: 30px;">
                                    <i class="fas fa-tag mr-1"></i> Request Label WMS
                                </button>
                            </div>
                            <div class="col-lg-3 col-md-3 text-center"></div>
                        </div>

                        <!-- Modal Pilih Area -->
                        <div class="modal fade" id="areaModal" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document" style="display: flex; align-items: center; min-height: calc(100vh - 1rem); margin: 0.5rem auto;">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Pilih Area Supply</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div id="areaOptions" class="list-group"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Modal Error -->
                        <div class="modal fade" id="errorModal" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title">Kode Part Salah</h5>
                                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Tidak ada request dengan kode part tersebut</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Request Label WMS -->
                        <div class="modal fade" id="labelWmsModal" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <form action="{{ route('admin.recording.requestLabel') }}" method="POST">
                                        @csrf
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title">
                                                <i class="fas fa-tag mr-1"></i> Request Label WMS
                                            </h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group mb-0">
                                                <label for="No_Rack_Label" style="font-size: small; font-weight: 600;">
                                                    No Rack <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="No_Rack" id="No_Rack_Label"
                                                    class="form-control @error('No_Rack') is-invalid @enderror"
                                                    onkeyup="this.value = this.value.toUpperCase();"
                                                    placeholder="Masukkan No Rack" autocomplete="off" required>
                                                @error('No_Rack')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <small class="text-muted">Isi No Rack yang akan dimintakan label WMS.</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-paper-plane mr-1"></i> Kirim Permintaan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data View Card -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    <h6 class="m-0 font-weight-bold text-primary flex-shrink-0">
                        <i class="fas fa-database mr-1"></i>Data Record
                    </h6>
                    <div class="d-flex align-items-center flex-shrink-0">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="changeDateRec(-1)" title="Sebelumnya">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <input type="date" id="filterDateRec" class="form-control form-control-sm mx-1" style="width:auto; min-width:140px;" onchange="loadRecordData()">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="changeDateRec(1)" title="Selanjutnya">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-info ml-1" onclick="setTodayRec()" title="Hari Ini">
                            <i class="fas fa-calendar-day"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm table-hover" id="recordDataTable" style="font-size:13px;">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width:40px;">No</th>
                                <th>Code Item</th>
                                <th>Code Rack</th>
                                <th>Rack Cell</th>
                                <th class="text-center">Sum</th>
                                <th class="text-center">Correctness</th>
                                <th>Time</th>
                                <th>User</th>
                                <th class="text-center">Foto</th>
                            </tr>
                        </thead>
                        <tbody id="recordDataBody">
                            <tr><td colspan="8" class="text-center text-muted py-4">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="recordDataInfo" class="text-muted small mt-1"></div>
            </div>
        </div>

    </div>
    <!-- /.container-fluid -->

    <!-- QR Code Library -->
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/qrcode.min.js') }}"></script>

<!-- QR Code Generation Script -->
<script>
    var width = 150;

    let itemScanner = new Html5QrcodeScanner(
        "reader_item", {
            fps: 10,
            qrbox: {
                width: width,
                height: width,
            },
        }
    );

    let rackScanner = new Html5QrcodeScanner(
        "reader_rack", {
            fps: 10,
            qrbox: {
                width: width,
                height: width,
            },
        }
    );

    function onScanSuccessItem(decodedText, decodedResult) {
        // Bagi dengan '|', ambil index ke-0
        let parts = decodedText.split('|');
        let itemCode = parts[0];

        document.getElementById("Code_Item").value = itemCode;
        itemScanner.clear();
        checkCorrectness();
    }

    document.getElementById("scanItem").addEventListener("click", function() {
        itemScanner.render(onScanSuccessItem);
    });

    function onScanSuccessRack(decodedText, decodedResult) {
        document.getElementById("Code_Rack").value = decodedText;
        rackScanner.clear();
        checkCorrectness();
    }

    document.getElementById("scanRack").addEventListener("click", function() {
        rackScanner.render(onScanSuccessRack);
    });

    function checkCorrectness() {
        let itemValue = $("#Code_Item").val().trim();
        let rackValue = $("#Code_Rack").val().trim();
        let statusCode = $("#status_code");

        // Hilangkan semua tanda baca dan spasi
        itemValue = itemValue.replace(/[^\w]/g, '');

        if (itemValue === "" || rackValue === "") {
            statusCode.html("").removeClass("bg-gradient-success bg-gradient-danger text-white");
            return;
        }

        // AJAX request ke server
        $.get('{{ route("admin.recording.check") }}', {
            Code_Rack: rackValue,
            Code_Item: itemValue
        }, function(response) {
            var rc = response.rack ? response.rack : (response.rack_no ? response.rack_no : (response.expected_rack ? response.expected_rack : rackValue));
            toggleRecordPhotosByRakCell(rc);
            if (response.status === "correct") {
                statusCode
                    .html(`
                            <div style="font-size: 3rem;">✅</div>
                            <div style="font-size: 1.8rem; font-weight: bold;">Correct!</div>
                            <div style="font-size: 2rem;">😊</div>
                        `)
                    .removeClass("bg-gradient-danger")
                    .addClass("text-white bg-gradient-success p-3 rounded")
                    .css({
                        height: '180px',
                        display: 'flex',
                        'flex-direction': 'column',
                        'align-items': 'center',
                        'justify-content': 'center',
                        'text-align': 'center'
                    });

                statusCode[0].scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                document.getElementById("Correctness").value = 1;
            } else {
                statusCode
                    .html(`
                            <div style="font-size: 3rem;">❌</div>
                            <div style="font-size: 1.8rem; font-weight: bold;">Incorrect!</div>
                            <div style="font-size: 2rem;">😢</div>
                        `)
                    .removeClass("bg-gradient-success")
                    .addClass("text-white bg-gradient-danger p-3 rounded")
                    .css({
                        height: '180px',
                        display: 'flex',
                        'flex-direction': 'column',
                        'align-items': 'center',
                        'justify-content': 'center',
                        'text-align': 'center'
                    });

                statusCode[0].scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                document.getElementById("Correctness").value = 2;
            }

        });
    }

    $("#Code_Item, #Code_Rack").on("blur", checkCorrectness);

    function resolveRequest() {
        let codeItem = $("#Code_Item").val();
        let codeRack = $("#Code_Rack").val();

        if (!codeItem || !codeRack) {
            alert("Isi dulu Item Code dan Rack Code.");
            return;
        }

        $.post("{{ route('admin.recording.checkMultiple') }}", {
            _token: "{{ csrf_token() }}",
            Code_Item: codeItem,
            Code_Rack: codeRack
        }, function(response) {
            if (response.count === 0) {
                // tidak ada request matching -> tampilkan modal error
                $("#errorModal").modal("show");
            } else if (response.count === 1) {
                proceedRecord(response.requests[0].id);
            } else {
                // lebih dari 1 -> tampilkan modal
                let areaOptions = $("#areaOptions");
                areaOptions.empty();
                let areaMap = {
                    'W': 'W - Transmisi & Sub Engine',
                    'M': 'M - Sub Assy & Main Line',
                    'E': 'E - Mower Collector',
                    'I': 'I - Inspeksi',
                    'P': 'P - Painting',
                    'GR': 'GR - Gear'
                };
                response.requests.forEach(r => {
                    let areaLabel = areaMap[(r.area || '').toUpperCase().trim()] || r.area;
                    areaOptions.append(`
                            <button type="button" class="list-group-item list-group-item-action"
                                onclick="selectArea('${r.id}')">
                                ${areaLabel}
                            </button>
                        `);
                });
                $("#areaModal").modal("show");
            }
        });
    }

    function proceedRecord(idRequest) {
        let form = $("#recordForm");
        form.append(`<input type="hidden" name="Id_Request" value="${idRequest}">`);
        if (idRequest && parseInt(idRequest, 10) > 0) {
            form.submit();
            return;
        }
        let codeRack = $("#Code_Rack").val();

        $.get("{{ route('record.stockSlots') }}", { Code_Rack: codeRack }, function(res) {
            let slots = res.slots || [];
            if (slots.length > 1) {
                $("#selectStockAreaCodeRack").text(codeRack);
                let container = $("#selectStockAreaButtons").empty();
                slots.forEach(function(slot) {
                    let btn = $(`<button type="button" class="btn btn-outline-primary btn-sm font-weight-bold">${slot.area_label} <small class="text-muted">(${slot.lokasi})</small></button>`);
                    btn.on("click", function() {
                        form.append(`<input type="hidden" name="rack_part_stock_id" value="${slot.id}">`);
                        $("#selectStockAreaModal").modal("hide");
                        form.submit();
                    });
                    container.append(btn);
                });
                $("#selectStockAreaModal").modal("show");
            } else {
                if (slots.length === 1) {
                    form.append(`<input type="hidden" name="rack_part_stock_id" value="${slots[0].id}">`);
                }
                form.submit();
            }
        }).fail(function() {
            form.submit();
        });
    }

    $("#saveBtn").on("click", function() {
        resolveRequest();
    });

    function selectArea(idRequest) {
        proceedRecord(idRequest);
        $("#areaModal").modal("hide");
    }

    // ── Request Label WMS ─────────────────────────────────────
    // Input No Rack selalu kosong saat modal dibuka (diisi manual oleh admin).
    $("#labelWmsModal").on("show.bs.modal", function() {
        $("#No_Rack_Label").val("");
    });

    $("#labelWmsModal").on("shown.bs.modal", function() {
        $("#No_Rack_Label").trigger("focus");
    });
</script>

<link href="{{ asset('vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
<script>
var recordDt = null;
function loadRecordData() {
    if (recordDt) {
        recordDt.ajax.reload();
        return;
    }
    recordDt = $('#recordDataTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 5,
        lengthMenu: [[5, 10, 25, 50], [5, 10, 25, 50]],
        ajax: {
            url: '{{ route("admin.recording.data") }}',
            data: function(d) {
                d.date = document.getElementById('filterDateRec').value;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'Code_Item_Rack', name: 'Code_Item_Rack' },
            { data: 'Code_Rack', name: 'Code_Rack' },
            { data: 'rack_cell', name: 'rack_cell', orderable: false, searchable: false },
            { data: 'Sum_Record', name: 'Sum_Record', className: 'text-center font-weight-bold' },
            { data: 'correctness_badge', name: 'Correctness_Record', className: 'text-center', orderable: false, searchable: false },
            { data: 'time_short', name: 'Time_Record', className: 'text-center' },
            { data: 'user_name', name: 'user_name', orderable: false, searchable: true },
            { data: 'foto_btn', name: 'foto_btn', className: 'text-center', orderable: false, searchable: false }
        ]
    });
}
function changeDateRec(offset) {
    var d = new Date(document.getElementById('filterDateRec').value + 'T00:00:00');
    d.setDate(d.getDate() + offset);
    document.getElementById('filterDateRec').value = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
    loadRecordData();
}
function setTodayRec() {
    var d = new Date();
    document.getElementById('filterDateRec').value = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
    loadRecordData();
}
document.addEventListener('DOMContentLoaded', function() { setTodayRec(); });

function toggleRecordPhotosByRakCell(rc) {
    var val = (rc || '').toString().trim().toUpperCase();
    if (val.startsWith('GR')) {
        $('#record_photos_wrapper').show();
    } else {
        $('#record_photos_wrapper').hide();
    }
}

(function() {
    var photoInput = document.getElementById('record_photos');
    var previewContainer = document.getElementById('record_photos_preview');
    if (!photoInput || !previewContainer) return;

    var selectedFiles = new DataTransfer();

    photoInput.addEventListener('change', function() {
        for (var i = 0; i < photoInput.files.length; i++) {
            selectedFiles.items.add(photoInput.files[i]);
        }
        photoInput.files = selectedFiles.files;
        renderPhotoPreviews();
    });

    function renderPhotoPreviews() {
        previewContainer.innerHTML = '';
        Array.from(selectedFiles.files).forEach(function(file, idx) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var wrapper = document.createElement('div');
                wrapper.style.position = 'relative';
                wrapper.style.width = '72px';
                wrapper.style.height = '72px';

                var img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                img.className = 'rounded border shadow-sm';

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.innerHTML = '&times;';
                btn.title = 'Hapus foto';
                btn.className = 'btn btn-danger btn-xs';
                btn.style.position = 'absolute';
                btn.style.top = '-6px';
                btn.style.right = '-6px';
                btn.style.borderRadius = '50%';
                btn.style.width = '20px';
                btn.style.height = '20px';
                btn.style.padding = '0';
                btn.style.lineHeight = '18px';
                btn.style.fontSize = '12px';

                btn.addEventListener('click', function() {
                    var newDt = new DataTransfer();
                    Array.from(selectedFiles.files).forEach(function(f, i) {
                        if (i !== idx) newDt.items.add(f);
                    });
                    selectedFiles = newDt;
                    photoInput.files = selectedFiles.files;
                    renderPhotoPreviews();
                });

                wrapper.appendChild(img);
                wrapper.appendChild(btn);
                previewContainer.appendChild(wrapper);
            };
            reader.readAsDataURL(file);
        });
    }
})();
</script>
@include('partials.record_photos_modal')
@endsection

@section('script')
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
@endsection

@section('style')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endsection