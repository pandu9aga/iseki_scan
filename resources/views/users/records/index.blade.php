@extends('layouts.user')
@section('content')
<!-- Begin Page Content -->
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <h1 class="h3 text-gray-800 mb-0" id="top">Record</h1>
        @if (!empty($isBulkAllowed) && $isBulkAllowed)
        <button type="button" class="btn btn-primary btn-sm shadow-sm" data-toggle="modal" data-target="#bulkRecordModal">
            <i class="fas fa-layer-group mr-1"></i> Bulk Record (NIK 111111)
        </button>
        @endif
    </div>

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
                        <form class="user text-center" action="{{ route('record.create') }}" id="recordForm"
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

                                <div class="col-12 text-center" id="cell_info_box" style="display: none;">
                                    <div class="alert alert-info py-1 px-3 mb-2 shadow-sm d-inline-block text-center" style="border-left: 4px solid #17a2b8; border-radius: 8px;">
                                        <span class="font-weight-bold" style="font-size: 1.05rem; color: #0c5460;">
                                            rak/cell : <span id="label_rak_cell_val" class="badge badge-primary px-3 py-1 font-weight-bold" style="font-size: 1.15rem; letter-spacing: 1px;">-</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="col-12 text-center">
                                    <div class="form-group mb-2">
                                        <label for="Sum_Record" style="font-size: small;" class="mb-1">Sum Record</label>
                                        <input type="number" name="Sum_Record" id="Sum_Record"
                                            class="form-control form-control-sm @error('Sum_Record') is-invalid @enderror"
                                            value="{{ old('Sum_Record') }}" min="1" step="1" required>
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
                                    {{-- <button type="submit" class="btn btn-info btn-user"
                                            style="padding-left: 50px; padding-right: 50px;">
                                            Save
                                        </button> --}}
                                    <button type="button" id="saveBtn" class="btn btn-info btn-user"
                                        style="padding-left: 50px; padding-right: 50px;">
                                        Save
                                    </button>
                                </div>
                                <div class="col-lg-3 col-md-3 text-center"></div>
                            </div>
                        </form>

                        <br>
                        {{-- Request Label WMS — buka modal input manual / konfirmasi --}}
                        <div class="row mt-2">
                            <div class="col-lg-3 col-md-3 text-center"></div>
                            <div class="col-lg-6 col-md-6 text-center">
                                <button type="button" id="requestLabelBtn" class="btn btn-success btn-user"
                                    data-toggle="modal" data-target="#modalRequestLabelWms"
                                    style="padding-left: 10px; padding-right: 10px;">
                                    <i class="fas fa-tag mr-1"></i> Req Label WMS
                                </button>
                            </div>
                            <div class="col-lg-3 col-md-3 text-center"></div>
                        </div>

                        <!-- Modal Request Label WMS -->
                        <div class="modal fade" id="modalRequestLabelWms" tabindex="-1" role="dialog" aria-labelledby="modalLabelWmsTitle" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <form action="{{ route('record.requestLabel') }}" method="POST" id="requestLabelForm">
                                        @csrf
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title font-weight-bold" id="modalLabelWmsTitle">
                                                <i class="fas fa-tag mr-2"></i>Request Label WMS ke WA
                                            </h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body text-left">
                                            <div class="alert alert-info py-2 mb-3" style="font-size:0.83rem;">
                                                <i class="fas fa-info-circle mr-1"></i>
                                                Silakan input <strong>Nomor Rak</strong> secara manual. Info lokasi rak akan otomatis dicari dari database Iseki Label.
                                            </div>

                                            <div class="form-group mb-3">
                                                <label class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">
                                                    Nomor Rak / Rack Code <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="Code_Rack" id="Manual_Code_Rack"
                                                    class="form-control font-weight-bold text-uppercase"
                                                    placeholder="Ketik nomor rak (contoh: A-01-02)" required autocomplete="off">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-success font-weight-bold">
                                                <i class="fab fa-whatsapp mr-1"></i> Kirim ke WhatsApp
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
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
                                        <h5 class="modal-title">Tidak ada request</h5>
                                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="mb-3">
                                            Tidak ada request dengan kode part
                                            <strong id="errorModalCodeItem">-</strong>
                                            (Rack: <strong id="errorModalCodeRack">-</strong>).
                                        </p>
                                        <div class="border rounded bg-light p-3 text-left" style="font-size: 14px;">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-muted">No Rack</span>
                                                <strong id="noRequestRackNo" class="text-dark">-</strong>
                                            </div>
                                            <div class="d-flex justify-content-between">
                                                <span class="text-muted">Record terakhir</span>
                                                <strong id="noRequestLastRecord" class="text-dark text-right">-</strong>
                                            </div>
                                        </div>
                                        <div id="noRequestSource" class="small text-muted mt-2 text-left"></div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if (!empty($isBulkAllowed) && $isBulkAllowed)
                        <!-- Modal Bulk Record Input -->
                        <div class="modal fade" id="bulkRecordModal" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title"><i class="fas fa-layer-group mr-1"></i> Bulk Record (NIK 111111)</h5>
                                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="alert alert-info py-2" style="font-size: 13px;">
                                            <i class="fas fa-info-circle mr-1"></i>
                                            Masukkan <strong>Code Rack</strong> per baris. Item yang tidak memiliki request waiting akan <strong>dilewati</strong> dan didaftarkan pada laporan hasil. Jumlah record otomatis disamakan dengan sum request.
                                        </div>
                                        <div class="form-group mb-2">
                                            <label for="bulkAreaSelect" class="font-weight-bold text-dark" style="font-size: 14px;">Pilih Area Supply <span class="text-danger">*</span>:</label>
                                            <select id="bulkAreaSelect" class="form-control form-control-sm" required>
                                                <option value="">-- Pilih Area --</option>
                                                <option value="W">W - Transmisi &amp; Sub Engine</option>
                                                <option value="M">M - Sub Assy &amp; Main Line</option>
                                                <option value="E">E - Mower Collector</option>
                                                <option value="I">I - Inspeksi</option>
                                                <option value="P">P - Painting</option>
                                                <option value="GR">GR - Gear</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-2">
                                            <label for="bulk_text" class="font-weight-bold text-dark" style="font-size: 14px;">Daftar Code Rack (1 Baris = 1 Code Rack):</label>
                                            <textarea id="bulk_text" class="form-control" rows="8" placeholder="Contoh:&#10;A-01-01&#10;A-01-02&#10;B-02-05"></textarea>
                                        </div>
                                        <div id="bulkErrorAlert" class="alert alert-danger py-2" style="display: none; font-size: 13px;"></div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                        <button type="button" id="btnSubmitBulk" class="btn btn-primary" onclick="submitBulkRecord()">
                                            <i class="fas fa-check mr-1"></i> Proses Bulk Record
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Hasil Bulk Record -->
                        <div class="modal fade" id="bulkResultModal" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header bg-dark text-white">
                                        <h5 class="modal-title"><i class="fas fa-poll mr-1"></i> Hasil Bulk Record</h5>
                                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body" style="font-size: 13px;">
                                        <div class="row text-center mb-3">
                                            <div class="col-md-6 mb-2">
                                                <div class="p-2 border rounded bg-light">
                                                    <span class="text-success font-weight-bold" style="font-size: 1.2rem;" id="resSuccessCount">0</span>
                                                    <div class="text-muted small">Berhasil Di-Record</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <div class="p-2 border rounded bg-light">
                                                    <span class="text-danger font-weight-bold" style="font-size: 1.2rem;" id="resSkippedCount">0</span>
                                                    <div class="text-muted small">Dilewati (Tidak Ada Request)</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="skippedSection" style="display: none;">
                                            <h6 class="font-weight-bold text-danger mb-2">
                                                <i class="fas fa-exclamation-triangle mr-1"></i> Item Dilewati Karena Tidak Ada Request:
                                            </h6>
                                            <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                                                <table class="table table-bordered table-sm table-striped">
                                                    <thead class="thead-light">
                                                        <tr>
                                                            <th style="width: 50px;" class="text-center">Baris</th>
                                                            <th>Code Rack</th>
                                                            <th>Keterangan</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="skippedTableBody"></tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <div id="successSection" class="mt-3" style="display: none;">
                                            <h6 class="font-weight-bold text-success mb-2">
                                                <i class="fas fa-check-circle mr-1"></i> Rincian Record yang Berhasil Dibuat:
                                            </h6>
                                            <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                                                <table class="table table-bordered table-sm table-striped">
                                                    <thead class="thead-light">
                                                        <tr>
                                                            <th style="width: 50px;" class="text-center">Baris</th>
                                                            <th>Code Rack</th>
                                                            <th>Code Item</th>
                                                            <th class="text-center">Sum Record</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="successTableBody"></tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-primary" data-dismiss="modal">Selesai</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data View Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-database mr-1"></i>Data Record
            </h6>
            <div class="d-flex align-items-center">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="changeDateRec(-1)" title="Sebelumnya">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <input type="date" id="filterDateRec" class="form-control form-control-sm mx-1" style="width:auto;min-width:130px;max-width:160px;" onchange="loadRecordData()">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="changeDateRec(1)" title="Selanjutnya">
                    <i class="fas fa-chevron-right"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-info ml-1" onclick="setTodayRec()" title="Hari Ini">
                    <i class="fas fa-calendar-day"></i>
                </button>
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
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Memuat data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="recordDataInfo" class="text-muted small mt-1"></div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->

@include('partials.record_photos_modal')

<!-- QR Code Library -->
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/qrcode.min.js') }}"></script>
{{--
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js"></script>
    <script src="https://cdn.rawgit.com/davidshimjs/qrcodejs/gh-pages/qrcode.min.js"></script> --}}

<!-- QR Code Generation Script -->
<script>
    // var element = document.getElementById('parent_qrcode');
    // var width = element.offsetWidth;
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

    // var qrcode_item = new QRCode("qrcode_item", {
    //     width: width,
    //     height: width
    // });

    // var qrcode_rack = new QRCode("qrcode_rack", {
    //     width: width,
    //     height: width
    // });

    function onScanSuccessItem(decodedText, decodedResult) {
        // Bagi dengan '|', ambil index ke-0
        let parts = decodedText.split('|');
        let itemCode = parts[0];

        document.getElementById("Code_Item").value = itemCode;
        itemScanner.clear();
        // Cari info Cell & Rak dari Iseki Label
        lookupItemLabel(itemCode);
        checkCorrectness();
    }

    document.getElementById("scanItem").addEventListener("click", function() {
        // let imgElement = document.querySelector("#qrcode_item img");
        // if (imgElement) {
        //     imgElement.src = "";
        // }
        itemScanner.render(onScanSuccessItem);
    });

    // function makeCodeItem () {    
    //     var itemText = document.getElementById("Code_Item");
    //     qrcode_item.makeCode(itemText.value);
    // }

    // $("#Code_Item").
    // on("blur", function () {
    //     makeCodeItem();
    // });

    function onScanSuccessRack(decodedText, decodedResult) {
        document.getElementById("Code_Rack").value = decodedText;
        rackScanner.clear();
        // makeCodeRack ();
        checkCorrectness();
    }

    document.getElementById("scanRack").addEventListener("click", function() {
        // let imgElement = document.querySelector("#qrcode_rack img");
        // if (imgElement) {
        //     imgElement.src = "";
        // }
        rackScanner.render(onScanSuccessRack);
    });

    // function makeCodeRack () {    
    //     var rackText = document.getElementById("Code_Rack");
    //     qrcode_rack.makeCode(rackText.value);
    // }

    // $("#Code_Rack").
    // on("blur", function () {
    //     makeCodeRack();
    // });

    function formatRakCell(res) {
        if (!res) return '-/-';
        let rRaw = res.rack ? res.rack : (res.rack_no ? res.rack_no : (res.expected_rack ? res.expected_rack : ''));
        let cRaw = res.cell ? res.cell : '';
        if (!rRaw && !cRaw) return '-/-';

        let rArr = Array.isArray(rRaw) ? rRaw : String(rRaw).split(',').map(s => s.trim());
        let cArr = Array.isArray(cRaw) ? cRaw : String(cRaw).split(',').map(s => s.trim());
        let max = Math.max(rArr.length, cArr.length);
        let pairs = [];
        for (let i = 0; i < max; i++) {
            let r = (rArr[i] || '').trim();
            let c = (cArr[i] || '').trim();
            if (r && c) pairs.push(r + ' ' + c);
            else if (r) pairs.push(r);
            else if (c) pairs.push(c);
        }
        return pairs.length ? pairs.join(', ') : '-/-';
    }

    function lookupItemLabel(itemCode) {
        if (!itemCode) return;
        let cleanItem = itemCode.replace(/[^\w]/g, '');
        $.get("{{ route('record.itemInfo') }}", { Code_Item: cleanItem }, function(res) {
            if (res.found) {
                let rc = formatRakCell(res);
                $("#label_rak_cell_val").text(rc);
                $("#cell_info_box").show();
                toggleRecordPhotosByRakCell(rc);
            }
        });
    }

    function toggleRecordPhotosByRakCell(rc) {
        var wrapper = document.getElementById('record_photos_wrapper');
        if (!wrapper) return;
        var val = (rc || '').toString().trim().toUpperCase();
        if (val.startsWith('GR')) {
            wrapper.style.display = 'block';
        } else {
            wrapper.style.display = 'none';
        }
    }

    function checkCorrectness() {
        let itemValue = $("#Code_Item").val().trim();
        let rackValue = $("#Code_Rack").val().trim();
        let statusCode = $("#status_code");

        // Hilangkan semua tanda baca dan spasi
        itemValue = itemValue.replace(/[^\w]/g, '');

        if (itemValue === "" || rackValue === "") {
            statusCode.html("").removeClass("bg-gradient-success bg-gradient-danger text-white").css('height', 'auto');
            return;
        }

        // AJAX request ke server
        $.get("{{ route('record.check') }}", {
            Code_Rack: rackValue,
            Code_Item: itemValue
        }, function(response) {
            // Update box rak/cell
            let rc = formatRakCell(response);
            $("#label_rak_cell_val").text(rc);
            $("#cell_info_box").show();
            toggleRecordPhotosByRakCell(rc);

            if (response.has_waiting_request === false) {
                statusCode.html("").removeClass("bg-gradient-success bg-gradient-danger text-white p-3 rounded").css({
                    minHeight: 'auto',
                    height: 'auto',
                    display: ''
                });
                document.getElementById("Correctness").value = 1;
                return;
            }

            if (response.status === "correct") {
                let cellHtml = `
                    <div class="mt-2 px-3 py-1 bg-white text-dark rounded shadow-sm font-weight-bold" style="font-size: 1.25rem; border: 2px solid #28a745;">
                        rak/cell : <span class="text-success font-weight-bolder" style="font-size: 1.4rem;">${rc}</span>
                    </div>
                `;

                statusCode
                    .html(`
                            <div style="font-size: 2.8rem;">✅</div>
                            <div style="font-size: 1.8rem; font-weight: bold;">Correct!</div>
                            ${cellHtml}
                            <div style="font-size: 1.6rem;" class="mt-1">😊</div>
                        `)
                    .removeClass("bg-gradient-danger")
                    .addClass("text-white bg-gradient-success p-3 rounded")
                    .css({
                        minHeight: '180px',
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
                let hintHtml = `
                    <div class="mt-2 px-3 py-1 bg-white text-danger rounded shadow-sm font-weight-bold" style="font-size: 1.15rem; border: 2px solid #dc3545;">
                        rak/cell : <span class="font-weight-bolder">${rc}</span>
                    </div>
                `;

                statusCode
                    .html(`
                            <div style="font-size: 2.8rem;">❌</div>
                            <div style="font-size: 1.8rem; font-weight: bold;">Incorrect!</div>
                            ${hintHtml}
                            <div style="font-size: 1.6rem;" class="mt-1">😢</div>
                        `)
                    .removeClass("bg-gradient-success")
                    .addClass("text-white bg-gradient-danger p-3 rounded")
                    .css({
                        minHeight: '180px',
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

    $("#Code_Item").on("change blur", function() {
        lookupItemLabel($(this).val().trim());
        checkCorrectness();
    });
    $("#Code_Rack").on("change blur", checkCorrectness);

    function showNoRequestModal(info, codeItem, codeRack) {
        document.getElementById('errorModalCodeItem').textContent = codeItem || '-';
        document.getElementById('errorModalCodeRack').textContent = codeRack || '-';

        var rackNoEl = document.getElementById('noRequestRackNo');
        var lastRecordEl = document.getElementById('noRequestLastRecord');
        var sourceEl = document.getElementById('noRequestSource');

        var rackNo = info && info.rack_found && info.rack_no ? info.rack_no : null;
        rackNoEl.textContent = rackNo ? rackNo : 'no rak not found';
        rackNoEl.className = rackNo ? 'font-weight-bold text-dark' : 'font-weight-bold text-danger';

        if (info && info.last_record && info.last_record.day) {
            var day = String(info.last_record.day);
            var parts = day.split('-');
            var formattedDay = parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : day;
            var time = info.last_record.time ? String(info.last_record.time).substring(0, 5) : '';
            lastRecordEl.textContent = formattedDay + (time ? ' ' + time : '') + ' oleh ' + (info.last_record.user || '-');
        } else {
            lastRecordEl.textContent = '-';
        }

        if (info && info.source === 'item') {
            sourceEl.textContent = 'No Rack berdasarkan kode part.';
        } else if (info && info.source === 'rack') {
            sourceEl.textContent = 'No Rack berdasarkan kode rack yang discan.';
        } else {
            sourceEl.textContent = '';
        }

        $('#errorModal').modal('show');
    }

    function resolveRequest() {
        let codeItem = $("#Code_Item").val();
        let codeRack = $("#Code_Rack").val();

        if (!codeItem || !codeRack) {
            alert("Isi dulu Item Code dan Rack Code.");
            return;
        }

        let sumRecord = $("#Sum_Record").val();
        if (!sumRecord) {
            alert("Sum Record harus diisi.");
            return;
        }

        $.post("{{ route('record.checkMultiple') }}", {
            _token: "{{ csrf_token() }}",
            Code_Item: codeItem,
            Code_Rack: codeRack
        }, function(response) {
            if (response.count === 0) {
                // Tidak ada request waiting -> tetap bisa record (cek area rack_part_stocks jika double)
                proceedRecord(0);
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
        form.find('input[name="Id_Request"]').remove();
        form.find('input[name="rack_part_stock_id"]').remove();

        if (idRequest && parseInt(idRequest, 10) > 0) {
            form.append(`<input type="hidden" name="Id_Request" value="${idRequest}">`);
            form.submit();
            return;
        }
        document.getElementById("Correctness").value = 1;
        let codeRack = $("#Code_Rack").val();

        $.get("{{ route('record.stockSlots') }}", { Code_Rack: codeRack }, function(res) {
            let slots = res.slots || [];
            if (slots.length > 1) {
                $("#selectStockAreaCodeRack").text(codeRack);
                let container = $("#selectStockAreaButtons").empty();
                slots.forEach(function(slot) {
                    let btn = $(`<button type="button" class="btn btn-outline-primary btn-sm font-weight-bold">${slot.area_label} <small class="text-muted">(${slot.lokasi})</small></button>`);
                    btn.on("click", function() {
                        form.find('input[name="rack_part_stock_id"]').remove();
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
        var photoWrapper = document.getElementById('record_photos_wrapper');
        var photoInput = document.getElementById('record_photos');
        if (photoWrapper && photoWrapper.style.display !== 'none' && photoInput && photoInput.files.length === 0) {
            alert('Foto wajib diupload minimal 1 foto untuk rak berawalan GR!');
            return;
        }
        resolveRequest();
    });

    function selectArea(idRequest) {
        proceedRecord(idRequest);
        $("#areaModal").modal("hide");
    }

    // ── Modal Request Label WMS ──────────────────────────────
    // Hanya No Rack yang diinput manual.
    $('#modalRequestLabelWms').on('show.bs.modal', function () {
        let currentRack = $("#Code_Rack").val() ? $("#Code_Rack").val().trim() : '';

        // Jika form utama sudah terisi, masukkan ke input modal; jika kosong, biarkan kosong
        $("#Manual_Code_Rack").val(currentRack);
    });

    $('#modalRequestLabelWms').on('shown.bs.modal', function () {
        $("#Manual_Code_Rack").focus();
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
                url: '{{ route("record.data") }}',
                data: function(d) {
                    d.date = document.getElementById('filterDateRec').value;
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'Code_Item_Rack', name: 'Code_Item_Rack' },
                { data: 'Code_Rack', name: 'Code_Rack' },
                { data: 'rack_cell', name: 'rack_cell', orderable: false, searchable: false },
                { data: 'sum_display', name: 'Sum_Record', className: 'text-center font-weight-bold', orderable: false, searchable: true },
                { data: 'correctness_badge', name: 'Correctness_Record', className: 'text-center', orderable: false, searchable: false },
                { data: 'time_short', name: 'Time_Record', className: 'text-center' },
                { data: 'user_name', name: 'user_name', orderable: false, searchable: true },
                { data: 'foto_btn', name: 'foto_btn', className: 'text-center text-nowrap', orderable: false, searchable: false }
            ]
        });
    }

    function changeDateRec(offset) {
        var d = new Date(document.getElementById('filterDateRec').value + 'T00:00:00');
        d.setDate(d.getDate() + offset);
        document.getElementById('filterDateRec').value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        loadRecordData();
    }

    function setTodayRec() {
        var d = new Date();
        document.getElementById('filterDateRec').value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        loadRecordData();
    }
    document.addEventListener('DOMContentLoaded', function() {
        setTodayRec();
    });

    // Preview & hapus foto sebelum save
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

{{-- Modal Edit Sum Record --}}
<div class="modal fade" id="editSumModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-1"></i>Edit Sum Record</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="mb-2 small text-muted" id="editSumInfo"></div>
                <div class="form-group mb-2">
                    <label class="small font-weight-bold">Sum Record Baru</label>
                    <input type="number" id="editSumInput" class="form-control" min="1" step="1">
                </div>
                <div id="editSumAlert" class="alert alert-warning small py-1 px-2 mt-2" style="display:none;"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-warning btn-sm" id="editSumSaveBtn">
                    <i class="fas fa-save mr-1"></i>Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    var _editRecordId = null;

    function openEditSum(recordId, currentSum, codeRack, codeItem, idRequest) {
        _editRecordId = recordId;
        var info = 'Rack: <strong>' + codeRack + '</strong> &nbsp;|&nbsp; Item: <strong>' + codeItem + '</strong>';
        if (idRequest) {
            info += '<br><span class="text-info">Terkait request #' + idRequest + ' — perubahan akan mempengaruhi Part Sum Not Match</span>';
        } else {
            info += '<br><span class="text-muted">Tidak terkait request, hanya update angka.</span>';
        }
        document.getElementById('editSumInfo').innerHTML = info;
        document.getElementById('editSumInput').value = currentSum;
        document.getElementById('editSumAlert').style.display = 'none';
        $('#editSumModal').modal('show');
        setTimeout(function() { document.getElementById('editSumInput').focus(); }, 400);
    }

    document.getElementById('editSumSaveBtn').addEventListener('click', function() {
        var newSum = parseInt(document.getElementById('editSumInput').value);
        if (!newSum || newSum < 1) {
            document.getElementById('editSumAlert').textContent = 'Sum harus minimal 1.';
            document.getElementById('editSumAlert').style.display = 'block';
            return;
        }
        var btn = document.getElementById('editSumSaveBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...';

        $.ajax({
            url: '/iseki_scan/public/record/' + _editRecordId + '/update-sum',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                Sum_Record: newSum
            },
            success: function(res) {
                $('#editSumModal').modal('hide');
                loadRecordData();
                // Tampilkan toast sukses
                var toast = $('<div class="alert alert-success alert-dismissible fade show" role="alert" style="position:fixed;top:70px;right:20px;z-index:9999;min-width:280px;">'
                    + '<i class="fas fa-check-circle mr-1"></i>' + res.message
                    + '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>');
                $('body').append(toast);
                setTimeout(function() { toast.alert('close'); }, 3500);
            },
            error: function(xhr) {
                var msg = 'Gagal menyimpan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                document.getElementById('editSumAlert').textContent = msg;
                document.getElementById('editSumAlert').style.display = 'block';
            },
            complete: function() {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-save mr-1"></i>Simpan';
            }
        });
    });

    @if (!empty($isBulkAllowed) && $isBulkAllowed)
    function submitBulkRecord() {
        var text = document.getElementById('bulk_text').value.trim();
        var alertBox = document.getElementById('bulkErrorAlert');
        var btn = document.getElementById('btnSubmitBulk');

        alertBox.style.display = 'none';
        alertBox.textContent = '';

        if (!text) {
            alertBox.textContent = 'Harap masukkan daftar Code Rack.';
            alertBox.style.display = 'block';
            return;
        }

        var areaVal = document.getElementById('bulkAreaSelect').value;
        if (!areaVal) {
            alertBox.textContent = 'Silakan pilih Area Supply terlebih dahulu!';
            alertBox.style.display = 'block';
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';

        $.ajax({
            url: '{{ route("record.bulkCreate") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                area: areaVal,
                bulk_text: text
            },
            success: function(res) {
                if (res.success) {
                    $('#bulkRecordModal').modal('hide');
                    document.getElementById('bulk_text').value = '';

                    // Isi data modal hasil
                    document.getElementById('resSuccessCount').textContent = res.success_count;
                    document.getElementById('resSkippedCount').textContent = res.skipped_count;

                    // Bagian skipped
                    var skippedSection = document.getElementById('skippedSection');
                    var skippedTbody = document.getElementById('skippedTableBody');
                    skippedTbody.innerHTML = '';
                    if (res.skipped_count > 0) {
                        res.skipped_items.forEach(function(item) {
                            skippedTbody.innerHTML += `
                                <tr>
                                    <td class="text-center">${item.line}</td>
                                    <td><span class="badge badge-warning">${item.code_rack}</span></td>
                                    <td class="text-danger font-italic">${item.reason}</td>
                                </tr>
                            `;
                        });
                        skippedSection.style.display = 'block';
                    } else {
                        skippedSection.style.display = 'none';
                    }

                    // Bagian success
                    var successSection = document.getElementById('successSection');
                    var successTbody = document.getElementById('successTableBody');
                    successTbody.innerHTML = '';
                    if (res.success_count > 0) {
                        res.success_items.forEach(function(item) {
                            successTbody.innerHTML += `
                                <tr>
                                    <td class="text-center">${item.line}</td>
                                    <td><span class="badge badge-primary">${item.code_rack}</span></td>
                                    <td>${item.code_item}</td>
                                    <td class="text-center font-weight-bold text-success">${item.sum_record}</td>
                                </tr>
                            `;
                        });
                        successSection.style.display = 'block';
                    } else {
                        successSection.style.display = 'none';
                    }

                    // Buka modal hasil & refresh data tabel
                    $('#bulkResultModal').modal('show');
                    loadRecordData();
                } else {
                    alertBox.textContent = res.message || 'Terjadi kesalahan saat memproses.';
                    alertBox.style.display = 'block';
                }
            },
            error: function(xhr) {
                var msg = 'Gagal memproses bulk record.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                alertBox.textContent = msg;
                alertBox.style.display = 'block';
            },
            complete: function() {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check mr-1"></i> Proses Bulk Record';
            }
        });
    }
    @endif
</script>
@endsection

@section('script')
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
@endsection

@section('bujukan')
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Bujukan Tok</title>

    <!-- Dynamic Favicon -->
    <script src="/iseki_pro_app/js/dynamic-favicon.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setDynamicFavicon("qr_code", "Part");
        });
    </script>

    <!-- Dynamic Favicon Assets -->
    <link rel="stylesheet" href="/iseki_pro_app/css/icon.css">
    <script src="/iseki_pro_app/js/dynamic-favicon.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setDynamicFavicon("qr_code", "Part");
        });
    </script>
</head>

<body>
    <div class="row">
        Data tables inquiry data
    </div>
    <div class="when-you-go would-you-even-turn-to-say i-dont-love-you like-i-did yesterday">
        <div id="sometimes_i_cry_so_hard_from_pleading">
            <a href="what_the_worst_that _i_can_say">Things are better if I stay</a>
            <button type="button">
                So long and Good Night
            </button>
            <button type="button">
                So long and Good Night
            </button>
        </div>
    </div>
</body>

</html>
@endsection

@section('script')
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
@endsection

@section('testing')
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Testing</title>
</head>

<body>
    <div class="row">
        Testing
    </div>
</body>

</html>
@endsection

@section('script')
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
@endsection
