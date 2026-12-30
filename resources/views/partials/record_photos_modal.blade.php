<!-- Modal Pilih Area Rack Stock (jika part ada di > 1 area) -->
<div class="modal fade" id="selectStockAreaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document" style="display: flex; align-items: center; min-height: calc(100vh - 1rem); margin: 0.5rem auto;">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-map-marker-alt mr-1"></i> Pilih Area Rack</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <p class="small mb-2">Part <strong id="selectStockAreaCodeRack"></strong> berikut adalah di area:</p>
                <div id="selectStockAreaButtons" class="d-flex flex-column" style="gap: 8px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Show Record Photos -->
<div class="modal fade" id="recordPhotosModal" tabindex="-1" role="dialog" aria-labelledby="recordPhotosModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="width: 100vw; max-width: 100vw; height: 100vh; margin: 0;">
        <div class="modal-content" style="height: 100vh; border-radius: 0;">
            <div class="modal-header bg-primary text-white py-2 px-3 d-flex align-items-center justify-content-between" style="gap: 8px;">
                <div class="d-flex align-items-center flex-wrap" style="min-width: 0; flex: 1 1 auto; gap: 6px;">
                    <span id="modalPhotoRecordInfo" class="badge badge-light text-dark text-left" style="font-size: 13px; white-space: normal; word-break: break-word;"></span>
                </div>
                <div class="d-flex align-items-center" style="flex: 0 0 auto; gap: 6px;">
                    <button type="button" class="btn btn-light btn-sm" id="btnPrevPhotoRecord" title="Part Berfoto Sebelumnya">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" class="btn btn-light btn-sm" id="btnNextPhotoRecord" title="Part Berfoto Berikutnya">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="margin: 0; padding: 0.25rem 0.5rem; float: none; line-height: 1; opacity: 1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body p-3" style="flex: 1 1 auto; overflow-y: auto;">
                <div id="recordPhotosLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted mb-0">Memuat foto...</p>
                </div>
                <div id="recordPhotosEmpty" class="text-center py-4 d-none">
                    <i class="fas fa-image fa-3x text-muted mb-2"></i>
                    <p class="text-muted mb-0">Belum ada foto untuk record ini.</p>
                </div>
                <div id="recordPhotosGrid"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Record Photos -->
<div class="modal fade" id="uploadRecordPhotosModal" tabindex="-1" role="dialog" aria-labelledby="uploadRecordPhotosModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="uploadRecordPhotosModalLabel">
                    <i class="fas fa-camera mr-1"></i> Upload Foto Record #<span id="uploadPhotoRecordId"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="uploadRecordPhotosForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="uploadPhotoRecordIdInput" value="">
                    <div class="form-group">
                        <label for="recordPhotosInput">Pilih Foto (bisa pilih banyak sekaligus, otomatis dikonversi ke .webp)</label>
                        <input type="file" class="form-control-file" id="recordPhotosInput" name="photos[]" multiple accept="image/*" capture="environment" required>
                        <div id="modal_photos_preview" class="d-flex flex-wrap justify-content-center mt-2" style="gap: 8px;"></div>
                    </div>
                    <div id="uploadPhotosStatus" class="small mt-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info btn-sm" id="btnSubmitUploadPhotos">
                        <i class="fas fa-upload mr-1"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var currentPhotoCanDelete = false;
var currentPrevRecordId = null;
var currentNextRecordId = null;

function collectDomPhotoRecordIds() {
    var ids = [];
    document.querySelectorAll('[onclick*="openRecordPhotosModal("]').forEach(function(el) {
        var m = (el.getAttribute('onclick') || '').match(/openRecordPhotosModal\(\s*(\d+)/);
        if (m) {
            var id = parseInt(m[1], 10);
            if (ids.indexOf(id) === -1) ids.push(id);
        }
    });
    return ids;
}

function openRecordPhotosModal(idRecord, canDelete = false) {
    currentPhotoCanDelete = canDelete;
    $('#modalPhotoRecordId').text(idRecord);
    $('#modalPhotoRecordInfo').text('Memuat...');
    $('#recordPhotosGrid').empty();
    $('#recordPhotosEmpty').addClass('d-none');
    $('#recordPhotosLoading').removeClass('d-none');
    $('#recordPhotosModal').modal('show');

    var domIds = collectDomPhotoRecordIds();
    var idxInDom = domIds.indexOf(parseInt(idRecord, 10));

    $.get("{{ url('/record') }}/" + idRecord + "/photos", function(res) {
        $('#recordPhotosLoading').addClass('d-none');
        if (res.record) {
            $('#modalPhotoRecordInfo').text(
                (res.record.code_rack || '-') + ' | Sum: ' + (res.record.sum_record ?? '-') + ' | ' + (res.record.time_record || '-')
            );
        } else {
            $('#modalPhotoRecordInfo').text('');
        }

        if (idxInDom !== -1) {
            currentPrevRecordId = idxInDom > 0 ? domIds[idxInDom - 1] : null;
            currentNextRecordId = idxInDom < domIds.length - 1 ? domIds[idxInDom + 1] : null;
        } else {
            currentPrevRecordId = res.prev_id || null;
            currentNextRecordId = res.next_id || null;
        }
        $('#btnPrevPhotoRecord').prop('disabled', !currentPrevRecordId);
        $('#btnNextPhotoRecord').prop('disabled', !currentNextRecordId);

        if (!res.photos || res.photos.length === 0) {
            $('#recordPhotosEmpty').removeClass('d-none');
            return;
        }
        res.photos.forEach(function(photo) {
            var deleteBtn = canDelete
                ? `<button type="button" class="btn btn-danger btn-xs mt-2" onclick="deleteRecordPhoto(${photo.id}, ${idRecord})"><i class="fas fa-trash"></i> Hapus</button>`
                : '';
            var card = `
                <div class="mb-3 text-center border-bottom pb-3" id="photo-card-${photo.id}">
                    <a href="${photo.url}" target="_blank">
                        <img src="${photo.url}" class="img-fluid rounded shadow-sm" style="max-height: calc(100vh - 150px); width: auto; max-width: 100%; height: auto; margin: 0 auto; display: block;" alt="Foto Record">
                    </a>
                    <div class="mt-1">
                        <small class="text-muted">${photo.created_at ?? ''}</small>
                        <div>${deleteBtn}</div>
                    </div>
                </div>
            `;
            $('#recordPhotosGrid').append(card);
        });
    }).fail(function() {
        $('#recordPhotosLoading').addClass('d-none');
        $('#recordPhotosEmpty').removeClass('d-none').find('p').text('Gagal memuat foto.');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    $('#btnPrevPhotoRecord').on('click', function() {
        if (currentPrevRecordId) openRecordPhotosModal(currentPrevRecordId, currentPhotoCanDelete);
    });
    $('#btnNextPhotoRecord').on('click', function() {
        if (currentNextRecordId) openRecordPhotosModal(currentNextRecordId, currentPhotoCanDelete);
    });
});

var modalSelectedFiles = new DataTransfer();

function renderModalPhotoPreviews() {
    var previewContainer = document.getElementById('modal_photos_preview');
    var photoInput = document.getElementById('recordPhotosInput');
    if (!previewContainer || !photoInput) return;
    previewContainer.innerHTML = '';

    Array.from(modalSelectedFiles.files).forEach(function(file, idx) {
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
                Array.from(modalSelectedFiles.files).forEach(function(f, i) {
                    if (i !== idx) newDt.items.add(f);
                });
                modalSelectedFiles = newDt;
                photoInput.files = modalSelectedFiles.files;
                renderModalPhotoPreviews();
            });

            wrapper.appendChild(img);
            wrapper.appendChild(btn);
            previewContainer.appendChild(wrapper);
        };
        reader.readAsDataURL(file);
    });
}

function openUploadRecordPhotosModal(idRecord) {
    $('#uploadPhotoRecordId').text(idRecord);
    $('#uploadPhotoRecordIdInput').val(idRecord);
    modalSelectedFiles = new DataTransfer();
    var photoInput = document.getElementById('recordPhotosInput');
    if (photoInput) photoInput.value = '';
    var previewContainer = document.getElementById('modal_photos_preview');
    if (previewContainer) previewContainer.innerHTML = '';
    $('#uploadPhotosStatus').html('');
    $('#uploadRecordPhotosModal').modal('show');
}

function deleteRecordPhoto(idPhoto, idRecord) {
    if (!confirm('Hapus foto ini?')) return;
    $.ajax({
        url: "{{ url('/record/photos') }}/" + idPhoto,
        type: 'DELETE',
        data: { _token: '{{ csrf_token() }}' },
        success: function(res) {
            if (res.success) {
                location.reload();
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    var modalPhotoInput = document.getElementById('recordPhotosInput');
    if (modalPhotoInput) {
        modalPhotoInput.addEventListener('change', function() {
            for (var i = 0; i < modalPhotoInput.files.length; i++) {
                modalSelectedFiles.items.add(modalPhotoInput.files[i]);
            }
            modalPhotoInput.files = modalSelectedFiles.files;
            renderModalPhotoPreviews();
        });
    }

    $('#uploadRecordPhotosForm').on('submit', function(e) {
        e.preventDefault();
        var idRecord = $('#uploadPhotoRecordIdInput').val();
        var formData = new FormData(this);
        var btn = $('#btnSubmitUploadPhotos');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengupload...');
        $('#uploadPhotosStatus').html('');

        $.ajax({
            url: "{{ url('/record') }}/" + idRecord + "/photos",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-upload mr-1"></i> Upload');
                if (res.success) {
                    $('#uploadRecordPhotosModal').modal('hide');
                    alert(res.message);
                    if (typeof loadRecordData === 'function') {
                        loadRecordData();
                    } else if (typeof table !== 'undefined' && table.ajax) {
                        table.ajax.reload(null, false);
                    } else {
                        location.reload();
                    }
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-upload mr-1"></i> Upload');
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Gagal mengupload foto.';
                $('#uploadPhotosStatus').html('<span class="text-danger">' + msg + '</span>');
            }
        });
    });
});
</script>
