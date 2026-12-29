@extends('layouts.main')

@section('style')
<style>
    .queue-card {
        transition: all 0.3s ease;
    }
    .queue-card.removing {
        opacity: 0;
        transform: translateX(30px);
    }
    .badge-pending { background-color: #f6c23e; color: #333; }
    .badge-sending { background-color: #36b9cc; color: white; }
    .badge-sent    { background-color: #1cc88a; color: white; }
    .badge-failed  { background-color: #e74a3b; color: white; }
    #statusBar {
        position: sticky;
        top: 0;
        z-index: 100;
    }
    .msg-preview {
        font-family: monospace;
        font-size: 0.85rem;
        white-space: pre-wrap;
        background: #f8f9fc;
        border-radius: 8px;
        padding: 10px;
        border-left: 4px solid #4e73df;
    }
    .pulse {
        animation: pulse 1.5s ease-in-out infinite;
    }
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50%       { opacity: 0.5; }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fab fa-whatsapp text-success mr-2"></i> WA Queue Monitor
        </h1>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <span class="badge badge-pill badge-primary font-weight-normal py-2 px-3" id="pendingCount">
                <i class="fas fa-clock mr-1"></i><span id="countLabel">{{ $queues->count() }}</span> Pending
            </span>

            {{-- Status perolehan hari ini (Jumat: 16:50, hari lain: 16:20) --}}
            <div class="d-inline-flex align-items-center">
                @if($achievementQueuedToday)
                    <span class="badge badge-success py-2 px-2" id="badgeAchStatus" title="Pesan perolehan {{ $achievementCutoffLabel }} sudah masuk antrean hari ini">
                        <i class="fas fa-check-circle mr-1"></i> Rekap {{ $achievementCutoffLabel }}: Ready
                    </span>
                @else
                    <span class="badge badge-light border text-muted py-2 px-2" id="badgeAchStatus" title="Pesan perolehan akan otomatis diantrekan pada jam {{ $achievementCutoffLabel }}">
                        <i class="fas fa-hourglass-half mr-1"></i> Rekap {{ $achievementCutoffLabel }}: Menunggu Jam {{ $achievementCutoffLabel }}
                    </span>
                @endif
            </div>

            {{-- Status Bad News hari ini --}}
            <div class="d-inline-flex align-items-center">
                @if($summaryQueuedToday)
                    <span class="badge badge-info py-2 px-2" id="badgeSummaryStatus" title="Pesan Bad News {{ $achievementCutoffLabel }} sudah masuk antrean hari ini">
                        <i class="fas fa-check-circle mr-1"></i> Bad News: Ready
                    </span>
                @else
                    <span class="badge badge-light border text-muted py-2 px-2" id="badgeSummaryStatus" title="Pesan Bad News akan otomatis diantrekan pada jam {{ $achievementCutoffLabel }}">
                        <i class="fas fa-hourglass-half mr-1"></i> Bad News: Menunggu Jam {{ $achievementCutoffLabel }}
                    </span>
                @endif

                {{-- Status RIFA WA hari ini --}}
                @if($rifaQueuedToday)
                    <span class="badge badge-warning py-2 px-2" id="badgeRifaStatus" title="Pesan RIFA WA {{ $rifaCutoffLabel }} sudah masuk antrean hari ini">
                        <i class="fas fa-check-circle mr-1"></i> RIFA WA: Ready
                    </span>
                @else
                    <span class="badge badge-light border text-muted py-2 px-2" id="badgeRifaStatus" title="Pesan RIFA WA akan otomatis diantrekan pada jam {{ $rifaCutoffLabel }}">
                        <i class="fas fa-hourglass-half mr-1"></i> RIFA WA: Menunggu Jam {{ $rifaCutoffLabel }}
                    </span>
                @endif
            </div>

            <button id="btnTriggerAchModal" class="btn btn-outline-primary btn-sm shadow-sm" type="button" data-toggle="modal" data-target="#modalAchievementPreview">
                <i class="fas fa-trophy mr-1"></i> Preview Rekap DST
            </button>

            <button id="btnTriggerOpSummaryModal" class="btn btn-outline-info btn-sm shadow-sm" type="button" data-toggle="modal" data-target="#modalOperationalSummaryPreview">
                <i class="fas fa-chart-line mr-1"></i> Preview Bad News
            </button>

            <button id="btnTriggerRifaModal" class="btn btn-outline-warning btn-sm shadow-sm" type="button" data-toggle="modal" data-target="#modalRifaPreview">
                <i class="fas fa-calendar-check mr-1"></i> Preview RIFA WA
            </button>

            <button id="btnGenerateRangkuman" class="btn btn-outline-success btn-sm shadow-sm" type="button">
                <i class="fas fa-satellite-dish mr-1"></i> Generate Rangkuman WA
            </button>

            <button id="btnAutoSend" class="btn btn-success btn-sm shadow-sm">
                <i class="fas fa-paper-plane mr-1"></i> Mulai Auto-Send
            </button>
            <button id="btnStop" class="btn btn-danger btn-sm shadow-sm d-none">
                <i class="fas fa-stop mr-1"></i> Stop
            </button>
            <button id="btnRefresh" class="btn btn-secondary btn-sm shadow-sm">
                <i class="fas fa-sync-alt mr-1"></i> Refresh
            </button>
        </div>
    </div>

    {{-- Status bar --}}
    <div id="statusBar" class="alert alert-info py-2 mb-3 d-none" role="alert">
        <i class="fas fa-spinner fa-spin mr-2"></i>
        <span id="statusText">Mengirim pesan...</span>
    </div>

    {{-- Stats row --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="statPending">{{ $queues->count() }}</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-clock fa-2x text-warning"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Terkirim</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="statSent">0</div>
                        </div>
                        <div class="col-auto"><i class="fab fa-whatsapp fa-2x text-success"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Gagal</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="statFailed">0</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-exclamation-triangle fa-2x text-danger"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Auto-Refresh</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="statMode">Off</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-robot fa-2x text-info"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Queue list --}}
    <div class="card shadow mb-4">
        <div class="card-header d-flex align-items-center justify-content-between py-3">
            <h6 class="m-0 font-weight-bold text-primary">Antrian Pesan WA</h6>
            <small class="text-muted">Server: <code>{{ url('/') }}</code></small>
        </div>
        <div class="card-body">
            <div id="queueList">
                @forelse($queues as $q)
                <div class="card queue-card mb-3 border" id="card-{{ $q->id }}" data-id="{{ $q->id }}" data-message="{{ htmlspecialchars($q->message) }}" data-groupid="{{ $q->group_id }}">
                    <div class="card-body py-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1 mr-3">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-pending mr-2">PENDING</span>
                                    <small class="text-muted">#{{ $q->id }} &bull; {{ $q->created_at->format('d-M-Y H:i:s') }}</small>
                                </div>
                                <div class="msg-preview">{{ $q->message }}</div>
                            </div>
                            <div class="d-flex flex-column">
                                <button class="btn btn-sm btn-success mb-1 btn-send-one" data-id="{{ $q->id }}">
                                    <i class="fas fa-paper-plane"></i> Kirim
                                </button>
                                <button class="btn btn-sm btn-outline-danger btn-delete-one" data-id="{{ $q->id }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="text-center py-5" id="emptyState">
                    <i class="fab fa-whatsapp fa-4x text-success mb-3"></i>
                    <h5 class="text-muted">Tidak ada antrian pesan</h5>
                    <p class="text-muted">Semua pesan sudah terkirim!</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Modal Preview & Generate Perolehan Achievement --}}
    <div class="modal fade" id="modalAchievementPreview" tabindex="-1" role="dialog" aria-labelledby="modalAchLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-gray-800" id="modalAchLabel">
                        <i class="fas fa-trophy text-warning mr-1"></i> Preview / Generate Perolehan DST
                    </h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group row align-items-center mb-3">
                        <label for="achDateInput" class="col-sm-3 col-form-label font-weight-bold">Pilih Tanggal:</label>
                        <div class="col-sm-6">
                            <input type="date" class="form-control" id="achDateInput" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}">
                        </div>
                        <div class="col-sm-3">
                            <button class="btn btn-sm btn-info btn-block" type="button" id="btnLoadAchPreview">
                                <i class="fas fa-sync-alt mr-1"></i> Muat Preview
                            </button>
                        </div>
                    </div>

                    <div id="achAlertStatus" class="alert alert-warning py-2 mb-3 d-none"></div>

                    <label class="font-weight-bold small text-muted text-uppercase mb-1">Isi Pesan (Target Group: <code>120363026880582483@g.us</code>):</label>
                    <textarea class="form-control msg-preview" id="achMessagePreview" rows="12" readonly style="font-size: 0.85rem; line-height: 1.4;"></textarea>

                    <small class="text-muted mt-2 d-block">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        <strong>Otomatisasi:</strong> Jika halaman WA Queue ini tetap dibuka, sistem akan otomatis mengantrekan pesan ini 1x per hari pada jam <strong>16:58 WIB (Jumat)</strong> atau <strong>16:28 WIB (Hari biasa)</strong>.
                    </small>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" type="button" data-dismiss="modal">Tutup</button>
                    <button class="btn btn-primary btn-sm" type="button" id="btnEnqueueAch">
                        <i class="fas fa-plus-circle mr-1"></i> Masukkan ke Antrean WA
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Preview & Generate Rangkuman Operasional --}}
    <div class="modal fade" id="modalOperationalSummaryPreview" tabindex="-1" role="dialog" aria-labelledby="modalOpSummaryLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-gray-800" id="modalOpSummaryLabel">
                        <i class="fas fa-chart-line text-info mr-1"></i> Preview / Generate Bad News
                    </h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group row align-items-center mb-3">
                        <label for="opSummaryDateInput" class="col-sm-3 col-form-label font-weight-bold">Pilih Tanggal:</label>
                        <div class="col-sm-6">
                            <input type="date" class="form-control" id="opSummaryDateInput" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}">
                        </div>
                        <div class="col-sm-3">
                            <button class="btn btn-sm btn-info btn-block" type="button" id="btnLoadOpSummaryPreview">
                                <i class="fas fa-sync-alt mr-1"></i> Muat Preview
                            </button>
                        </div>
                    </div>

                    <div id="opSummaryAlertStatus" class="alert alert-warning py-2 mb-3 d-none"></div>

                    <label class="font-weight-bold small text-muted text-uppercase mb-1">Isi Pesan (Target Group: <code>120363160707493007@g.us</code>):</label>
                    <textarea class="form-control msg-preview" id="opSummaryMessagePreview" rows="14" readonly style="font-size: 0.85rem; line-height: 1.4;"></textarea>

                    <small class="text-muted mt-2 d-block">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        <strong>Otomatisasi:</strong> Sistem akan otomatis mengantrekan pesan ini 1x per hari pada jam <strong>16:58 WIB (Jumat)</strong> atau <strong>16:28 WIB (Hari biasa)</strong>.
                    </small>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" type="button" data-dismiss="modal">Tutup</button>
                    <button class="btn btn-info btn-sm" type="button" id="btnEnqueueOpSummary">
                        <i class="fas fa-plus-circle mr-1"></i> Masukkan ke Antrean WA
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Preview RIFA WA --}}
    <div class="modal fade" id="modalRifaPreview" tabindex="-1" role="dialog" aria-labelledby="modalRifaLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-gray-800" id="modalRifaLabel">
                        <i class="fas fa-calendar-check text-warning mr-1"></i> Preview / Generate RIFA WA
                    </h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="rifaAlertStatus" class="alert alert-warning py-2 mb-3 d-none"></div>
                    <label class="font-weight-bold small text-muted text-uppercase mb-1">Isi Pesan (Target Group: <code>120363160707493007@g.us</code>):</label>
                    <textarea class="form-control msg-preview" id="rifaMessagePreview" rows="14" style="font-size: 0.85rem; line-height: 1.4;"></textarea>
                    <small class="text-muted mt-2 d-block">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        <strong>Otomatisasi:</strong> Sistem akan otomatis mengantrekan pesan ini 1x per hari pada jam <strong>11:50 WIB (Jumat)</strong> atau <strong>12:00 WIB (Hari biasa)</strong>.
                    </small>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" type="button" data-dismiss="modal">Tutup</button>
                    <button class="btn btn-warning btn-sm" type="button" id="btnEnqueueRifa">
                        <i class="fas fa-plus-circle mr-1"></i> Masukkan ke Antrean WA
                    </button>
                </div>
            </div>
        </div>
    </div>


</div>
@endsection

@section('script')
<script>
    const PROXY_URL  = 'https://wablas-proxy.isekipandu.workers.dev'; // No trailing slash
    const WA_TOKEN   = 'NOFl7qr6DjYqG4jiy3MOmecZrzPfqkCeLQh76lpawgIRAi6ZSKfPXOB.c1eWrwl7'; // MUST be TOKEN.SECRET_KEY
    const FETCH_URL  = '{{ route('wa.queue.fetch') }}';
    const SENT_BASE  = '{{ url('/api/wa-queue') }}';
    const SENT_URL   = id => `${SENT_BASE}/${id}/sent`;
    const FAIL_BASE  = '{{ url('/api/wa-queue') }}';
    const FAIL_URL   = id => `${FAIL_BASE}/${id}/failed`;
    const CANCEL_BASE = '{{ url('/api/wa-queue') }}';
    const CANCEL_URL  = id => `${CANCEL_BASE}/${id}`;
    const CSRF_TOKEN = '{{ csrf_token() }}';

    let isRunning = false;
    let autoInterval = null;
    let sentCount = 0;
    let failedCount = 0;

    // ── Helpers ──────────────────────────────────────────────

    function setStatus(text, visible = true) {
        const bar = document.getElementById('statusBar');
        document.getElementById('statusText').textContent = text;
        bar.classList.toggle('d-none', !visible);
    }

    function updateStats(pendingCount) {
        document.getElementById('statPending').textContent = pendingCount;
        document.getElementById('statSent').textContent    = sentCount;
        document.getElementById('statFailed').textContent  = failedCount;
        document.getElementById('countLabel').textContent  = pendingCount;
    }

    function removeCard(id) {
        const card = document.getElementById('card-' + id);
        if (card) {
            card.classList.add('removing');
            setTimeout(() => card.remove(), 350);
        }
    }

    function showEmptyIfNeeded() {
        const list = document.getElementById('queueList');
        if (list.querySelectorAll('.queue-card:not(.removing)').length === 0) {
            list.innerHTML = `
                <div class="text-center py-5" id="emptyState">
                    <i class="fab fa-whatsapp fa-4x text-success mb-3"></i>
                    <h5 class="text-muted">Tidak ada antrian pesan</h5>
                    <p class="text-muted">Semua pesan sudah terkirim!</p>
                </div>`;
        }
    }

    // ── Send a single WA message via Wablas API ───────────────

    async function sendWa(id, message, groupId) {
        const card = document.getElementById('card-' + id);
        if (card) {
            card.querySelector('.badge').textContent = 'MENGIRIM';
            card.querySelector('.badge').className = 'badge badge-sending mr-2 pulse';
        }

        try {
            const resp = await fetch(PROXY_URL + '/api/v2/send-message', {
                method: 'POST',
                headers: {
                    'Authorization': WA_TOKEN,
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    data: [{
                        phone: groupId,
                        message: message,
                        isGroup: "true"
                    }]
                })
            });

            const result = await resp.json();

            if (resp.ok && (result.status === true || result.status === 'success')) {
                // Mark as sent on server
                await fetch(SENT_URL(id), {
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
                });
                sentCount++;
                removeCard(id);
                return true;
            } else {
                console.error('Wablas Proxy Error:', result);

                // Mark as failed on server
                await fetch(FAIL_URL(id), {
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
                });
                failedCount++;
                if (card) {
                    card.querySelector('.badge').textContent = 'GAGAL';
                    card.querySelector('.badge').className = 'badge badge-failed mr-2';
                }
                return false;
            }
        } catch (err) {
            console.error('Network Error:', err);
            failedCount++;
            if (card) {
                card.querySelector('.badge').textContent = 'ERR: PROXY';
                card.querySelector('.badge').className = 'badge badge-failed mr-2';
            }
            return false;
        }
    }

    // ── Fetch latest queue from server and render ─────────────

    async function refreshQueue() {
        try {
            const resp = await fetch(FETCH_URL, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json();

            const list = document.getElementById('queueList');
            list.innerHTML = '';

            if (data.length === 0) {
                list.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fab fa-whatsapp fa-4x text-success mb-3"></i>
                        <h5 class="text-muted">Tidak ada antrian pesan</h5>
                        <p class="text-muted">Semua pesan sudah terkirim!</p>
                    </div>`;
            } else {
                data.forEach(q => {
                    const escapedMsg = q.message.replace(/"/g, '&quot;');
                    list.innerHTML += `
                        <div class="card queue-card mb-3 border" id="card-${q.id}" data-id="${q.id}" data-message="${escapedMsg}" data-groupid="${q.group_id}">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1 mr-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="badge badge-pending mr-2">PENDING</span>
                                            <small class="text-muted">#${q.id} &bull; ${q.created_at}</small>
                                        </div>
                                        <div class="msg-preview">${q.message.replace(/</g,'&lt;')}</div>
                                    </div>
                                    <div class="d-flex flex-column">
                                        <button class="btn btn-sm btn-success mb-1 btn-send-one" data-id="${q.id}">
                                            <i class="fas fa-paper-plane"></i> Kirim
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger btn-delete-one" data-id="${q.id}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                });
            }
            updateStats(data.length);
        } catch (err) {
            console.error('Refresh error:', err);
        }
    }

    // ── Auto-Send Loop ────────────────────────────────────────

    async function autoSendLoop() {
        setStatus('Mengambil antrian dari server...', true);
        const resp = await fetch(FETCH_URL, { headers: { 'Accept': 'application/json' } });
        const data = await resp.json();

        updateStats(data.length);

        if (data.length === 0) {
            setStatus('✅ Semua pesan terkirim! Menunggu pesan baru...', true);
            return;
        }

        for (const q of data) {
            if (!isRunning) break;
            setStatus(`Mengirim pesan #${q.id} ke grup WhatsApp...`, true);
            await sendWa(q.id, q.message, q.group_id);
            // Small delay between sends
            await new Promise(r => setTimeout(r, 1500));
        }

        // Update pending count
        const remaining = document.querySelectorAll('.queue-card:not(.removing)').length;
        updateStats(remaining);
        showEmptyIfNeeded();
    }

    // ── Button Events ─────────────────────────────────────────

    document.getElementById('btnAutoSend').addEventListener('click', function () {
        isRunning = true;
        document.getElementById('btnAutoSend').classList.add('d-none');
        document.getElementById('btnStop').classList.remove('d-none');
        document.getElementById('statMode').textContent = 'ON';
        setStatus('Auto-send aktif...', true);

        // Run immediately then every 10 seconds
        autoSendLoop();
        autoInterval = setInterval(() => {
            if (isRunning) autoSendLoop();
        }, 10000);
    });

    document.getElementById('btnStop').addEventListener('click', function () {
        isRunning = false;
        clearInterval(autoInterval);
        document.getElementById('btnStop').classList.add('d-none');
        document.getElementById('btnAutoSend').classList.remove('d-none');
        document.getElementById('statMode').textContent = 'Off';
        setStatus('Auto-send dihentikan.', true);
        setTimeout(() => setStatus('', false), 3000);
    });

    document.getElementById('btnRefresh').addEventListener('click', refreshQueue);

    // Event delegation for individual send/delete buttons
    document.getElementById('queueList').addEventListener('click', async function (e) {
        const sendBtn = e.target.closest('.btn-send-one');
        const delBtn  = e.target.closest('.btn-delete-one');

        if (sendBtn) {
            const id   = sendBtn.dataset.id;
            const card = document.getElementById('card-' + id);
            const msg  = card.dataset.message.replace(/&quot;/g, '"');
            const gid  = card.dataset.groupid;
            sendBtn.disabled = true;
            await sendWa(id, msg, gid);
            const remaining = document.querySelectorAll('.queue-card:not(.removing)').length;
            updateStats(remaining);
            showEmptyIfNeeded();
        }

        if (delBtn) {
            if (!confirm('Hapus pesan ini dari antrian tanpa mengirim?')) return;
            const id = delBtn.dataset.id;
            await fetch(CANCEL_URL(id), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            });
            removeCard(id);
            setTimeout(() => {
                const remaining = document.querySelectorAll('.queue-card:not(.removing)').length;
                updateStats(remaining);
                showEmptyIfNeeded();
            }, 400);
        }
    });

    // ── Perolehan 16:20 & Preview Handlers ──────────────────
    const ACH_PREVIEW_URL = '{{ route('wa.queue.achievement.preview') }}';
    const ACH_TRIGGER_URL = '{{ route('wa.queue.achievement.trigger') }}';

    async function loadAchPreview(date) {
        const previewArea = document.getElementById('achMessagePreview');
        const alertBox    = document.getElementById('achAlertStatus');
        previewArea.value = 'Memuat perolehan DST sampai 16:20...';
        alertBox.classList.add('d-none');

        try {
            const resp = await fetch(`${ACH_PREVIEW_URL}?date=${encodeURIComponent(date)}`);
            const data = await resp.json();
            previewArea.value = data.message;

            if (data.already_exists) {
                alertBox.className = 'alert alert-info py-2 mb-3';
                alertBox.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Pesan perolehan untuk tanggal ini <strong>sudah pernah diantrekan</strong>.';
                alertBox.classList.remove('d-none');
            }
        } catch (e) {
            console.error(e);
            previewArea.value = 'Gagal memuat preview data perolehan.';
        }
    }

    document.getElementById('btnLoadAchPreview').addEventListener('click', function () {
        const date = document.getElementById('achDateInput').value;
        loadAchPreview(date);
    });

    $('#modalAchievementPreview').on('show.bs.modal', function () {
        const date = document.getElementById('achDateInput').value;
        loadAchPreview(date);
    });

    document.getElementById('btnEnqueueAch').addEventListener('click', async function () {
        const btn = this;
        const date = document.getElementById('achDateInput').value;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';

        try {
            const resp = await fetch(ACH_TRIGGER_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ date: date, force: true })
            });
            const res = await resp.json();

            if (res.success) {
                $('#modalAchievementPreview').modal('hide');
                alert(res.message);
                refreshQueue();
                updateAchBadgeStatus(true);
            } else {
                alert(res.message || 'Gagal menambahkan pesan ke antrean.');
            }
        } catch (e) {
            console.error(e);
            alert('Terjadi kesalahan jaringan.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus-circle mr-1"></i> Masukkan ke Antrean WA';
        }
    });

    function updateAchBadgeStatus(isQueued) {
        const badge = document.getElementById('badgeAchStatus');
        if (!badge) return;
        const cutoffLabel = '{{ $achievementCutoffLabel }}';
        if (isQueued) {
            badge.className = 'badge badge-success py-2 px-2';
            badge.innerHTML = `<i class="fas fa-check-circle mr-1"></i> Rekap ${cutoffLabel}: Ready`;
            badge.title = `Pesan perolehan ${cutoffLabel} sudah masuk antrean hari ini`;
        } else {
            badge.className = 'badge badge-light border text-muted py-2 px-2';
            badge.innerHTML = `<i class="fas fa-hourglass-half mr-1"></i> Rekap ${cutoffLabel}: Menunggu Jam ${cutoffLabel}`;
            badge.title = `Pesan perolehan akan otomatis diantrekan pada jam ${cutoffLabel}`;
        }
    }

    // ── Rangkuman Operasional Preview Handlers ──────────────────
    const OP_PREVIEW_URL = '{{ route('wa.queue.operational.preview') }}';
    const OP_TRIGGER_URL = '{{ route('wa.queue.operational.trigger') }}';
    const RIFA_PREVIEW_URL = '{{ route('wa.queue.rifa.preview') }}';
    const RIFA_TRIGGER_URL = '{{ route('wa.queue.rifa.trigger') }}';

    async function loadOpSummaryPreview(date) {
        const previewArea = document.getElementById('opSummaryMessagePreview');
        const alertBox    = document.getElementById('opSummaryAlertStatus');
        previewArea.value = 'Memuat data Bad News...';
        alertBox.classList.add('d-none');

        try {
            const resp = await fetch(`${OP_PREVIEW_URL}?date=${encodeURIComponent(date)}`);
            const data = await resp.json();
            previewArea.value = data.message;

            if (data.already_exists) {
                alertBox.className = 'alert alert-info py-2 mb-3';
                alertBox.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Pesan Bad News untuk tanggal ini <strong>sudah pernah diantrekan</strong>.';
                alertBox.classList.remove('d-none');
            }
        } catch (e) {
            console.error(e);
            previewArea.value = 'Gagal memuat preview data Bad News.';
        }
    }

    document.getElementById('btnLoadOpSummaryPreview').addEventListener('click', function () {
        const date = document.getElementById('opSummaryDateInput').value;
        loadOpSummaryPreview(date);
    });

    $('#modalOperationalSummaryPreview').on('show.bs.modal', function () {
        const date = document.getElementById('opSummaryDateInput').value;
        loadOpSummaryPreview(date);
    });

    document.getElementById('btnEnqueueOpSummary').addEventListener('click', async function () {
        const btn = this;
        const date = document.getElementById('opSummaryDateInput').value;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';

        try {
            const resp = await fetch(OP_TRIGGER_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ date: date, force: true })
            });
            const res = await resp.json();

            if (res.success) {
                $('#modalOperationalSummaryPreview').modal('hide');
                alert(res.message);
                refreshQueue();
                updateOpSummaryBadgeStatus(true);
            } else {
                alert(res.message || 'Gagal menambahkan pesan ke antrean.');
            }
        } catch (e) {
            console.error(e);
            alert('Terjadi kesalahan jaringan.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus-circle mr-1"></i> Masukkan ke Antrean WA';
        }
    });

    function updateOpSummaryBadgeStatus(isQueued) {
        const badge = document.getElementById('badgeSummaryStatus');
        if (!badge) return;
        const cutoffLabel = '{{ $achievementCutoffLabel }}';
        if (isQueued) {
            badge.className = 'badge badge-info py-2 px-2';
            badge.innerHTML = `<i class="fas fa-check-circle mr-1"></i> Bad News: Ready`;
            badge.title = `Pesan Bad News ${cutoffLabel} sudah masuk antrean hari ini`;
        } else {
            badge.className = 'badge badge-light border text-muted py-2 px-2';
            badge.innerHTML = `<i class="fas fa-hourglass-half mr-1"></i> Bad News: Menunggu Jam ${cutoffLabel}`;
            badge.title = `Pesan Bad News akan otomatis diantrekan pada jam ${cutoffLabel}`;
        }
    }

    async function loadRifaPreview() {
        const previewArea = document.getElementById('rifaMessagePreview');
        const alertBox = document.getElementById('rifaAlertStatus');
        previewArea.value = 'Memuat data RIFA WA...';
        alertBox.classList.add('d-none');

        try {
            const res = await fetch(RIFA_PREVIEW_URL);
            const data = await res.json();
            if (!res.ok || !data.success) {
                previewArea.value = data.message || 'Gagal memuat preview RIFA WA.';
                return;
            }
            previewArea.value = data.message;
            if (data.already_queued) {
                alertBox.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Pesan RIFA WA untuk hari ini <strong>sudah pernah diantrekan</strong>.';
                alertBox.classList.remove('d-none');
            }
        } catch (err) {
            previewArea.value = 'Gagal memuat preview data RIFA WA.';
        }
    }

    $('#modalRifaPreview').on('show.bs.modal', function () {
        loadRifaPreview();
    });

    document.getElementById('btnEnqueueRifa')?.addEventListener('click', async function () {
        const btn = this;
        const message = document.getElementById('rifaMessagePreview').value.trim();
        if (!message) {
            alert('Pesan tidak boleh kosong.');
            return;
        }
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';
        try {
            const res = await fetch(RIFA_TRIGGER_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ message })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                $('#modalRifaPreview').modal('hide');
                const badge = document.getElementById('badgeRifaStatus');
                if (badge) {
                    badge.className = 'badge badge-warning py-2 px-2';
                    badge.innerHTML = '<i class="fas fa-check-circle mr-1"></i> RIFA WA: Ready';
                }
                if (typeof loadQueues === 'function') loadQueues();
            } else {
                alert(data.message || 'Gagal memasukkan ke antrean.');
            }
        } catch (err) {
            alert('Terjadi kesalahan jaringan.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus-circle mr-1"></i> Masukkan ke Antrean WA';
        }
    });

    // ── Auto-Check Jam Cutoff (Jumat: 16:58, Hari biasa: 16:28) Setiap 20 Detik ──
    let autoAchCheckedToday = {{ $achievementQueuedToday ? 'true' : 'false' }};
    let autoOpSummaryCheckedToday = {{ $summaryQueuedToday ? 'true' : 'false' }};
    const targetCutoffMinutes = {{ $targetCutoffMinutes ?? ($isFriday ? 58 : 28) }};
    setInterval(async () => {
        if (autoAchCheckedToday && autoOpSummaryCheckedToday) return;

        const now = new Date();
        const hours = now.getHours();
        const minutes = now.getMinutes();

        // Cek jika jam saat ini sudah >= menit trigger antrean (Jumat: 16:58, Hari biasa: 16:28)
        if (hours > 16 || (hours === 16 && minutes >= targetCutoffMinutes)) {
            console.log(`Jam >= 16:${targetCutoffMinutes} tercapai, menyinkronkan antrean WA...`);
            await refreshQueue();
            await generateRangkumanQueue();
            autoAchCheckedToday = true;
            autoOpSummaryCheckedToday = true;
            updateAchBadgeStatus(true);
            updateOpSummaryBadgeStatus(true);

        }
    }, 20000);

    // ── Generate Rangkuman WA (GET ke sistem iseki_podium) ──────
    const RANGKUMAN_GENERATE_URL = 'http://localhost/iseki_podium/public/api/admin/wa-rangkuman/generate-queue';

    async function generateRangkumanQueue(date) {
        const targetDate = date || new Date().toISOString().slice(0, 10);

        try {
            const resp = await fetch(`${RANGKUMAN_GENERATE_URL}?date=${encodeURIComponent(targetDate)}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                },
            });
            const data = await resp.json();

            if (data.status === 'success') {
                console.log(`Rangkuman WA berhasil diantrekan (queue #${data.queue_id}, ${data.date}).`);
                return { success: true, data };
            }

            console.error('Gagal generate rangkuman WA:', data);
            return { success: false, data };
        } catch (err) {
            console.error('Network error saat generate rangkuman WA:', err);
            return { success: false, data: null };
        }
    }

    document.getElementById('btnGenerateRangkuman').addEventListener('click', async function () {
        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';

        const result = await generateRangkumanQueue();

        if (result.success) {
            alert(result.data.message || 'Rangkuman berhasil diantrekan ke WhatsApp.');
        } else {
            alert((result.data && result.data.message) || 'Gagal generate rangkuman WA.');
        }

        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-satellite-dish mr-1"></i> Generate Rangkuman WA';
    });
</script>
@endsection

