@extends('layouts.dashboard.template')

@section('content')
<style>
    .pl-shell {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .pl-title {
        font-size: 1.45rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0;
    }
    .pl-tabs .nav-link {
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 12px 16px;
        background: transparent;
        white-space: nowrap;
    }
    .pl-tabs .nav-link.active {
        color: #046B26;
        border-bottom-color: #046B26;
    }
    .pl-view-switch {
        display: inline-flex;
        background-color: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 2px;
        gap: 2px;
    }
    .pl-view-switch button {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .pl-view-switch button.is-active {
        background-color: #046B26;
        color: #ffffff;
    }

    /* Trello-style 3-Column Kanban */
    .pl-kanban-wrap {
        padding: 18px;
        background-color: #f8fafc;
    }
    .pl-kanban-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        align-items: start;
    }
    .pl-kanban-col {
        background-color: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .pl-kanban-col-head {
        padding: 11px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #e2e8f0;
    }
    .pl-kanban-dropzone {
        padding: 12px;
        min-height: 240px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: background-color 0.15s ease, outline-color 0.15s ease;
    }
    .pl-kanban-dropzone.is-dragover {
        background-color: #e6f4ea;
        outline: 2px dashed #046B26;
        outline-offset: -6px;
    }
    .pl-kcard {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 12px 13px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        transition: transform 0.12s ease, box-shadow 0.12s ease, opacity 0.12s ease;
    }
    .pl-kcard.is-draggable {
        cursor: grab;
    }
    .pl-kcard.is-draggable:hover {
        border-color: #046B26;
        box-shadow: 0 4px 12px rgba(4, 107, 38, 0.08);
    }
    .pl-kcard.is-dragging {
        opacity: 0.45;
        cursor: grabbing;
    }
    .pl-kcard.is-high {
        border-left: 3px solid #dc2626;
    }
    .pl-kcard-result {
        background-color: #E8F5EC;
        color: #034418;
        font-size: 0.74rem;
        padding: 7px 9px;
        border-radius: 6px;
        line-height: 1.35;
    }
    .pl-kanban-empty {
        text-align: center;
        padding: 28px 12px;
        font-size: 0.78rem;
        color: #94a3b8;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        background-color: rgba(255, 255, 255, 0.55);
    }

    /* Status & Priority Badges */
    .pl-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .pl-status-wait   { background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; }
    .pl-status-active { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .pl-status-done   { background-color: #E8F5EC; color: #046B26; border: 1px solid #bbf7d0; }
    .pl-urgent-tag {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 1px 6px;
        border-radius: 5px;
        font-size: 0.67rem;
        font-weight: 700;
        background-color: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .pl-table { font-size: 0.83rem; margin-bottom: 0; }
    .pl-table tbody td { padding: 12px 14px; border-bottom: 1px solid #eef2f6; vertical-align: middle; }

    /* Toast Floating Feedback */
    .pl-toast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 1080;
        background-color: #046B26;
        color: #ffffff;
        padding: 10px 16px;
        border-radius: 9px;
        font-size: 0.82rem;
        font-weight: 600;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.18);
        display: none;
        align-items: center;
        gap: 8px;
    }
    .pl-toast.is-error { background-color: #b91c1c; }

    @media (max-width: 991.98px) {
        .pl-kanban-grid { grid-template-columns: 1fr; }
        .pl-kanban-dropzone { min-height: 110px; }
    }
    @media (max-width: 575.98px) {
        .pl-title { font-size: 1.22rem; }
        .pl-header-btn { width: 100%; justify-content: center; }
        .pl-kanban-wrap { padding: 12px; }
    }
</style>

<!-- Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="pl-title">Permintaan Layanan</h1>
        <div class="text-muted mt-0.5" style="font-size: 0.82rem;">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Dashboard</a>
            <span class="mx-1">/</span>
            <span class="text-dark fw-medium">Tiket Troubleshooting, Jaringan &amp; LPTI</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="pl-view-switch" role="group" aria-label="Pilih Tampilan">
            <button type="button" class="is-active" data-view="kanban"><i class="bi bi-kanban"></i>Kanban</button>
            <button type="button" data-view="table"><i class="bi bi-table"></i>Tabel</button>
        </div>

        <button type="button"
                class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-2 d-inline-flex align-items-center gap-1.5 pl-header-btn"
                style="background-color: #046B26; border-color: #046B26; font-size: 0.84rem;"
                data-bs-toggle="modal" data-bs-target="#modalCreateLayanan">
            <i class="bi bi-plus-lg"></i>
            <span>Buat Permintaan</span>
        </button>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-3 mb-3" style="font-size: 0.84rem;">
        <div class="fw-bold mb-1">Periksa kembali data yang dikirim:</div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Main Board Shell -->
<div class="pl-shell overflow-hidden mb-4">
    <!-- Top Tabs & Quick Filter -->
    <div class="px-3 px-md-4 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav pl-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $defaultTab === 'masuk' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabMasuk" type="button" role="tab">
                    Panggilan Masuk
                    @if($pendingIncomingCount > 0)
                        <span class="badge rounded-pill ms-1" style="background-color: #FED802; color: #034418; font-size: 0.70rem;">{{ $pendingIncomingCount }}</span>
                    @else
                        <span class="text-muted fw-normal">({{ $incomingTickets->where('status', '!=', 'Dibatalkan')->count() }})</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $defaultTab === 'saya' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSaya" type="button" role="tab">
                    Permintaan Saya <span class="text-muted fw-normal">({{ $myRequests->where('status', '!=', 'Dibatalkan')->count() }})</span>
                </button>
            </li>
            @if($isAdmin)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'semua' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSemua" type="button" role="tab">
                        Semua Tiket <span class="text-muted fw-normal">({{ $allTickets->where('status', '!=', 'Dibatalkan')->count() }})</span>
                    </button>
                </li>
            @endif
        </ul>

        <div class="d-flex flex-wrap align-items-center gap-2 py-2">
            <select id="filterJenisLayanan" class="form-select form-select-sm" style="width: auto; font-size: 0.79rem; border-color: #cbd5e1;">
                <option value="all">Semua Jenis</option>
                @foreach(\App\Models\PermintaanLayanan::JENIS_OPTIONS as $val => $lbl)
                    <option value="{{ $val }}">{{ $val }}</option>
                @endforeach
            </select>
            <input type="search" id="searchLayananTicket" class="form-control form-control-sm" placeholder="Cari tiket, lokasi..." style="width: 190px; font-size: 0.79rem; border-color: #cbd5e1;">
        </div>
    </div>

    <div class="tab-content">
        <!-- TAB 1: PANGGILAN MASUK (DRAGGABLE UNTUK STAF LPTI) -->
        <div class="tab-pane fade {{ $defaultTab === 'masuk' ? 'show active' : '' }}" id="tabMasuk" role="tabpanel">
            <div class="px-3 px-md-4 py-2 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.76rem; color: #475569;">
                <span><i class="bi bi-arrows-move me-1" style="color: #046B26;"></i>Seret kartu antar kolom atau gunakan tombol cepat. Perubahan otomatis tersimpan tanpa refresh.</span>
                <span class="text-muted">Otomatis tercatat sebagai kinerja <strong>Rutinitas</strong></span>
            </div>
            @include('pages.permintaan-layanan.partials.kanban_board', [
                'boardId' => 'masuk',
                'tickets' => $incomingTickets,
                'canDrag' => true,
                'roleMode' => 'assignee',
            ])
        </div>

        <!-- TAB 2: PERMINTAAN SAYA (STRICTLY VIEW-ONLY UNTUK PEMOHON) -->
        <div class="tab-pane fade {{ $defaultTab === 'saya' ? 'show active' : '' }}" id="tabSaya" role="tabpanel">
            <div class="px-3 px-md-4 py-2 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.76rem; color: #475569;">
                <span><i class="bi bi-eye me-1" style="color: #046B26;"></i>Mode pantau saja (hanya melihat progres penanganan oleh tim LPTI).</span>
            </div>
            @include('pages.permintaan-layanan.partials.kanban_board', [
                'boardId' => 'saya',
                'tickets' => $myRequests,
                'canDrag' => false,
                'roleMode' => 'requester',
            ])
        </div>

        <!-- TAB 3: SEMUA TIKET (ADMIN) -->
        @if($isAdmin)
        <div class="tab-pane fade {{ $defaultTab === 'semua' ? 'show active' : '' }}" id="tabSemua" role="tabpanel">
            <div class="px-3 px-md-4 py-2 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.76rem; color: #475569;">
                <span><i class="bi bi-shield-check me-1" style="color: #046B26;"></i>Pemantauan seluruh tiket layanan LPTI (Admin dapat memindahkan kartu).</span>
            </div>
            @include('pages.permintaan-layanan.partials.kanban_board', [
                'boardId' => 'semua',
                'tickets' => $allTickets,
                'canDrag' => true,
                'roleMode' => 'admin',
            ])
        </div>
        @endif
    </div>
</div>

<!-- Toast Feedback -->
<div class="pl-toast" id="plToast">
    <i class="bi bi-check-circle-fill" id="plToastIcon"></i>
    <span id="plToastText">Tersimpan</span>
</div>

<!-- Modal Buat Permintaan Layanan -->
<div class="modal fade" id="modalCreateLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('permintaan-layanan.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem;">
                        <i class="bi bi-headset me-2"></i>Buat Permintaan Layanan
                    </h5>
                    <div style="font-size: 0.76rem; color: #dcfce7;">
                        Otomatis mengirim notifikasi dan mencatat kinerja Rutinitas untuk staf LPTI tujuan
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Jenis Layanan <span class="text-danger">*</span></label>
                        <select name="jenis_layanan" class="form-select form-select-sm" required>
                            @foreach(\App\Models\PermintaanLayanan::JENIS_OPTIONS as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Staf LPTI Tujuan <span class="text-danger">*</span></label>
                        <select name="assignee_id" class="form-select form-select-sm" required>
                            <option value="">Pilih staf LPTI...</option>
                            @foreach($supportStaff as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->jabatan ?: 'LPTI' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Kendala / Kebutuhan <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control form-control-sm" placeholder="Contoh: Printer ruang Humas macet / WiFi ruang rapat FST tidak konek" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Lokasi / Ruangan</label>
                        <input type="text" name="lokasi" class="form-control form-control-sm" placeholder="Contoh: Gedung B Lt. 2 Ruang BKAK">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold d-block">Prioritas</label>
                        <input type="hidden" name="prioritas" value="Normal">
                        <label class="d-flex align-items-center gap-2 px-3 py-1.5 rounded-2 border bg-white mb-0" style="cursor: pointer; height: 32px; border-color: #cbd5e1 !important;" for="checkPrioritasTinggi">
                            <input class="form-check-input m-0" type="checkbox" name="prioritas" value="Tinggi" id="checkPrioritasTinggi" style="cursor: pointer;">
                            <span class="small fw-semibold text-dark">Prioritas Tinggi</span>
                        </label>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Keterangan Tambahan (Opsional)</label>
                        <textarea name="deskripsi" class="form-control form-control-sm" rows="3" placeholder="Jelaskan detail kendala agar teknisi bisa menyiapkan peralatan..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Lampiran Foto / Dokumen (Opsional, Maks. 5MB)</label>
                        <input type="file" name="lampiran" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf">
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-send me-1"></i>Kirim Permintaan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Selesaikan Layanan (AJAX Tanpa Refresh) -->
<div class="modal fade" id="modalCompleteLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formCompleteLayanan" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-check2-circle me-2"></i>Selesaikan Layanan: <span id="completeKodeLabel"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="fw-bold text-dark mb-3 small" id="completeJudulLabel"></div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Catatan Hasil Penanganan <span class="text-danger">*</span></label>
                    <textarea id="inputCompleteCatatan" class="form-control form-control-sm" rows="3" placeholder="Contoh: Head printer dibersihkan dan cartridge diganti, sudah tes cetak normal." required></textarea>
                </div>

                <div>
                    <label class="form-label small fw-bold">Durasi Penanganan (Menit, Opsional)</label>
                    <div class="d-flex flex-wrap gap-1.5 mb-2">
                        @foreach([15 => '15 mnt', 30 => '30 mnt', 45 => '45 mnt', 60 => '1 jam', 90 => '1,5 jam', 120 => '2 jam'] as $m => $lbl)
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 px-2 py-0.5 btn-pl-preset" data-menit="{{ $m }}" style="font-size: 0.74rem;">{{ $lbl }}</button>
                        @endforeach
                    </div>
                    <input type="number" id="inputCompleteDurasi" class="form-control form-control-sm" min="5" max="720" placeholder="Kosongkan untuk pakai durasi timer otomatis (min. 15 menit)">
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="btnSubmitCompleteLayanan" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-check2-circle me-1"></i>Simpan &amp; Selesaikan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const toastEl = document.getElementById('plToast');
    const toastText = document.getElementById('plToastText');
    const toastIcon = document.getElementById('plToastIcon');
    let toastTimer = null;

    function showToast(msg, isError = false) {
        if (!toastEl) return;
        toastEl.classList.toggle('is-error', isError);
        if (toastIcon) toastIcon.className = isError ? 'bi bi-exclamation-triangle-fill' : 'bi bi-check-circle-fill';
        if (toastText) toastText.textContent = msg;
        toastEl.style.display = 'inline-flex';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toastEl.style.display = 'none'; }, 3200);
    }

    // 1. Dual-View Toggle (Kanban | Tabel)
    document.querySelectorAll('.pl-view-switch button[data-view]').forEach(btn => {
        btn.addEventListener('click', function () {
            const view = this.getAttribute('data-view');
            document.querySelectorAll('.pl-view-switch button').forEach(b => b.classList.toggle('is-active', b === this));
            document.querySelectorAll('.pl-kanban-wrap').forEach(el => el.classList.toggle('d-none', view !== 'kanban'));
            document.querySelectorAll('.pl-table-wrap').forEach(el => el.classList.toggle('d-none', view !== 'table'));
        });
    });

    // 2. Live Filter Jenis & Pencarian
    const filterJenis = document.getElementById('filterJenisLayanan');
    const searchInput = document.getElementById('searchLayananTicket');

    function updateBoardCounts(boardEl) {
        boardEl.querySelectorAll('.pl-kanban-col').forEach(col => {
            const cards = col.querySelectorAll('.pl-kcard:not(.d-none)');
            const badge = col.querySelector('.pl-col-count');
            const empty = col.querySelector('.pl-kanban-empty');
            if (badge) badge.textContent = cards.length;
            if (empty) empty.classList.toggle('d-none', cards.length > 0);
        });
    }

    function applyFilters() {
        const jenis = filterJenis?.value || 'all';
        const q = (searchInput?.value || '').trim().toLowerCase();

        document.querySelectorAll('.pl-kcard').forEach(card => {
            const matchJenis = jenis === 'all' || card.getAttribute('data-jenis') === jenis;
            const matchQ = !q || (card.getAttribute('data-search') || '').includes(q);
            card.classList.toggle('d-none', !(matchJenis && matchQ));
        });

        document.querySelectorAll('.pl-trow').forEach(row => {
            const matchJenis = jenis === 'all' || row.getAttribute('data-jenis') === jenis;
            const matchQ = !q || (row.getAttribute('data-search') || '').includes(q);
            row.classList.toggle('d-none', !(matchJenis && matchQ));
        });

        document.querySelectorAll('.pl-kanban-wrap').forEach(updateBoardCounts);
    }

    if (filterJenis) filterJenis.addEventListener('change', applyFilters);
    if (searchInput) searchInput.addEventListener('input', applyFilters);

    // 3. Helper Sinkronisasi Card DOM ke Status Baru (Tanpa Refresh)
    function moveCardToStatusUI(card, targetStatus, extra = {}) {
        const board = card.closest('.pl-kanban-wrap');
        if (!board) return;
        const targetZone = board.querySelector(`.pl-kanban-dropzone[data-status="${targetStatus}"]`);
        if (!targetZone) return;

        card.setAttribute('data-status', targetStatus);
        targetZone.prepend(card);

        // Update tombol cepat di kartu
        const actionsWrap = card.querySelector('.pl-kcard-actions');
        const btnStart = card.querySelector('.btn-quick-move');
        const btnComplete = card.querySelector('.btn-quick-complete');
        if (actionsWrap) {
            actionsWrap.classList.toggle('d-none', targetStatus === 'Selesai');
        }
        if (btnStart) {
            btnStart.classList.toggle('d-none', targetStatus !== 'Menunggu');
        }
        if (btnComplete) {
            const isWorking = targetStatus === 'Sedang Ditangani';
            btnComplete.style.backgroundColor = isWorking ? '#046B26' : '#ffffff';
            btnComplete.style.color = isWorking ? '#ffffff' : '#046B26';
        }

        // Update catatan hasil jika selesai
        if (targetStatus === 'Selesai' && extra.catatan_penyelesaian) {
            const resWrap = card.querySelector('.pl-kcard-result');
            const resTxt = card.querySelector('.pl-result-text');
            if (resWrap) resWrap.classList.remove('d-none');
            if (resTxt) resTxt.textContent = extra.catatan_penyelesaian;
        }

        // Sinkronkan juga baris tabel alternatif
        const ticketId = card.getAttribute('data-id');
        document.querySelectorAll(`.pl-trow[data-id="${ticketId}"] .pl-trow-status`).forEach(td => {
            if (targetStatus === 'Menunggu') td.innerHTML = '<span class="pl-status pl-status-wait"><i class="bi bi-clock"></i>Menunggu</span>';
            else if (targetStatus === 'Sedang Ditangani') td.innerHTML = '<span class="pl-status pl-status-active"><i class="bi bi-play-circle-fill"></i>Ditangani</span>';
            else td.innerHTML = '<span class="pl-status pl-status-done"><i class="bi bi-check2-circle"></i>Selesai</span>';
        });

        updateBoardCounts(board);
    }

    function sendMoveAjax(card, targetStatus, payload = {}) {
        const ticketId = card.getAttribute('data-id');
        return fetch(`{{ url('permintaan-layanan') }}/${ticketId}/move`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(Object.assign({ target_status: targetStatus }, payload))
        }).then(r => r.json());
    }

    // 4. Modal Selesaikan (AJAX Tanpa Refresh)
    const completeModalEl = document.getElementById('modalCompleteLayanan');
    const completeForm = document.getElementById('formCompleteLayanan');
    const completeKode = document.getElementById('completeKodeLabel');
    const completeJudul = document.getElementById('completeJudulLabel');
    const inputCatatan = document.getElementById('inputCompleteCatatan');
    const inputDurasi = document.getElementById('inputCompleteDurasi');
    const btnSubmitComplete = document.getElementById('btnSubmitCompleteLayanan');
    let pendingCompleteCard = null;

    function openCompleteModal(card) {
        pendingCompleteCard = card;
        if (completeKode) completeKode.textContent = card.getAttribute('data-kode') || '';
        if (completeJudul) completeJudul.textContent = card.getAttribute('data-judul') || '';
        if (inputCatatan) inputCatatan.value = '';
        if (inputDurasi) inputDurasi.value = '';
        bootstrap.Modal.getOrCreateInstance(completeModalEl).show();
    }

    document.querySelectorAll('.btn-pl-preset').forEach(btn => {
        btn.addEventListener('click', () => {
            if (inputDurasi) inputDurasi.value = btn.getAttribute('data-menit');
        });
    });

    if (completeForm) {
        completeForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!pendingCompleteCard) return;

            const catatan = (inputCatatan?.value || '').trim();
            if (!catatan) return;
            const durasi = inputDurasi?.value ? parseInt(inputDurasi.value, 10) : null;

            const origHtml = btnSubmitComplete.innerHTML;
            btnSubmitComplete.disabled = true;
            btnSubmitComplete.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

            sendMoveAjax(pendingCompleteCard, 'Selesai', {
                catatan_penyelesaian: catatan,
                durasi_menit: durasi
            })
            .then(res => {
                btnSubmitComplete.disabled = false;
                btnSubmitComplete.innerHTML = origHtml;
                if (res.success) {
                    bootstrap.Modal.getInstance(completeModalEl)?.hide();
                    moveCardToStatusUI(pendingCompleteCard, 'Selesai', { catatan_penyelesaian: res.catatan_penyelesaian });
                    showToast(res.message);
                    pendingCompleteCard = null;
                } else {
                    showToast(res.message || 'Gagal menyelesaikan tiket.', true);
                }
            })
            .catch(() => {
                btnSubmitComplete.disabled = false;
                btnSubmitComplete.innerHTML = origHtml;
                showToast('Terjadi kesalahan jaringan.', true);
            });
        });
    }

    // 5. Drag-and-Drop HTML5 pada Board yang Diizinkan ($canDrag = true)
    let draggedCard = null;

    document.querySelectorAll('.pl-kcard.is-draggable').forEach(card => {
        card.addEventListener('dragstart', function (e) {
            draggedCard = this;
            this.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', this.getAttribute('data-id'));
        });

        card.addEventListener('dragend', function () {
            this.classList.remove('is-dragging');
            document.querySelectorAll('.pl-kanban-dropzone.is-dragover').forEach(z => z.classList.remove('is-dragover'));
            draggedCard = null;
        });
    });

    document.querySelectorAll('.pl-kanban-dropzone.is-droppable').forEach(zone => {
        zone.addEventListener('dragover', function (e) {
            if (!draggedCard) return;
            // Pastikan kartu hanya bisa di-drop di board yang sama
            if (draggedCard.closest('.pl-kanban-wrap') !== this.closest('.pl-kanban-wrap')) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            this.classList.add('is-dragover');
        });

        zone.addEventListener('dragleave', function () {
            this.classList.remove('is-dragover');
        });

        zone.addEventListener('drop', function (e) {
            e.preventDefault();
            this.classList.remove('is-dragover');
            if (!draggedCard) return;
            if (draggedCard.closest('.pl-kanban-wrap') !== this.closest('.pl-kanban-wrap')) return;

            const card = draggedCard;
            const currentStatus = card.getAttribute('data-status');
            const targetStatus = this.getAttribute('data-status');
            if (currentStatus === targetStatus) return;

            if (targetStatus === 'Selesai') {
                openCompleteModal(card);
                return;
            }

            // Optimistic UI update + AJAX simpan otomatis tanpa refresh
            moveCardToStatusUI(card, targetStatus);
            sendMoveAjax(card, targetStatus)
                .then(res => {
                    if (res.success) {
                        showToast(res.message);
                    } else {
                        moveCardToStatusUI(card, currentStatus);
                        showToast(res.message || 'Gagal memindahkan kartu.', true);
                    }
                })
                .catch(() => {
                    moveCardToStatusUI(card, currentStatus);
                    showToast('Gagal menyimpan perubahan.', true);
                });
        });
    });

    // 6. Tombol Cepat di Kartu (Mulai & Selesaikan, AJAX tanpa refresh)
    document.addEventListener('click', function (e) {
        const btnMove = e.target.closest('.btn-quick-move');
        if (btnMove) {
            const card = btnMove.closest('.pl-kcard');
            if (!card) return;
            const targetStatus = btnMove.getAttribute('data-target');
            const prevStatus = card.getAttribute('data-status');
            moveCardToStatusUI(card, targetStatus);
            sendMoveAjax(card, targetStatus)
                .then(res => {
                    if (res.success) showToast(res.message);
                    else {
                        moveCardToStatusUI(card, prevStatus);
                        showToast(res.message || 'Gagal memperbarui status.', true);
                    }
                })
                .catch(() => {
                    moveCardToStatusUI(card, prevStatus);
                    showToast('Terjadi kesalahan jaringan.', true);
                });
            return;
        }

        const btnComp = e.target.closest('.btn-quick-complete');
        if (btnComp) {
            const card = btnComp.closest('.pl-kcard');
            if (card) openCompleteModal(card);
        }
    });
});
</script>
@endpush
