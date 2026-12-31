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

    /* Dual View Switcher (Kanban | Tabel) */
    .pl-view-switch {
        display: inline-flex;
        background-color: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        gap: 2px;
    }
    .pl-view-switch button {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.77rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.15s ease;
    }
    .pl-view-switch button.is-active {
        background-color: #046B26;
        color: #ffffff;
    }

    /* Trello-Style Kanban Board */
    .kb-board {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        padding: 18px;
        background-color: #f8fafc;
    }
    .kb-col {
        background-color: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        display: flex;
        flex-direction: column;
        min-height: 360px;
        overflow: hidden;
    }
    .kb-col-header {
        padding: 12px 14px;
        background-color: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
    }
    .kb-col-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
    }
    .kb-col-wait .kb-col-header::before   { background-color: #FED802; }
    .kb-col-active .kb-col-header::before { background-color: #2563eb; }
    .kb-col-done .kb-col-header::before   { background-color: #046B26; }

    .kb-col-title {
        font-size: 0.83rem;
        font-weight: 700;
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .kb-col-count {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 99px;
        background-color: #f1f5f9;
        color: #334155;
        font-variant-numeric: tabular-nums;
    }
    .kb-dropzone {
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        flex: 1 1 auto;
        min-height: 280px;
        transition: background-color 0.15s ease, outline 0.15s ease;
    }
    .kb-dropzone.is-drag-over {
        background-color: #E8F5EC;
        outline: 2px dashed #046B26;
        outline-offset: -4px;
        border-radius: 8px;
    }

    /* Kanban Card (Structured Executive Trello Style with Custom Color Cover) */
    .kb-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease, opacity 0.14s ease;
    }
    .kb-card-cover {
        height: 5px;
        width: 100%;
        background-color: #046B26;
        transition: background-color 0.2s ease;
    }
    .kb-card-body {
        padding: 13px 14px 12px 14px;
    }
    .kb-card.is-draggable {
        cursor: grab;
    }
    .kb-card.is-draggable:hover {
        border-color: #cbd5e1;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        transform: translateY(-1px);
    }
    .kb-card.is-dragging {
        opacity: 0.45;
        cursor: grabbing;
    }
    .kb-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 9px;
    }
    .kb-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.71rem;
        font-weight: 700;
        color: #64748b;
        letter-spacing: 0.02em;
    }
    .kb-title {
        font-size: 0.90rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.38;
        margin-bottom: 8px;
        word-break: break-word;
    }
    .kb-desc-note {
        font-size: 0.76rem;
        color: #475569;
        line-height: 1.4;
        padding: 5px 9px;
        margin-bottom: 10px;
        border-left: 2px solid #cbd5e1;
        background-color: #f8fafc;
        border-radius: 0 5px 5px 0;
    }
    .kb-meta-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 0.75rem;
        color: #475569;
    }
    .kb-meta-item {
        display: flex;
        align-items: center;
        gap: 7px;
        line-height: 1.3;
    }
    .kb-meta-icon {
        width: 18px;
        text-align: center;
        color: #64748b;
        flex-shrink: 0;
        font-size: 0.80rem;
    }
    .kb-avatar-mini {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background-color: #046B26;
        color: #ffffff;
        font-size: 0.62rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .kb-color-swatch {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 1px #cbd5e1;
        cursor: pointer;
        padding: 0;
        transition: transform 0.12s ease, box-shadow 0.12s ease;
    }
    .kb-color-swatch:hover {
        transform: scale(1.15);
    }
    .kb-color-swatch.is-selected {
        box-shadow: 0 0 0 2px #0f172a;
        transform: scale(1.1);
    }
    .kb-card-footer {
        margin-top: 11px;
        padding-top: 9px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .kb-empty {
        text-align: center;
        padding: 28px 12px;
        color: #94a3b8;
        font-size: 0.78rem;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        background-color: rgba(255, 255, 255, 0.55);
    }

    /* Status & Priority Badges */
    .pl-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.73rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .pl-status-wait   { background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; }
    .pl-status-active { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .pl-status-done   { background-color: #E8F5EC; color: #046B26; border: 1px solid #bbf7d0; }
    .pl-status-cancel { background-color: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
    .pl-urgent-tag {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 0.67rem;
        font-weight: 700;
        background-color: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .pl-jenis-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 0.68rem;
        font-weight: 600;
        background-color: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }

    /* Floating Save Toast */
    .kb-toast {
        position: fixed;
        bottom: 22px;
        right: 22px;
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
    .kb-toast.is-error { background-color: #b91c1c; }

    .kb-live-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 99px;
        background-color: #E8F5EC;
        color: #046B26;
        font-size: 0.71rem;
        font-weight: 700;
        border: 1px solid #bbf7d0;
    }
    .kb-live-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #046B26;
        animation: kbLivePulse 2s ease-in-out infinite;
    }
    @keyframes kbLivePulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.35; transform: scale(0.85); }
    }

    .pl-table { font-size: 0.83rem; margin-bottom: 0; }
    .pl-table tbody td { padding: 12px 14px; border-bottom: 1px solid #eef2f6; vertical-align: middle; }
    .pl-table tbody tr:hover td { background-color: #f8fbf9; }

    /* Compact Per-Column Kanban & Table Pagination (10 per halaman) */
    .kb-col-pager {
        padding: 8px 12px;
        background-color: #ffffff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.72rem;
        color: #64748b;
    }
    .kb-pager-btn {
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #334155;
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 0.72rem;
        font-weight: 600;
        line-height: 1.4;
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .kb-pager-btn:hover:not(:disabled) {
        border-color: #046B26;
        color: #046B26;
        background-color: #E8F5EC;
    }
    .kb-pager-btn:disabled {
        opacity: 0.42;
        cursor: not-allowed;
    }
    .pl-table-pager {
        padding: 10px 16px;
        background-color: #ffffff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 0.78rem;
        color: #64748b;
    }

    @media (max-width: 991.98px) {
        .kb-board { grid-template-columns: 1fr; padding: 14px; }
        .kb-col { min-height: auto; }
        .kb-dropzone { min-height: 110px; }
    }
    @media (max-width: 575.98px) {
        .pl-title { font-size: 1.22rem; }
        .pl-header-btn { width: 100%; justify-content: center; }
    }
</style>

<!-- Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="pl-title">Permintaan Layanan</h1>
        <div class="text-muted mt-0.5" style="font-size: 0.82rem;">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Dashboard</a>
            <span class="mx-1">/</span>
            <span class="text-dark fw-medium">Papan Tiket Troubleshooting, Jaringan &amp; LPTI</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="pl-view-switch" role="group" aria-label="Pilih tampilan">
            <button type="button" class="is-active" data-view-mode="kanban"><i class="bi bi-kanban"></i>Kanban</button>
            <button type="button" data-view-mode="table"><i class="bi bi-table"></i>Tabel</button>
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

@php
    $boards = [];
    if ($showIncomingTab ?? true) {
        $boards['masuk'] = [
            'id' => 'tabMasuk',
            'tickets' => $incomingTickets->where('status', '!=', 'Dibatalkan')->values(),
            'can_drag' => true,
            'person_role' => 'Pemohon',
        ];
    }
    $boards['saya'] = [
        'id' => 'tabSaya',
        'tickets' => $myRequests->where('status', '!=', 'Dibatalkan')->values(),
        'can_drag' => false, // Pemohon HANYA melihat status progres (read-only)
        'person_role' => 'Staf LPTI',
    ];
    if ($canSeeAllTickets ?? false) {
        $boards['semua'] = [
            'id' => 'tabSemua',
            'tickets' => $allTickets->where('status', '!=', 'Dibatalkan')->values(),
            'can_drag' => true,
            'person_role' => 'Pemohon / Staf',
        ];
    }

    $columnsMeta = [
        'Menunggu' => ['cls' => 'kb-col-wait', 'icon' => 'bi-clock-fill text-warning', 'label' => 'Menunggu'],
        'Sedang Ditangani' => ['cls' => 'kb-col-active', 'icon' => 'bi-play-circle-fill text-primary', 'label' => 'Sedang Ditangani'],
        'Selesai' => ['cls' => 'kb-col-done', 'icon' => 'bi-check-circle-fill text-success', 'label' => 'Selesai'],
    ];
@endphp

<!-- Main Shell -->
<div class="pl-shell overflow-hidden mb-4">
    <div class="px-3 px-md-4 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav pl-tabs" role="tablist">
            @if($showIncomingTab ?? true)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'masuk' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabMasuk" type="button" role="tab">
                        Panggilan Masuk
                        <span id="badgeTabMasuk">
                            @if($pendingIncomingCount > 0)
                                <span class="badge rounded-pill ms-1" style="background-color: #FED802; color: #034418; font-size: 0.70rem;">{{ $pendingIncomingCount }}</span>
                            @else
                                <span class="text-muted fw-normal">({{ $boards['masuk']['tickets']->count() }})</span>
                            @endif
                        </span>
                    </button>
                </li>
            @endif
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $defaultTab === 'saya' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSaya" type="button" role="tab">
                    Permintaan Saya <span id="badgeTabSaya" class="text-muted fw-normal">({{ $boards['saya']['tickets']->count() }})</span>
                </button>
            </li>
            @if($canSeeAllTickets ?? false)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'semua' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSemua" type="button" role="tab">
                        Semua Tiket LPTI <span id="badgeTabSemua" class="text-muted fw-normal">({{ $boards['semua']['tickets']->count() }})</span>
                    </button>
                </li>
            @endif
        </ul>

        <div class="d-flex align-items-center gap-2 py-2">
            <span class="kb-live-pill" title="Tiket baru & perubahan status muncul otomatis tanpa refresh">
                <span class="kb-live-dot"></span>Live
            </span>
            <span class="small text-muted d-none d-md-inline" style="font-size: 0.75rem;">
                <i class="bi bi-arrows-move me-1" style="color: #046B26;"></i>Seret kartu untuk ubah status otomatis
            </span>
        </div>
    </div>

    <div class="tab-content">
        @foreach($boards as $boardKey => $board)
            <div class="tab-pane fade {{ $defaultTab === $boardKey ? 'show active' : '' }}" id="{{ $board['id'] }}" role="tabpanel">
                @if(!$board['can_drag'])
                    <div class="px-4 py-2 border-bottom small d-flex align-items-center gap-2" style="background-color: #f8fafc; color: #475569; font-size: 0.77rem;">
                        <i class="bi bi-eye" style="color: #046B26;"></i>
                        <span>Mode pantau pemohon: Anda hanya dapat melihat progres penanganan tiket secara langsung. Perubahan status dilakukan oleh staf LPTI.</span>
                    </div>
                @endif

                <!-- VIEW 1: KANBAN BOARD -->
                <div class="view-section-kanban">
                    <div class="kb-board" data-board-key="{{ $boardKey }}" data-can-drag="{{ $board['can_drag'] ? '1' : '0' }}">
                        @foreach($columnsMeta as $statusKey => $colInfo)
                            @php
                                $colTickets = $board['tickets']->where('status', $statusKey)->values();
                            @endphp
                            <div class="kb-col {{ $colInfo['cls'] }}" data-status="{{ $statusKey }}">
                                <div class="kb-col-header">
                                    <span class="kb-col-title">
                                        <i class="bi {{ $colInfo['icon'] }}"></i>
                                        <span>{{ $colInfo['label'] }}</span>
                                    </span>
                                    <span class="kb-col-count">{{ $colTickets->count() }}</span>
                                </div>

                                <div class="kb-dropzone" data-status="{{ $statusKey }}">
                                    @forelse($colTickets as $tk)
                                        @php
                                            $cardColor = $tk->effective_color;
                                            $personName = $boardKey === 'saya'
                                                ? ($tk->assignee->name ?? '-')
                                                : ($tk->requester->name ?? '-');
                                            $pParts = array_values(array_filter(explode(' ', trim(explode(',', $personName)[0] ?? ''))));
                                            $pInit = strtoupper((isset($pParts[0]) ? mb_substr($pParts[0], 0, 1) : '') . (isset($pParts[1]) ? mb_substr($pParts[1], 0, 1) : '')) ?: 'ST';
                                        @endphp
                                        <div class="kb-card {{ $board['can_drag'] ? 'is-draggable' : '' }}"
                                             draggable="{{ $board['can_drag'] ? 'true' : 'false' }}"
                                             data-ticket-id="{{ $tk->id }}"
                                             data-kode="{{ $tk->kode_tiket }}"
                                             data-judul="{{ $tk->judul }}"
                                             data-status="{{ $tk->status }}"
                                             data-color="{{ $cardColor }}">
                                            <!-- Custom Color Cover Strip -->
                                            <div class="kb-card-cover" style="background-color: {{ $cardColor }};"></div>

                                            <div class="kb-card-body">
                                                <div class="kb-card-top">
                                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                        <span class="kb-code">{{ $tk->kode_tiket }}</span>
                                                        <span class="pl-jenis-tag">{{ $tk->jenis_layanan }}</span>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                                        @if(in_array($tk->prioritas, ['Tinggi', 'Mendesak'], true))
                                                            <span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Tinggi</span>
                                                        @elseif($tk->prioritas === 'Sedang')
                                                            <span class="badge rounded-2 fw-bold" style="background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; font-size: 0.67rem;">Sedang</span>
                                                        @endif

                                                        @if($board['can_drag'])
                                                            <div class="dropdown">
                                                                <button type="button" class="btn btn-link btn-sm p-0 text-muted" data-bs-toggle="dropdown" aria-expanded="false" title="Ubah warna label tiket" style="line-height: 1;">
                                                                    <i class="bi bi-palette" style="font-size: 0.80rem;"></i>
                                                                </button>
                                                                <div class="dropdown-menu dropdown-menu-end p-2 shadow-sm border" style="min-width: 175px;">
                                                                    <div class="small fw-bold text-muted mb-1.5 px-1" style="font-size: 0.68rem;">WARNA TIKET</div>
                                                                    <div class="d-flex flex-wrap gap-1.5 px-1">
                                                                        @foreach(\App\Models\PermintaanLayanan::COLOR_PALETTE as $hex => $cName)
                                                                            <button type="button"
                                                                                    class="kb-color-swatch btn-kb-set-color {{ strtolower($cardColor) === strtolower($hex) ? 'is-selected' : '' }}"
                                                                                    style="background-color: {{ $hex }};"
                                                                                    data-ticket-id="{{ $tk->id }}"
                                                                                    data-color="{{ $hex }}"
                                                                                    title="{{ $cName }}"></button>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <i class="bi bi-grip-vertical text-muted" title="Seret untuk pindahkan status" style="font-size: 0.85rem;"></i>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="kb-title">{{ $tk->judul }}</div>

                                                @if($tk->deskripsi)
                                                    <div class="kb-desc-note">{{ \Illuminate\Support\Str::limit($tk->deskripsi, 110) }}</div>
                                                @endif

                                                <div class="kb-meta-list">
                                                    @if($tk->lokasi)
                                                        <div class="kb-meta-item">
                                                            <span class="kb-meta-icon"><i class="bi bi-geo-alt-fill"></i></span>
                                                            <span>{{ $tk->lokasi }}</span>
                                                        </div>
                                                    @endif
                                                    <div class="kb-meta-item">
                                                        <span class="kb-avatar-mini" style="background-color: {{ $cardColor }};">{{ $pInit }}</span>
                                                        <div class="lh-sm">
                                                            @if($boardKey === 'saya')
                                                                <span class="text-muted">Staf LPTI:</span> <strong class="text-dark">{{ $tk->assignee->name ?? '-' }}</strong>
                                                            @elseif($boardKey === 'masuk')
                                                                <span class="text-muted">Pemohon:</span> <strong class="text-dark">{{ $tk->requester->name ?? '-' }}</strong>{{ $tk->requester?->unit ? ' · ' . $tk->requester->unit : '' }}
                                                            @else
                                                                <strong class="text-dark">{{ $tk->requester->name ?? '-' }}</strong> <span class="text-muted">&rarr;</span> <strong class="text-dark">{{ $tk->assignee->name ?? '-' }}</strong>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    @if($tk->lampiran)
                                                        <div class="kb-meta-item">
                                                            <span class="kb-meta-icon"><i class="bi bi-paperclip" style="color: #046B26;"></i></span>
                                                            <a href="{{ route('permintaan-layanan.lampiran', $tk->id) }}" target="_blank" class="text-decoration-none fw-semibold" style="color: #046B26;">Lihat Lampiran</a>
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="kb-result-slot">
                                                    @if($tk->catatan_penyelesaian)
                                                        <div class="kb-result-box" style="margin-top: 9px; padding: 7px 9px; border-radius: 6px; background-color: #E8F5EC; border: 1px solid #bbf7d0; color: #034418; font-size: 0.74rem;">
                                                            <strong>Hasil:</strong> {{ $tk->catatan_penyelesaian }}
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="kb-card-footer">
                                                    <span class="text-muted d-inline-flex align-items-center gap-1" style="font-size: 0.71rem;">
                                                        <i class="bi bi-clock"></i>{{ $tk->created_at?->translatedFormat('d M, H:i') }}
                                                    </span>

                                                    @if($board['can_drag'])
                                                        <div class="kb-card-actions d-inline-flex gap-1">
                                                            @if($tk->status === 'Menunggu')
                                                                <button type="button" class="btn btn-sm text-white fw-semibold px-2.5 py-0.5 rounded-2 btn-kb-start"
                                                                        style="background-color: #046B26; border-color: #046B26; font-size: 0.72rem;"
                                                                        data-id="{{ $tk->id }}">
                                                                    <i class="bi bi-play-fill"></i> Mulai
                                                                </button>
                                                            @elseif($tk->status === 'Sedang Ditangani')
                                                                <button type="button" class="btn btn-sm text-white fw-semibold px-2.5 py-0.5 rounded-2 btn-kb-complete"
                                                                        style="background-color: #046B26; border-color: #046B26; font-size: 0.72rem;"
                                                                        data-id="{{ $tk->id }}" data-kode="{{ $tk->kode_tiket }}" data-judul="{{ $tk->judul }}">
                                                                    <i class="bi bi-check-lg"></i> Selesai
                                                                </button>
                                                            @elseif($tk->status === 'Selesai')
                                                                <span class="small fw-semibold" style="color: #046B26; font-size: 0.72rem;">
                                                                    <i class="bi bi-check2-all"></i> Tuntas
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="kb-empty">Belum ada tiket</div>
                                    @endforelse
                                </div>
                                <div class="kb-col-pager d-none"></div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- VIEW 2: TABEL RINGKAS -->
                <div class="view-section-table d-none">
                    <div class="table-responsive">
                        <table class="table pl-table align-middle">
                            <thead>
                                <tr>
                                    <th class="py-2.5 px-3" style="width: 135px; background-color: #046B26 !important; color: #fff !important;">Tiket &amp; Waktu</th>
                                    <th class="py-2.5 px-3" style="min-width: 240px; background-color: #046B26 !important; color: #fff !important;">Keluhan &amp; Lokasi</th>
                                    <th class="py-2.5 px-3" style="min-width: 185px; background-color: #046B26 !important; color: #fff !important;">{{ $board['person_role'] }}</th>
                                    <th class="py-2.5 text-center" style="width: 145px; background-color: #046B26 !important; color: #fff !important;">Status</th>
                                </tr>
                            </thead>
                            <tbody data-board-table="{{ $boardKey }}">
                                @forelse($board['tickets'] as $tk)
                                    <tr>
                                        <td class="px-3 text-nowrap">
                                            <div class="fw-bold font-monospace text-dark" style="font-size: 0.80rem;">{{ $tk->kode_tiket }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $tk->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                        </td>
                                        <td class="px-3">
                                            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                                <span class="pl-jenis-tag">{{ $tk->jenis_layanan }}</span>
                                                @if(in_array($tk->prioritas, ['Tinggi', 'Mendesak'], true))
                                                    <span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Tinggi</span>
                                                @elseif($tk->prioritas === 'Sedang')
                                                    <span class="badge rounded-2 fw-bold" style="background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; font-size: 0.67rem;">Sedang</span>
                                                @endif
                                            </div>
                                            <div class="fw-bold text-dark">{{ $tk->judul }}</div>
                                            @if($tk->lokasi)<div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ $tk->lokasi }}</div>@endif
                                            @if($tk->catatan_penyelesaian)
                                                <div class="kb-result-box mt-1"><strong>Hasil:</strong> {{ $tk->catatan_penyelesaian }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3">
                                            @if($boardKey === 'saya')
                                                <div class="fw-semibold text-dark">{{ $tk->assignee->name ?? '-' }}</div>
                                                <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->assignee->jabatan ?: 'LPTI' }}</div>
                                            @elseif($boardKey === 'masuk')
                                                <div class="fw-semibold text-dark">{{ $tk->requester->name ?? '-' }}</div>
                                                <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->requester->unit ?: '-' }}</div>
                                            @else
                                                <div class="fw-semibold text-dark">{{ $tk->requester->name ?? '-' }}</div>
                                                <div class="text-muted" style="font-size: 0.74rem;">Ke: {{ $tk->assignee->name ?? '-' }}</div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($tk->status === 'Menunggu')
                                                <span class="pl-status pl-status-wait">Menunggu</span>
                                            @elseif($tk->status === 'Sedang Ditangani')
                                                <span class="pl-status pl-status-active">Ditangani</span>
                                            @else
                                                <span class="pl-status pl-status-done">Selesai</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-5 text-muted">Belum ada data tiket layanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="pl-table-pager d-none" data-table-pager="{{ $boardKey }}"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Toast Notifikasi Auto-Save -->
<div class="kb-toast" id="kbSaveToast">
    <i class="bi bi-check-circle-fill"></i>
    <span id="kbSaveToastMsg">Tersimpan otomatis</span>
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
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Lokasi / Ruangan</label>
                        <input type="text" name="lokasi" class="form-control form-control-sm" placeholder="Contoh: Gedung B Lt. 2 Ruang BKAK">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold d-block">Level Prioritas <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-2" id="prioritasLevelGroup">
                            <label class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-2 border bg-white mb-0 flex-grow-1 justify-content-center" style="cursor: pointer; height: 32px; border-color: #046B26 !important; background-color: #E8F5EC !important;">
                                <input class="form-check-input m-0 prioritas-level-cb" type="checkbox" name="prioritas" value="Normal" checked style="cursor: pointer;">
                                <span class="small fw-semibold text-dark">Normal</span>
                            </label>
                            <label class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-2 border bg-white mb-0 flex-grow-1 justify-content-center" style="cursor: pointer; height: 32px; border-color: #cbd5e1 !important;">
                                <input class="form-check-input m-0 prioritas-level-cb" type="checkbox" name="prioritas" value="Sedang" style="cursor: pointer;">
                                <span class="small fw-semibold text-dark">Sedang</span>
                            </label>
                            <label class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-2 border bg-white mb-0 flex-grow-1 justify-content-center" style="cursor: pointer; height: 32px; border-color: #cbd5e1 !important;">
                                <input class="form-check-input m-0 prioritas-level-cb" type="checkbox" name="prioritas" value="Tinggi" style="cursor: pointer;">
                                <span class="small fw-semibold text-danger">Tinggi</span>
                            </label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold d-block">Warna Label Tiket (Opsional)</label>
                        <input type="hidden" name="warna_tiket" id="inputCreateWarnaTiket" value="#046B26">
                        <div class="d-flex flex-wrap align-items-center gap-2" id="createColorPalette">
                            @foreach(\App\Models\PermintaanLayanan::COLOR_PALETTE as $hex => $cName)
                                <button type="button"
                                        class="kb-color-swatch btn-create-color {{ $hex === '#046B26' ? 'is-selected' : '' }}"
                                        style="background-color: {{ $hex }}; width: 24px; height: 24px;"
                                        data-color="{{ $hex }}"
                                        title="{{ $cName }}"></button>
                            @endforeach
                            <span class="small text-muted ms-1" id="createColorNameLabel">Hijau UIS</span>
                        </div>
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

<!-- Modal Selesaikan Layanan (AJAX Zero-Refresh) -->
<div class="modal fade" id="modalCompleteLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formCompleteLayanan" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-check2-circle me-2"></i>Selesaikan Layanan: <span id="completeKodeLabel"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="fw-bold text-dark mb-3 small" id="completeJudulLabel"></div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Catatan Hasil Penanganan <span class="text-danger">*</span></label>
                    <textarea id="inputCompleteCatatan" name="catatan_penyelesaian" class="form-control form-control-sm" rows="3" placeholder="Contoh: Head printer dibersihkan dan cartridge diganti, sudah tes cetak normal." required></textarea>
                </div>

                <div>
                    <label class="form-label small fw-bold">Durasi Penanganan (Menit, Opsional)</label>
                    <div class="d-flex flex-wrap gap-1.5 mb-2">
                        @foreach([15 => '15 mnt', 30 => '30 mnt', 45 => '45 mnt', 60 => '1 jam', 90 => '1,5 jam', 120 => '2 jam'] as $m => $lbl)
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 px-2 py-0.5 btn-pl-preset" data-menit="{{ $m }}" style="font-size: 0.74rem;">{{ $lbl }}</button>
                        @endforeach
                    </div>
                    <input type="number" name="durasi_menit" id="inputCompleteDurasi" class="form-control form-control-sm" min="5" max="720" placeholder="Kosongkan untuk pakai durasi timer otomatis (min. 15 menit)">
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="btnSubmitComplete" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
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
    const toastEl = document.getElementById('kbSaveToast');
    const toastMsgEl = document.getElementById('kbSaveToastMsg');
    let toastTimer = null;

    function showToast(msg, isError = false) {
        if (!toastEl || !toastMsgEl) return;
        toastMsgEl.textContent = msg;
        toastEl.classList.toggle('is-error', isError);
        toastEl.style.display = 'flex';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toastEl.style.display = 'none'; }, 3200);
    }

    function escHtml(str) {
        return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    // 0. Level Prioritas Checkbox (Single-Select: Normal / Sedang / Tinggi)
    const prioBoxes = document.querySelectorAll('.prioritas-level-cb');
    function syncPrioritasStyles() {
        prioBoxes.forEach(cb => {
            const lbl = cb.closest('label');
            if (!lbl) return;
            if (cb.checked) {
                if (cb.value === 'Tinggi') {
                    lbl.style.borderColor = '#dc2626';
                    lbl.style.backgroundColor = '#fef2f2';
                } else if (cb.value === 'Sedang') {
                    lbl.style.borderColor = '#eab308';
                    lbl.style.backgroundColor = '#FEF9C3';
                } else {
                    lbl.style.borderColor = '#046B26';
                    lbl.style.backgroundColor = '#E8F5EC';
                }
            } else {
                lbl.style.borderColor = '#cbd5e1';
                lbl.style.backgroundColor = '#ffffff';
            }
        });
    }
    prioBoxes.forEach(cb => {
        cb.addEventListener('change', function () {
            if (this.checked) {
                prioBoxes.forEach(other => { if (other !== this) other.checked = false; });
            } else {
                // Pastikan selalu ada 1 level terpilih (fallback ke Normal)
                const anyChecked = Array.from(prioBoxes).some(c => c.checked);
                if (!anyChecked) {
                    const normalCb = document.querySelector('.prioritas-level-cb[value="Normal"]');
                    if (normalCb) normalCb.checked = true;
                }
            }
            syncPrioritasStyles();
        });
    });
    syncPrioritasStyles();

    // 0b. Custom Color Picker di Modal Buat Permintaan
    const createColorInput = document.getElementById('inputCreateWarnaTiket');
    const createColorNameEl = document.getElementById('createColorNameLabel');
    document.querySelectorAll('.btn-create-color').forEach(btn => {
        btn.addEventListener('click', function () {
            const hex = this.getAttribute('data-color');
            if (createColorInput) createColorInput.value = hex;
            if (createColorNameEl) createColorNameEl.textContent = this.getAttribute('title') || hex;
            document.querySelectorAll('.btn-create-color').forEach(b => b.classList.toggle('is-selected', b === this));
        });
    });

    // 0c. Custom Color Picker Langsung di Kartu Kanban (Auto-Save Tanpa Refresh)
    document.addEventListener('click', function (e) {
        const swatch = e.target.closest('.btn-kb-set-color');
        if (!swatch) return;
        e.preventDefault();
        e.stopPropagation();

        const ticketId = swatch.getAttribute('data-ticket-id');
        const hex = swatch.getAttribute('data-color');
        const card = swatch.closest('.kb-card');
        if (!card || !ticketId || !hex) return;

        const cover = card.querySelector('.kb-card-cover');
        const avatar = card.querySelector('.kb-avatar-mini');
        if (cover) cover.style.backgroundColor = hex;
        if (avatar) avatar.style.backgroundColor = hex;
        card.setAttribute('data-color', hex);
        card.querySelectorAll('.btn-kb-set-color').forEach(b => b.classList.toggle('is-selected', b === swatch));

        isMutating = true;
        fetch(`{{ url('permintaan-layanan') }}/${ticketId}/color`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ warna_tiket: hex })
        })
        .then(r => r.json())
        .then(res => {
            isMutating = false;
            lastFeedHash = '';
            if (res.success) showToast(res.message || 'Warna tiket disimpan.');
            else showToast(res.message || 'Gagal mengubah warna tiket.', true);
        })
        .catch(() => { isMutating = false; showToast('Gagal menyimpan warna tiket.', true); });
    });

    // 1. Switcher Kanban | Tabel
    document.querySelectorAll('.pl-view-switch button[data-view-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const mode = this.getAttribute('data-view-mode');
            document.querySelectorAll('.pl-view-switch button').forEach(b => b.classList.toggle('is-active', b === this));
            document.querySelectorAll('.view-section-kanban').forEach(el => el.classList.toggle('d-none', mode !== 'kanban'));
            document.querySelectorAll('.view-section-table').forEach(el => el.classList.toggle('d-none', mode !== 'table'));
        });
    });

    // 2. Refresh column counts, empty placeholders & 10-card pagination per column
    const KB_PER_PAGE = 10;
    const kbColPage = {};
    const plTablePage = {};

    function syncBoardState(boardEl) {
        if (!boardEl) return;
        const boardKey = boardEl.getAttribute('data-board-key') || 'default';

        boardEl.querySelectorAll('.kb-col').forEach(col => {
            const statusKey = col.getAttribute('data-status') || '';
            const pageKey = `${boardKey}::${statusKey}`;
            const dz = col.querySelector('.kb-dropzone');
            const cards = Array.from(dz.querySelectorAll('.kb-card'));
            const countEl = col.querySelector('.kb-col-count');
            const pagerEl = col.querySelector('.kb-col-pager');

            if (countEl) countEl.textContent = cards.length;

            let emptyEl = dz.querySelector('.kb-empty');
            if (cards.length === 0) {
                if (!emptyEl) {
                    emptyEl = document.createElement('div');
                    emptyEl.className = 'kb-empty';
                    emptyEl.textContent = 'Belum ada tiket';
                    dz.appendChild(emptyEl);
                }
            } else if (emptyEl) {
                emptyEl.remove();
            }

            const total = cards.length;
            const totalPages = Math.max(1, Math.ceil(total / KB_PER_PAGE));
            let page = kbColPage[pageKey] || 1;
            if (page > totalPages) page = totalPages;
            if (page < 1) page = 1;
            kbColPage[pageKey] = page;

            const startIdx = (page - 1) * KB_PER_PAGE;
            const endIdx = startIdx + KB_PER_PAGE;
            cards.forEach((c, idx) => {
                c.classList.toggle('d-none', idx < startIdx || idx >= endIdx);
            });

            if (pagerEl) {
                if (total > KB_PER_PAGE) {
                    const showFrom = startIdx + 1;
                    const showTo = Math.min(endIdx, total);
                    pagerEl.classList.remove('d-none');
                    pagerEl.innerHTML = `
                        <span>${showFrom}-${showTo} dari <strong>${total}</strong></span>
                        <div class="d-inline-flex align-items-center gap-1">
                            <button type="button" class="kb-pager-btn btn-kb-page" data-board="${boardKey}" data-status="${statusKey}" data-dir="-1" ${page <= 1 ? 'disabled' : ''} title="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></button>
                            <span class="px-1 fw-semibold text-dark">${page}/${totalPages}</span>
                            <button type="button" class="kb-pager-btn btn-kb-page" data-board="${boardKey}" data-status="${statusKey}" data-dir="1" ${page >= totalPages ? 'disabled' : ''} title="Halaman berikutnya"><i class="bi bi-chevron-right"></i></button>
                        </div>`;
                } else {
                    pagerEl.classList.add('d-none');
                    pagerEl.innerHTML = '';
                }
            }
        });
    }

    function syncTablePagination(boardKey) {
        const tbody = document.querySelector(`tbody[data-board-table="${boardKey}"]`);
        const pagerEl = document.querySelector(`.pl-table-pager[data-table-pager="${boardKey}"]`);
        if (!tbody) return;

        const rows = Array.from(tbody.querySelectorAll('tr')).filter(tr => !tr.querySelector('td[colspan]'));
        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / KB_PER_PAGE));
        let page = plTablePage[boardKey] || 1;
        if (page > totalPages) page = totalPages;
        if (page < 1) page = 1;
        plTablePage[boardKey] = page;

        const startIdx = (page - 1) * KB_PER_PAGE;
        const endIdx = startIdx + KB_PER_PAGE;
        rows.forEach((tr, idx) => {
            tr.classList.toggle('d-none', idx < startIdx || idx >= endIdx);
        });

        if (pagerEl) {
            if (total > KB_PER_PAGE) {
                const showFrom = startIdx + 1;
                const showTo = Math.min(endIdx, total);
                pagerEl.classList.remove('d-none');
                pagerEl.innerHTML = `
                    <span>Menampilkan ${showFrom}-${showTo} dari <strong>${total}</strong> tiket</span>
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <button type="button" class="kb-pager-btn btn-tbl-page" data-board="${boardKey}" data-dir="-1" ${page <= 1 ? 'disabled' : ''}>Sebelumnya</button>
                        <span class="px-1 fw-semibold text-dark">Hal ${page} / ${totalPages}</span>
                        <button type="button" class="kb-pager-btn btn-tbl-page" data-board="${boardKey}" data-dir="1" ${page >= totalPages ? 'disabled' : ''}>Berikutnya</button>
                    </div>`;
            } else {
                pagerEl.classList.add('d-none');
                pagerEl.innerHTML = '';
            }
        }
    }

    document.addEventListener('click', function (e) {
        const kbBtn = e.target.closest('.btn-kb-page');
        if (kbBtn) {
            const bKey = kbBtn.getAttribute('data-board');
            const stKey = kbBtn.getAttribute('data-status');
            const dir = parseInt(kbBtn.getAttribute('data-dir') || '0', 10);
            const pKey = `${bKey}::${stKey}`;
            kbColPage[pKey] = (kbColPage[pKey] || 1) + dir;
            const boardEl = document.querySelector(`.kb-board[data-board-key="${bKey}"]`);
            if (boardEl) syncBoardState(boardEl);
            return;
        }
        const tblBtn = e.target.closest('.btn-tbl-page');
        if (tblBtn) {
            const bKey = tblBtn.getAttribute('data-board');
            const dir = parseInt(tblBtn.getAttribute('data-dir') || '0', 10);
            plTablePage[bKey] = (plTablePage[bKey] || 1) + dir;
            syncTablePagination(bKey);
        }
    });

    // Inisialisasi pagination 10 kartu/baris saat halaman dimuat
    document.querySelectorAll('.kb-board').forEach(b => syncBoardState(b));
    document.querySelectorAll('tbody[data-board-table]').forEach(tb => syncTablePagination(tb.getAttribute('data-board-table')));

    function updateCardActionButtons(card, newStatus) {
        card.setAttribute('data-status', newStatus);
        const actionsEl = card.querySelector('.kb-card-actions');
        if (!actionsEl) return;
        const id = card.getAttribute('data-ticket-id');
        const kode = escHtml(card.getAttribute('data-kode'));
        const judul = escHtml(card.getAttribute('data-judul'));

        if (newStatus === 'Menunggu') {
            actionsEl.innerHTML = `<button type="button" class="btn btn-sm text-white fw-semibold px-2 py-0.5 rounded-2 btn-kb-start" style="background-color:#046B26;border-color:#046B26;font-size:0.72rem;" data-id="${id}"><i class="bi bi-play-fill"></i> Mulai</button>`;
        } else if (newStatus === 'Sedang Ditangani') {
            actionsEl.innerHTML = `<button type="button" class="btn btn-sm text-white fw-semibold px-2 py-0.5 rounded-2 btn-kb-complete" style="background-color:#046B26;border-color:#046B26;font-size:0.72rem;" data-id="${id}" data-kode="${kode}" data-judul="${judul}"><i class="bi bi-check-lg"></i> Selesai</button>`;
        } else {
            actionsEl.innerHTML = `<span class="small fw-semibold" style="color:#046B26;font-size:0.72rem;"><i class="bi bi-check2-all"></i> Tuntas</span>`;
        }
    }

    // 3. AJAX Move without Refresh
    function performMoveCard(card, targetDropzone, targetStatus) {
        const boardEl = card.closest('.kb-board');
        const origDropzone = card.parentElement;
        const origStatus = card.getAttribute('data-status');
        const ticketId = card.getAttribute('data-ticket-id');

        if (origStatus === targetStatus) return;

        // Optimistic UI move
        targetDropzone.prepend(card);
        updateCardActionButtons(card, targetStatus);
        syncBoardState(boardEl);

        isMutating = true;
        fetch(`{{ url('permintaan-layanan') }}/${ticketId}/move`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ status: targetStatus })
        })
        .then(r => r.json())
        .then(res => {
            isMutating = false;
            if (res.success) {
                lastFeedHash = '';
                showToast(res.message || 'Status tiket tersimpan otomatis.');
            } else {
                origDropzone.prepend(card);
                updateCardActionButtons(card, origStatus);
                syncBoardState(boardEl);
                showToast(res.message || 'Gagal memindahkan tiket.', true);
            }
        })
        .catch(() => {
            isMutating = false;
            origDropzone.prepend(card);
            updateCardActionButtons(card, origStatus);
            syncBoardState(boardEl);
            showToast('Terjadi kesalahan jaringan saat menyimpan status.', true);
        });
    }

    // 4. Modal Selesaikan (AJAX Zero-Refresh)
    const completeModalEl = document.getElementById('modalCompleteLayanan');
    const completeForm = document.getElementById('formCompleteLayanan');
    const completeKode = document.getElementById('completeKodeLabel');
    const completeJudul = document.getElementById('completeJudulLabel');
    const inputCatatan = document.getElementById('inputCompleteCatatan');
    const inputDurasi = document.getElementById('inputCompleteDurasi');
    const btnSubmitComplete = document.getElementById('btnSubmitComplete');
    let pendingCompleteCard = null;
    let pendingCompleteDropzone = null;

    function openCompleteModal(card, targetDropzone) {
        pendingCompleteCard = card;
        pendingCompleteDropzone = targetDropzone;
        if (completeKode) completeKode.textContent = card.getAttribute('data-kode') || '';
        if (completeJudul) completeJudul.textContent = card.getAttribute('data-judul') || '';
        if (inputCatatan) inputCatatan.value = '';
        if (inputDurasi) inputDurasi.value = '';
        bootstrap.Modal.getOrCreateInstance(completeModalEl).show();
    }

    if (completeForm) {
        completeForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!pendingCompleteCard) return;
            const ticketId = pendingCompleteCard.getAttribute('data-ticket-id');
            const catatan = (inputCatatan?.value || '').trim();
            const durasiMenit = parseInt(inputDurasi?.value || '0', 10) || null;
            if (!catatan) return;

            const origHtml = btnSubmitComplete.innerHTML;
            btnSubmitComplete.disabled = true;
            btnSubmitComplete.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

            isMutating = true;
            fetch(`{{ url('permintaan-layanan') }}/${ticketId}/complete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    catatan_penyelesaian: catatan,
                    durasi_menit: durasiMenit
                })
            })
            .then(r => r.json())
            .then(res => {
                isMutating = false;
                btnSubmitComplete.disabled = false;
                btnSubmitComplete.innerHTML = origHtml;
                if (res.success) {
                    lastFeedHash = '';
                    const boardEl = pendingCompleteCard.closest('.kb-board');
                    const doneDz = pendingCompleteDropzone || boardEl.querySelector('.kb-dropzone[data-status="Selesai"]');
                    if (doneDz) doneDz.prepend(pendingCompleteCard);
                    updateCardActionButtons(pendingCompleteCard, 'Selesai');
                    const slot = pendingCompleteCard.querySelector('.kb-result-slot');
                    if (slot) {
                        slot.innerHTML = `<div class="kb-result-box" style="margin-top:9px;padding:7px 9px;border-radius:6px;background-color:#E8F5EC;border:1px solid #bbf7d0;color:#034418;font-size:0.74rem;"><strong>Hasil:</strong> ${escHtml(res.catatan_penyelesaian || catatan)}</div>`;
                    }
                    syncBoardState(boardEl);
                    bootstrap.Modal.getInstance(completeModalEl)?.hide();
                    showToast(res.message || 'Tiket selesai & tersimpan otomatis.');
                    pendingCompleteCard = null;
                    pendingCompleteDropzone = null;
                } else {
                    showToast(res.message || 'Gagal menyelesaikan tiket.', true);
                }
            })
            .catch(() => {
                isMutating = false;
                btnSubmitComplete.disabled = false;
                btnSubmitComplete.innerHTML = origHtml;
                showToast('Terjadi kesalahan jaringan.', true);
            });
        });
    }

    document.querySelectorAll('.btn-pl-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (inputDurasi) inputDurasi.value = this.getAttribute('data-menit');
        });
    });

    // 5. HTML5 Drag & Drop Events (Hanya untuk papan dengan data-can-drag="1")
    let draggedCard = null;

    document.querySelectorAll('.kb-board[data-can-drag="1"]').forEach(boardEl => {
        boardEl.addEventListener('dragstart', function (e) {
            const card = e.target.closest('.kb-card.is-draggable');
            if (!card) return;
            draggedCard = card;
            card.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', card.getAttribute('data-ticket-id') || '');
        });

        boardEl.addEventListener('dragend', function () {
            if (draggedCard) draggedCard.classList.remove('is-dragging');
            draggedCard = null;
            boardEl.querySelectorAll('.kb-dropzone').forEach(dz => dz.classList.remove('is-drag-over'));
        });

        boardEl.querySelectorAll('.kb-dropzone').forEach(dz => {
            dz.addEventListener('dragover', function (e) {
                if (!draggedCard) return;
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                this.classList.add('is-drag-over');
            });

            dz.addEventListener('dragleave', function () {
                this.classList.remove('is-drag-over');
            });

            dz.addEventListener('drop', function (e) {
                e.preventDefault();
                this.classList.remove('is-drag-over');
                if (!draggedCard) return;

                const targetStatus = this.getAttribute('data-status');
                const origStatus = draggedCard.getAttribute('data-status');
                if (targetStatus === origStatus) return;

                if (targetStatus === 'Selesai') {
                    openCompleteModal(draggedCard, this);
                } else {
                    performMoveCard(draggedCard, this, targetStatus);
                }
            });
        });

        // Delegate tombol cepat Mulai / Selesai (ramah HP/Mobile, juga tanpa refresh!)
        boardEl.addEventListener('click', function (e) {
            const btnStart = e.target.closest('.btn-kb-start');
            if (btnStart) {
                const card = btnStart.closest('.kb-card');
                const activeDz = boardEl.querySelector('.kb-dropzone[data-status="Sedang Ditangani"]');
                if (card && activeDz) performMoveCard(card, activeDz, 'Sedang Ditangani');
                return;
            }
            const btnDone = e.target.closest('.btn-kb-complete');
            if (btnDone) {
                const card = btnDone.closest('.kb-card');
                const doneDz = boardEl.querySelector('.kb-dropzone[data-status="Selesai"]');
                if (card) openCompleteModal(card, doneDz);
            }
        });
    });
    const colorPalette = @json(\App\Models\PermintaanLayanan::COLOR_PALETTE);
    const feedUrl = "{{ route('permintaan-layanan.feed') }}";
    let isMutating = false;
    let lastFeedHash = '';
    const knownIncomingIds = new Set(
        Array.from(document.querySelectorAll('.kb-board[data-board-key="masuk"] .kb-card'))
            .map(el => Number(el.getAttribute('data-ticket-id')))
            .filter(Boolean)
    );

    function getInitials(name) {
        const clean = String(name || '').split(',')[0].trim();
        const parts = clean.split(/\s+/).filter(Boolean);
        const init = ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase();
        return init || 'ST';
    }

    function renderCardHtml(tk, boardKey, canDrag) {
        const cardColor = tk.warna_tiket || '#046B26';
        const personName = boardKey === 'saya' ? tk.assignee_name : tk.requester_name;
        const pInit = getInitials(personName);

        let prioHtml = '';
        if (tk.prioritas === 'Tinggi' || tk.prioritas === 'Mendesak') {
            prioHtml = `<span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Tinggi</span>`;
        } else if (tk.prioritas === 'Sedang') {
            prioHtml = `<span class="badge rounded-2 fw-bold" style="background-color:#FEF9C3;color:#854d0e;border:1px solid #fde047;font-size:0.67rem;">Sedang</span>`;
        }

        let paletteHtml = '';
        if (canDrag) {
            const swatches = Object.entries(colorPalette).map(([hex, cName]) => {
                const selected = hex.toLowerCase() === cardColor.toLowerCase() ? 'is-selected' : '';
                return `<button type="button" class="kb-color-swatch btn-kb-set-color ${selected}" style="background-color:${hex};" data-ticket-id="${tk.id}" data-color="${hex}" title="${escHtml(cName)}"></button>`;
            }).join('');
            paletteHtml = `
                <div class="dropdown">
                    <button type="button" class="btn btn-link btn-sm p-0 text-muted" data-bs-toggle="dropdown" aria-expanded="false" title="Ubah warna label tiket" style="line-height:1;">
                        <i class="bi bi-palette" style="font-size:0.80rem;"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-2 shadow-sm border" style="min-width:175px;">
                        <div class="small fw-bold text-muted mb-1.5 px-1" style="font-size:0.68rem;">WARNA TIKET</div>
                        <div class="d-flex flex-wrap gap-1.5 px-1">${swatches}</div>
                    </div>
                </div>
                <i class="bi bi-grip-vertical text-muted" title="Seret untuk pindahkan status" style="font-size:0.85rem;"></i>`;
        }

        let personHtml = '';
        if (boardKey === 'saya') {
            personHtml = `<span class="text-muted">Staf LPTI:</span> <strong class="text-dark">${escHtml(tk.assignee_name)}</strong>`;
        } else if (boardKey === 'masuk') {
            const unitSuffix = tk.requester_unit ? ` · ${escHtml(tk.requester_unit)}` : '';
            personHtml = `<span class="text-muted">Pemohon:</span> <strong class="text-dark">${escHtml(tk.requester_name)}</strong>${unitSuffix}`;
        } else {
            personHtml = `<strong class="text-dark">${escHtml(tk.requester_name)}</strong> <span class="text-muted">&rarr;</span> <strong class="text-dark">${escHtml(tk.assignee_name)}</strong>`;
        }

        let actionHtml = '';
        if (canDrag) {
            if (tk.status === 'Menunggu') {
                actionHtml = `<button type="button" class="btn btn-sm text-white fw-semibold px-2.5 py-0.5 rounded-2 btn-kb-start" style="background-color:#046B26;border-color:#046B26;font-size:0.72rem;" data-id="${tk.id}"><i class="bi bi-play-fill"></i> Mulai</button>`;
            } else if (tk.status === 'Sedang Ditangani') {
                actionHtml = `<button type="button" class="btn btn-sm text-white fw-semibold px-2.5 py-0.5 rounded-2 btn-kb-complete" style="background-color:#046B26;border-color:#046B26;font-size:0.72rem;" data-id="${tk.id}" data-kode="${escHtml(tk.kode_tiket)}" data-judul="${escHtml(tk.judul)}"><i class="bi bi-check-lg"></i> Selesai</button>`;
            } else {
                actionHtml = `<span class="small fw-semibold" style="color:#046B26;font-size:0.72rem;"><i class="bi bi-check2-all"></i> Tuntas</span>`;
            }
        }

        return `
            <div class="kb-card ${canDrag ? 'is-draggable' : ''}" draggable="${canDrag ? 'true' : 'false'}"
                 data-ticket-id="${tk.id}" data-kode="${escHtml(tk.kode_tiket)}" data-judul="${escHtml(tk.judul)}"
                 data-status="${escHtml(tk.status)}" data-color="${escHtml(cardColor)}">
                <div class="kb-card-cover" style="background-color:${escHtml(cardColor)};"></div>
                <div class="kb-card-body">
                    <div class="kb-card-top">
                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                            <span class="kb-code">${escHtml(tk.kode_tiket)}</span>
                            <span class="pl-jenis-tag">${escHtml(tk.jenis_layanan)}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                            ${prioHtml}
                            ${paletteHtml}
                        </div>
                    </div>
                    <div class="kb-title">${escHtml(tk.judul)}</div>
                    ${tk.deskripsi_short ? `<div class="kb-desc-note">${escHtml(tk.deskripsi_short)}</div>` : ''}
                    <div class="kb-meta-list">
                        ${tk.lokasi ? `<div class="kb-meta-item"><span class="kb-meta-icon"><i class="bi bi-geo-alt-fill"></i></span><span>${escHtml(tk.lokasi)}</span></div>` : ''}
                        <div class="kb-meta-item">
                            <span class="kb-avatar-mini" style="background-color:${escHtml(cardColor)};">${escHtml(pInit)}</span>
                            <div class="lh-sm">${personHtml}</div>
                        </div>
                        ${tk.lampiran_url ? `<div class="kb-meta-item"><span class="kb-meta-icon"><i class="bi bi-paperclip" style="color:#046B26;"></i></span><a href="${escHtml(tk.lampiran_url)}" target="_blank" class="text-decoration-none fw-semibold" style="color:#046B26;">Lihat Lampiran</a></div>` : ''}
                    </div>
                    <div class="kb-result-slot">
                        ${tk.catatan_penyelesaian ? `<div class="kb-result-box" style="margin-top:9px;padding:7px 9px;border-radius:6px;background-color:#E8F5EC;border:1px solid #bbf7d0;color:#034418;font-size:0.74rem;"><strong>Hasil:</strong> ${escHtml(tk.catatan_penyelesaian)}</div>` : ''}
                    </div>
                    <div class="kb-card-footer">
                        <span class="text-muted d-inline-flex align-items-center gap-1" style="font-size:0.71rem;">
                            <i class="bi bi-clock"></i>${escHtml(tk.created_short)}
                        </span>
                        ${canDrag ? `<div class="kb-card-actions d-inline-flex gap-1">${actionHtml}</div>` : ''}
                    </div>
                </div>
            </div>`;
    }

    function renderTableRowHtml(tk, boardKey) {
        let prioHtml = '';
        if (tk.prioritas === 'Tinggi' || tk.prioritas === 'Mendesak') {
            prioHtml = `<span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Tinggi</span>`;
        } else if (tk.prioritas === 'Sedang') {
            prioHtml = `<span class="badge rounded-2 fw-bold" style="background-color:#FEF9C3;color:#854d0e;border:1px solid #fde047;font-size:0.67rem;">Sedang</span>`;
        }

        let personCol = '';
        if (boardKey === 'saya') {
            personCol = `<div class="fw-semibold text-dark">${escHtml(tk.assignee_name)}</div><div class="text-muted" style="font-size:0.74rem;">${escHtml(tk.assignee_jabatan || 'LPTI')}</div>`;
        } else if (boardKey === 'masuk') {
            personCol = `<div class="fw-semibold text-dark">${escHtml(tk.requester_name)}</div><div class="text-muted" style="font-size:0.74rem;">${escHtml(tk.requester_unit || '-')}</div>`;
        } else {
            personCol = `<div class="fw-semibold text-dark">${escHtml(tk.requester_name)}</div><div class="text-muted" style="font-size:0.74rem;">Ke: ${escHtml(tk.assignee_name)}</div>`;
        }

        let statusBadge = `<span class="pl-status pl-status-done">Selesai</span>`;
        if (tk.status === 'Menunggu') statusBadge = `<span class="pl-status pl-status-wait">Menunggu</span>`;
        else if (tk.status === 'Sedang Ditangani') statusBadge = `<span class="pl-status pl-status-active">Ditangani</span>`;

        return `
            <tr>
                <td class="px-3 text-nowrap">
                    <div class="fw-bold font-monospace text-dark" style="font-size:0.80rem;">${escHtml(tk.kode_tiket)}</div>
                    <div class="text-muted" style="font-size:0.72rem;">${escHtml(tk.created_full)}</div>
                </td>
                <td class="px-3">
                    <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                        <span class="pl-jenis-tag">${escHtml(tk.jenis_layanan)}</span>
                        ${prioHtml}
                    </div>
                    <div class="fw-bold text-dark">${escHtml(tk.judul)}</div>
                    ${tk.lokasi ? `<div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>${escHtml(tk.lokasi)}</div>` : ''}
                    ${tk.catatan_penyelesaian ? `<div class="kb-result-box mt-1" style="padding:6px 9px;border-radius:6px;background-color:#E8F5EC;border:1px solid #bbf7d0;color:#034418;font-size:0.74rem;"><strong>Hasil:</strong> ${escHtml(tk.catatan_penyelesaian)}</div>` : ''}
                </td>
                <td class="px-3">${personCol}</td>
                <td class="text-center">${statusBadge}</td>
            </tr>`;
    }

    function applyBoardFeed(boardKey, tickets) {
        const boardEl = document.querySelector(`.kb-board[data-board-key="${boardKey}"]`);
        if (boardEl) {
            const canDrag = boardEl.getAttribute('data-can-drag') === '1';
            ['Menunggu', 'Sedang Ditangani', 'Selesai'].forEach(st => {
                const dz = boardEl.querySelector(`.kb-dropzone[data-status="${st}"]`);
                if (!dz) return;
                const colItems = tickets.filter(t => t.status === st);
                dz.innerHTML = colItems.length > 0
                    ? colItems.map(t => renderCardHtml(t, boardKey, canDrag)).join('')
                    : '<div class="kb-empty">Belum ada tiket</div>';
            });
            syncBoardState(boardEl);
        }

        const tbody = document.querySelector(`tbody[data-board-table="${boardKey}"]`);
        if (tbody) {
            tbody.innerHTML = tickets.length > 0
                ? tickets.map(t => renderTableRowHtml(t, boardKey)).join('')
                : '<tr><td colspan="4" class="text-center py-5 text-muted">Belum ada data tiket layanan.</td></tr>';
            syncTablePagination(boardKey);
        }
    }

    function pollPermintaanFeed() {
        if (document.hidden || draggedCard !== null || isMutating) return;
        if (document.querySelector('.modal.show, .kb-board .dropdown-menu.show')) return;

        const url = lastFeedHash ? `${feedUrl}?hash=${encodeURIComponent(lastFeedHash)}` : feedUrl;
        fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.ok ? r.json() : null)
        .then(res => {
            if (!res) return;
            if (res.hash) lastFeedHash = res.hash;
            if (!res.changed || !res.boards) return;

            // Cek apakah ada tiket panggilan masuk baru untuk staf LPTI
            if (Array.isArray(res.boards.masuk)) {
                const brandNew = res.boards.masuk.filter(t => !knownIncomingIds.has(Number(t.id)));
                res.boards.masuk.forEach(t => knownIncomingIds.add(Number(t.id)));
                if (brandNew.length > 0) {
                    const first = brandNew[0];
                    showToast(`Panggilan baru masuk: ${first.kode_tiket} (${first.judul})`);
                    if (typeof window.refreshNotifications === 'function') {
                        window.refreshNotifications(false);
                    }
                }
            }

            Object.entries(res.boards).forEach(([bKey, list]) => {
                applyBoardFeed(bKey, list || []);
            });

            // Perbarui badge hitungan di header tab
            const badgeMasuk = document.getElementById('badgeTabMasuk');
            if (badgeMasuk && Array.isArray(res.boards.masuk)) {
                if (res.pending_incoming_count > 0) {
                    badgeMasuk.innerHTML = `<span class="badge rounded-pill ms-1" style="background-color:#FED802;color:#034418;font-size:0.70rem;">${res.pending_incoming_count}</span>`;
                } else {
                    badgeMasuk.innerHTML = `<span class="text-muted fw-normal">(${res.boards.masuk.length})</span>`;
                }
            }
            const badgeSaya = document.getElementById('badgeTabSaya');
            if (badgeSaya && Array.isArray(res.boards.saya)) {
                badgeSaya.textContent = `(${res.boards.saya.length})`;
            }
            const badgeSemua = document.getElementById('badgeTabSemua');
            if (badgeSemua && Array.isArray(res.boards.semua)) {
                badgeSemua.textContent = `(${res.boards.semua.length})`;
            }
        })
        .catch(() => {});
    }

    // Jalankan sinkronisasi otomatis setiap 4 detik & saat tab browser kembali aktif
    setInterval(pollPermintaanFeed, 4000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) pollPermintaanFeed();
    });
});
</script>
@endpush
