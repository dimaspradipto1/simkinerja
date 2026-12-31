@extends('layouts.dashboard.template')

@section('content')
<style>
    .ps-page-wrap {
        padding-top: 4px;
    }
    .ps-page-title {
        font-size: 1.35rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 4px 0;
        line-height: 1.25;
    }
    .ps-breadcrumb {
        font-size: 0.8rem;
        color: #64748b;
        margin: 0;
    }
    .ps-breadcrumb a {
        color: #475569;
        text-decoration: none;
    }
    .ps-breadcrumb a:hover {
        color: #046B26;
    }
    .ps-btn-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #334155;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        text-decoration: none;
        transition: border-color 0.15s ease, color 0.15s ease, background-color 0.15s ease;
    }
    .ps-btn-back:hover {
        border-color: #046B26;
        color: #046B26;
        background-color: #f8fbf9;
    }

    /* Main unified architectural card */
    .ps-detail-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .ps-profile-header {
        padding: 20px 24px;
        background-color: #ffffff;
    }
    .ps-avatar {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background-color: #046B26;
        color: #ffffff;
        font-size: 0.95rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .ps-staff-name {
        font-size: 1.06rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.01em;
        line-height: 1.3;
        margin: 0;
    }
    .ps-staff-meta {
        font-size: 0.81rem;
        color: #64748b;
        margin-top: 2px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .ps-staff-meta-role {
        color: #046B26;
        font-weight: 600;
    }

    /* Toolbar buttons */
    .ps-btn-control {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 14px;
        font-size: 0.82rem;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.15s ease;
    }
    .ps-btn-neutral {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .ps-btn-neutral:hover {
        border-color: #94a3b8;
        background-color: #f8fafc;
        color: #0f172a;
    }
    .ps-btn-primary {
        background-color: #046B26;
        border: 1px solid #046B26;
        color: #ffffff;
    }
    .ps-btn-primary:hover:not(:disabled) {
        background-color: #03541e;
        border-color: #03541e;
        color: #ffffff;
    }
    .ps-btn-primary:disabled {
        background-color: #94a3b8;
        border-color: #94a3b8;
        color: #ffffff;
        opacity: 0.72;
        cursor: not-allowed;
    }

    /* Executive KPI Strip */
    .ps-kpi-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        background-color: #f8fafc;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    .ps-kpi-item {
        padding: 12px 24px;
        border-right: 1px solid #e2e8f0;
    }
    .ps-kpi-item:last-child {
        border-right: none;
    }
    .ps-kpi-label {
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 3px;
    }
    .ps-kpi-value {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
        line-height: 1.25;
    }
    .ps-kpi-value.is-green { color: #046B26; }
    .ps-kpi-value.is-amber { color: #b45309; }

    /* Clean horizontal-ruled table */
    #tableCatatanKegiatan {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }
    #tableCatatanKegiatan thead th {
        background-color: #046B26 !important;
        color: #ffffff !important;
        font-size: 0.72rem !important;
        font-weight: 600 !important;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 11px 14px !important;
        border: none !important;
        border-bottom: 1px solid #03541e !important;
        vertical-align: middle;
    }
    #tableCatatanKegiatan tbody tr.date-group-header-row td {
        background-color: #f8fafc !important;
        border: none !important;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 9px 18px !important;
    }
    #tableCatatanKegiatan tbody tr.task-row td {
        background-color: #ffffff;
        border: none !important;
        border-bottom: 1px solid #eef2f6 !important;
        padding: 14px 14px !important;
        vertical-align: middle;
        transition: background-color 0.12s ease;
    }
    #tableCatatanKegiatan tbody tr.task-row:hover td {
        background-color: #f8fbf9 !important;
    }
    #tableCatatanKegiatan tbody tr.task-row:last-child td {
        border-bottom: none !important;
    }

    /* Refined tags & status chips (architectural 6px radius, no bubbly pills) */
    .ps-type-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        font-size: 0.75rem;
        font-weight: 500;
        color: #334155;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        white-space: nowrap;
    }
    .ps-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        font-size: 0.74rem;
        font-weight: 600;
        border-radius: 6px;
        white-space: nowrap;
    }
    .ps-status-approved { background-color: #ecfdf5; color: #046B26; border: 1px solid #bbf7d0; }
    .ps-status-pending  { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .ps-status-revisi   { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .ps-status-rejected { background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .ps-status-running  { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .ps-status-draft    { background-color: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; }

    .ps-evidence-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        font-size: 0.74rem;
        font-weight: 500;
        color: #046B26;
        background-color: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .ps-evidence-link:hover {
        background-color: #046B26;
        border-color: #046B26;
        color: #ffffff;
    }

    /* Uniform 32x32 action buttons */
    .ps-act-btn {
        width: 32px;
        height: 32px;
        padding: 0;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        transition: all 0.15s ease;
    }
    .ps-act-view {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
    }
    .ps-act-view:hover {
        border-color: #046B26;
        color: #046B26;
        background-color: #f0fdf4;
    }
    .ps-act-approve {
        background-color: #046B26;
        border: 1px solid #046B26;
        color: #ffffff;
    }
    .ps-act-approve:hover {
        background-color: #03541e;
        border-color: #03541e;
        color: #ffffff;
    }
    .ps-act-revise {
        background-color: #ffffff;
        border: 1px solid #f59e0b;
        color: #b45309;
    }
    .ps-act-revise:hover {
        background-color: #fffbeb;
        color: #92400e;
    }
    .ps-act-reject {
        background-color: #ffffff;
        border: 1px solid #fca5a5;
        color: #dc2626;
    }
    .ps-act-reject:hover {
        background-color: #fef2f2;
        border-color: #dc2626;
        color: #b91c1c;
    }

    @media (max-width: 991.98px) {
        .ps-kpi-strip {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .ps-kpi-item {
            border-bottom: 1px solid #e2e8f0;
        }
        .ps-kpi-item:nth-child(2n) {
            border-right: none;
        }
        .ps-kpi-item:nth-last-child(-n+2) {
            border-bottom: none;
        }
    }
    @media (max-width: 575.98px) {
        .ps-profile-header {
            padding: 16px;
        }
        .ps-kpi-item {
            padding: 10px 14px;
        }
    }
</style>

@php
    $cleanWa = preg_replace('/\D/', '', $pegawai->nomor_wa ?? '');
    if (str_starts_with($cleanWa, '0')) {
        $cleanWa = '62' . substr($cleanWa, 1);
    }
    $waMsg = rawurlencode("Halo {$pegawai->name}, saya sedang meninjau catatan kegiatan Anda di SIMKINERJA.");

    $nameParts = array_values(array_filter(explode(' ', trim(explode(',', (string) $pegawai->name)[0] ?? ''))));
    $initials = strtoupper(
        (isset($nameParts[0]) ? mb_substr($nameParts[0], 0, 1) : '') .
        (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : '')
    ) ?: 'ST';

    $pendingStaffCount = collect($groupedTasks)->flatten(1)->where('status', 'Menunggu Validasi')->count();
@endphp

<div class="ps-page-wrap">
    <!-- Top Header Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="ps-page-title">Rincian Kegiatan &amp; Validasi Staf</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb ps-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('pemantauan-staff.index') }}">Pemantauan Staf</a></li>
                    <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">{{ $pegawai->name }}</li>
                </ol>
            </nav>
        </div>

        <a href="{{ route('pemantauan-staff.index', ['bulan' => $bulan === 'all' ? now()->month : $bulan, 'tahun' => $tahun]) }}"
           class="ps-btn-back">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Pemantauan Staf</span>
        </a>
    </div>

    <!-- Main Unified Card -->
    <div class="ps-detail-card mb-4">
        <!-- Profile & Action Toolbar -->
        <div class="ps-profile-header">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="ps-avatar" aria-hidden="true">{{ $initials }}</div>
                    <div>
                        <h2 class="ps-staff-name">{{ $pegawai->name }}</h2>
                        <div class="ps-staff-meta">
                            @if($pegawai->jabatan)
                                <span class="ps-staff-meta-role">{{ $pegawai->jabatan }}</span>
                                <span aria-hidden="true">&middot;</span>
                            @endif
                            <span>{{ $pegawai->unit ?: 'Universitas Ibnu Sina Batam' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Right Controls: Period Filter, Feedback & Batch Approve -->
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="dropdown">
                        <button class="ps-btn-control ps-btn-neutral dropdown-toggle"
                                type="button" id="dropdownPeriode" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-calendar3 text-secondary"></i>
                            <span>
                                @if($isAllPeriod)
                                    Sepanjang Periode
                                @else
                                    {{ $daftarBulan[$bulan] ?? 'Bulan ' . $bulan }} {{ $tahun }}
                                @endif
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border" aria-labelledby="dropdownPeriode" style="max-height: 320px; overflow-y: auto; font-size: 0.83rem;">
                            <li><h6 class="dropdown-header text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.05em;">Pilihan Periode</h6></li>
                            <li>
                                <a class="dropdown-item {{ $isAllPeriod ? 'active' : '' }}"
                                   style="{{ $isAllPeriod ? 'background-color: #046B26;' : '' }}"
                                   href="{{ route('pemantauan-staff.detail', ['id' => $pegawai->id, 'periode' => 'all', 'tahun' => $tahun]) }}">
                                    <i class="bi bi-clock-history me-1.5"></i>Sepanjang Periode
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.05em;">Bulan ({{ $tahun }})</h6></li>
                            @foreach($daftarBulan as $num => $namaBln)
                                <li>
                                    <a class="dropdown-item {{ (!$isAllPeriod && (int)$bulan === $num) ? 'active' : '' }}"
                                       style="{{ (!$isAllPeriod && (int)$bulan === $num) ? 'background-color: #046B26;' : '' }}"
                                       href="{{ route('pemantauan-staff.detail', ['id' => $pegawai->id, 'bulan' => $num, 'tahun' => $tahun]) }}">
                                        {{ $namaBln }} {{ $tahun }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if(!empty($cleanWa))
                        <a href="https://wa.me/{{ $cleanWa }}?text={{ $waMsg }}" target="_blank"
                           class="ps-btn-control ps-btn-neutral text-decoration-none"
                           title="Kirim Pesan WhatsApp ke {{ $pegawai->name }}">
                            <i class="bi bi-whatsapp" style="color: #046B26;"></i>
                            <span>Umpan Balik</span>
                        </a>
                    @endif

                    <button type="button" class="ps-btn-control ps-btn-primary" id="btnBatchApprove" disabled>
                        <i class="bi bi-check2-all"></i>
                        <span>Setujui Terpilih (<span id="selectedCountBadge">0</span>)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Executive Summary KPI Strip -->
        <div class="ps-kpi-strip">
            <div class="ps-kpi-item">
                <div class="ps-kpi-label">Total Kegiatan</div>
                <div class="ps-kpi-value">{{ $totalTasks }}</div>
            </div>
            <div class="ps-kpi-item">
                <div class="ps-kpi-label">Terverifikasi</div>
                <div class="ps-kpi-value is-green">{{ $disetujuiCount }}</div>
            </div>
            <div class="ps-kpi-item">
                <div class="ps-kpi-label">Menunggu Validasi</div>
                <div class="ps-kpi-value {{ $pendingStaffCount > 0 ? 'is-amber' : '' }}">{{ $pendingStaffCount }}</div>
            </div>
            <div class="ps-kpi-item">
                <div class="ps-kpi-label">Jam Kerja Disetujui</div>
                <div class="ps-kpi-value is-green">{{ $totalJamFormatted }}</div>
                @if(($pendingDetik ?? 0) > 0)
                    <div style="font-size: 0.72rem; color: #b45309; margin-top: 2px;">
                        +{{ $pendingJamFormatted }} menunggu validasi
                    </div>
                @endif
            </div>
        </div>

        <!-- DataTables-style Toolbar: Tampilkan & Cari Tugas -->
        <div class="px-4 py-3 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2" style="font-size: 0.83rem; color: #334155;">
                <span>Tampilkan</span>
                <select id="psPageLength" class="form-select form-select-sm fw-semibold" style="width: auto; min-width: 72px; border-color: #cbd5e1;">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="-1">Semua</option>
                </select>
                <span>data</span>
            </div>
            <div class="d-flex align-items-center gap-2" style="font-size: 0.83rem; color: #334155;">
                <label for="psSearchInput" class="mb-0 fw-medium">Cari Tugas:</label>
                <input type="search" id="psSearchInput" class="form-control form-control-sm"
                       placeholder="Ketik judul, status, atau tanggal..."
                       style="width: 240px; max-width: 100%; border-color: #cbd5e1;">
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="tableCatatanKegiatan">
                <thead>
                    <tr>
                        <th width="42px" class="text-center">
                            <input type="checkbox" id="checkAllMaster" class="form-check-input" style="cursor: pointer; width: 16px; height: 16px;">
                        </th>
                        <th width="130px" class="text-center">Jam</th>
                        <th width="135px" class="text-center">Total Jam Kerja</th>
                        <th>Kegiatan &amp; Bukti Pelaksanaan</th>
                        <th width="120px" class="text-center">Jenis</th>
                        <th width="135px" class="text-center">Status</th>
                        <th width="160px" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($groupedTasks as $dateKey => $groupItems)
                        @php
                            $groupOwned = $groupItems->where('is_owner', true);
                            $groupDraftCount = $groupOwned->where('status', 'Belum Mulai')->count();
                            $groupActiveCount = $groupOwned->where('status', '!=', 'Belum Mulai')->count();
                            $groupTotalSeconds = $groupOwned->sum('durasi_detik');

                            $gH = floor($groupTotalSeconds / 3600);
                            $gM = floor(($groupTotalSeconds % 3600) / 60);
                            $gDurText = $gH > 0 
                                ? ($gM > 0 ? "{$gH} jam {$gM} menit" : "{$gH} jam") 
                                : ($gM > 0 ? "{$gM} menit" : "0 jam");

                            $summaryParts = [];
                            $summaryParts[] = $groupActiveCount . ' kegiatan';
                            $summaryParts[] = $gDurText;
                            if ($groupDraftCount > 0) {
                                $summaryParts[] = $groupDraftCount . ' draft';
                            }
                            $groupSummaryText = implode(' · ', $summaryParts);
                            $firstItem = $groupItems->first();
                        @endphp

                        <!-- Header Baris Per Tanggal (Persis Referensi Gambar) -->
                        <tr class="date-group-header-row" data-date-group="{{ $dateKey }}" style="background-color: #f8fafc; border-top: 2px solid #e2e8f0; border-bottom: 1px solid #cbd5e1;">
                            <td colspan="7" class="py-2.5 px-3 align-middle">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-calendar-event text-secondary" style="font-size: 0.95rem;"></i>
                                        <span class="fw-bold text-dark" style="font-size: 0.88rem;">{{ $firstItem['date_group_label'] }}</span>
                                    </div>
                                    <div class="text-muted small group-summary-badge" style="font-size: 0.82rem;" 
                                         data-group-date="{{ $firstItem['date_group_label'] }}" 
                                         data-count="{{ count($groupItems) }}" 
                                         data-base-seconds="{{ $groupTotalSeconds }}" 
                                         data-timestamp="{{ time() }}">
                                        {{ $groupSummaryText }}
                                    </div>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris Tugas Dalam Tanggal Terkait -->
                        @foreach($groupItems as $t)
                            @php
                                $isApproved = in_array($t['status'], ['Disetujui', 'Selesai']);
                                $isPending = ($t['status'] === 'Menunggu Validasi');
                                $isRevisi = ($t['status'] === 'Perlu Revisi');
                                $isRejected = ($t['status'] === 'Ditolak');
                                $isRunning = in_array($t['status'], ['Berjalan', 'Proses']);
                                $isDraft = ($t['status'] === 'Belum Mulai');
                            @endphp
                            @php
                                $searchHaystack = mb_strtolower(
                                    ($t['uraian_tugas'] ?? '') . ' ' .
                                    ($t['hasil_kerja'] ?? '') . ' ' .
                                    ($t['kategori'] ?? '') . ' ' .
                                    ($t['status'] ?? '') . ' ' .
                                    ($firstItem['date_group_label'] ?? '')
                                );
                            @endphp
                            <tr class="task-row {{ $isApproved ? 'task-row-approved' : ($isPending ? 'task-row-pending' : '') }}"
                                id="task-row-{{ $t['id'] }}"
                                data-date-group="{{ $dateKey }}"
                                data-search-text="{{ e($searchHaystack) }}">
                                <!-- Checkbox -->
                                <td class="text-center align-middle px-1">
                                    <input type="checkbox" class="form-check-input check-task-item" 
                                           value="{{ $t['id'] }}" 
                                           data-can-validate="{{ $t['can_validate'] ? '1' : '0' }}"
                                           data-status="{{ $t['status'] }}"
                                           {{ !$t['can_validate'] || $isApproved ? 'disabled' : '' }}
                                           style="cursor: pointer; width: 16px; height: 16px;">
                                </td>

                                <!-- Jam (Realisasi & Estimasi) -->
                                <td class="text-center align-middle px-2">
                                    @if($t['has_real_mulai'] && $t['has_real_selesai'])
                                        <div class="fw-semibold text-dark font-monospace text-nowrap" style="font-size: 0.84rem;">
                                            {{ $t['real_text'] }}
                                        </div>
                                        @if($t['est_text'])
                                            <div class="text-muted font-monospace text-nowrap" style="font-size: 0.72rem;">
                                                Est: {{ $t['est_text'] }}
                                            </div>
                                        @endif
                                    @elseif($t['has_real_mulai'])
                                        <div class="fw-semibold text-primary font-monospace text-nowrap" style="font-size: 0.84rem;">
                                            {{ $t['real_text'] }} - <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.68rem; padding: 1px 4px;">Aktif</span>
                                        </div>
                                        @if($t['est_text'])
                                            <div class="text-muted font-monospace text-nowrap" style="font-size: 0.72rem;">
                                                Est: {{ $t['est_text'] }}
                                            </div>
                                        @endif
                                    @elseif($t['est_text'])
                                        <div class="fw-semibold text-secondary font-monospace text-nowrap" style="font-size: 0.84rem;">
                                            {{ $t['est_text'] }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.70rem;">Estimasi</div>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>

                                <!-- Total Jam Kerja (Bisa dikoreksi langsung oleh Kabid/Atasan) -->
                                <td class="text-center align-middle px-2 durasi-cell">
                                    @php
                                        $isTaskRunning = in_array($t['status'] ?? '', ['Proses', 'Berjalan']);
                                    @endphp
                                    @if($isTaskRunning)
                                        <span class="live-running-timer fw-medium text-dark small text-nowrap" 
                                              data-base-seconds="{{ $t['durasi_detik'] }}" 
                                              data-timestamp="{{ time() }}" 
                                              data-group-date="{{ $firstItem['date_group_label'] }}" 
                                              title="Setara {{ $t['durasi_jam_dec'] }} jam (Sedang Berjalan)">
                                            {{ $t['durasi_jam_menit'] ?: '< 1 menit' }}
                                        </span>
                                    @elseif($t['can_validate'])
                                        <button type="button"
                                                class="btn btn-sm px-2 py-1 rounded-2 d-inline-flex align-items-center gap-1 btn-edit-durasi"
                                                style="font-size: 0.79rem; background-color: {{ $t['is_durasi_manual'] ? '#E8F5EC' : '#f8fafc' }}; border: 1px solid {{ $t['is_durasi_manual'] ? '#bbf7d0' : '#cbd5e1' }}; color: {{ $t['is_durasi_manual'] ? '#046B26' : '#0f172a' }};"
                                                data-id="{{ $t['id'] }}"
                                                data-title="{{ $t['uraian_tugas'] }}"
                                                data-menit="{{ $t['durasi_menit'] > 0 ? $t['durasi_menit'] : 60 }}"
                                                data-approved="{{ $isApproved ? '1' : '0' }}"
                                                title="{{ $t['is_durasi_manual'] ? 'Ditetapkan oleh Kabid · Klik untuk ubah' : 'Estimasi standar jam kerja · Klik untuk koreksi/tetapkan jam kerja' }}">
                                            <span class="fw-semibold durasi-label-text">{{ $t['durasi_detik'] > 0 ? $t['durasi_jam_menit'] : 'Atur Jam' }}</span>
                                            <i class="bi bi-pencil-square" style="font-size: 0.72rem; opacity: 0.75;"></i>
                                        </button>
                                        @if(!$isApproved && $t['durasi_detik'] > 0)
                                            <div style="font-size: 0.67rem; color: #b45309; margin-top: 2px;">Estimasi</div>
                                        @elseif($t['is_durasi_manual'])
                                            <div style="font-size: 0.67rem; color: #046B26; margin-top: 2px;">Ditetapkan</div>
                                        @endif
                                    @elseif($t['durasi_detik'] > 0)
                                        <span class="fw-medium text-dark small text-nowrap" title="Setara {{ $t['durasi_jam_dec'] }} jam">
                                            {{ $t['durasi_jam_menit'] }}
                                        </span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>

                                <!-- Uraian Kegiatan -->
                                <td class="align-middle px-3 py-2 text-start">
                                    <div class="fw-bold text-dark fs-6" style="font-size: 0.88rem !important; line-height: 1.35;">
                                        {!! \App\Models\Kegiatan::formatUraianHtml($t['uraian_tugas'] ?? '') !!}
                                    </div>

                                    @php
                                        $cleanHasil = is_string($t['hasil_kerja']) ? trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['</p>', '</div>', '<br>', '<br/>', '<br />'], ' ', html_entity_decode((string)$t['hasil_kerja'], ENT_QUOTES | ENT_HTML5, 'UTF-8'))))) : '';
                                        $cleanHasil = str_replace(["\xc2\xa0", '&nbsp;', '&ndash;', '&mdash;'], [' ', ' ', '–', '—'], $cleanHasil);
                                    @endphp
                                    @if(!empty($cleanHasil) && $cleanHasil !== '-')
                                        <div class="text-muted small mt-1" style="font-size: 0.80rem;">
                                            <span class="fw-semibold text-secondary">Hasil:</span> {{ $cleanHasil }}
                                        </div>
                                    @endif

                                    <!-- Dokumen & Link Bukti -->
                                    <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                                        @if(!empty($t['file_url']))
                                            <a href="{{ $t['file_url'] }}" target="_blank" 
                                               class="badge bg-light text-success border border-success-subtle text-decoration-none py-1 px-2 d-inline-flex align-items-center gap-1"
                                               style="font-size: 0.73rem;">
                                                <i class="bi bi-paperclip"></i>
                                                <span>{{ $t['file_name'] ?: 'Bukti Dokumen' }}</span>
                                            </a>
                                        @endif

                                        @if(!empty($t['url_external']))
                                            <a href="{{ $t['url_external'] }}" target="_blank" class="ps-evidence-link">
                                                <i class="bi bi-link-45deg"></i>
                                                <span>Bukti Tautan</span>
                                            </a>
                                        @endif

                                        @if(!$t['is_owner'])
                                            <span class="badge bg-light text-secondary border py-1 px-2" style="font-size: 0.72rem;">
                                                <i class="bi bi-info-circle me-1"></i>Ditandai (CC) · Pembuat: {{ $t['pemilik_nama'] }}
                                            </span>
                                        @endif
                                    </div>

                                    @if(!empty($t['catatan_validasi']))
                                        @php
                                            $cleanCatatan = is_string($t['catatan_validasi']) ? trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['</p>', '</div>', '<br>', '<br/>', '<br />'], ' ', html_entity_decode((string)$t['catatan_validasi'], ENT_QUOTES | ENT_HTML5, 'UTF-8'))))) : '';
                                            $cleanCatatan = str_replace(["\xc2\xa0", '&nbsp;', '&ndash;', '&mdash;'], [' ', ' ', '–', '—'], $cleanCatatan);
                                        @endphp
                                        <div class="alert alert-warning py-1 px-2.5 mt-1.5 mb-0 small d-inline-block rounded-2" style="font-size: 0.78rem;">
                                            <i class="bi bi-chat-left-dots-fill me-1"></i>
                                            <strong>Catatan Atasan:</strong> {{ $cleanCatatan }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Jenis Kegiatan -->
                                <td class="text-center align-middle">
                                    @php
                                        $katLower = strtolower($t['kategori']);
                                    @endphp
                                    @if(str_contains($katLower, 'panitia'))
                                        <span class="ps-type-chip">
                                            <i class="bi bi-circle-fill text-primary" style="font-size: 6px;"></i>Kepanitiaan
                                        </span>
                                    @elseif(str_contains($katLower, 'insident'))
                                        <span class="ps-type-chip">
                                            <i class="bi bi-circle-fill text-warning" style="font-size: 6px;"></i>Insidentil
                                        </span>
                                    @else
                                        <span class="ps-type-chip">
                                            <i class="bi bi-circle-fill" style="font-size: 6px; color: #046B26;"></i>Rutinitas
                                        </span>
                                    @endif
                                </td>

                                <!-- Status Badge -->
                                <td class="text-center align-middle status-cell">
                                    @if($isApproved)
                                        <span class="ps-status-chip ps-status-approved">
                                            <i class="bi bi-check2-circle"></i>Terverifikasi
                                        </span>
                                    @elseif($isPending)
                                        <span class="ps-status-chip ps-status-pending">
                                            <i class="bi bi-clock-history"></i>Menunggu
                                        </span>
                                    @elseif($isRevisi)
                                        <span class="ps-status-chip ps-status-revisi">
                                            <i class="bi bi-arrow-repeat"></i>Revisi
                                        </span>
                                    @elseif($isRejected)
                                        <span class="ps-status-chip ps-status-rejected">
                                            <i class="bi bi-x-circle"></i>Ditolak
                                        </span>
                                    @elseif($isRunning)
                                        <span class="ps-status-chip ps-status-running">
                                            <i class="bi bi-play-circle"></i>Berjalan
                                        </span>
                                    @else
                                        <span class="ps-status-chip ps-status-draft">
                                            Draft
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi Validasi Atasan -->
                                <td class="text-center align-middle action-cell">
                                    <div class="d-inline-flex align-items-center gap-1.5">
                                        <!-- Tombol Preview Detail -->
                                        <button type="button" class="ps-act-btn ps-act-view btn-view-task-detail"
                                                data-id="{{ $t['id'] }}" title="Lihat Rincian Tugas">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        @if($t['can_validate'])
                                            @if(!$isApproved)
                                                <!-- Tombol Setujui -->
                                                <button type="button" class="ps-act-btn ps-act-approve btn-action-approve"
                                                        data-id="{{ $t['id'] }}" data-title="{{ $t['uraian_tugas'] }}" title="Setujui Tugas">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>

                                                <!-- Tombol Minta Revisi -->
                                                <button type="button" class="ps-act-btn ps-act-revise btn-action-revise"
                                                        data-id="{{ $t['id'] }}" data-title="{{ $t['uraian_tugas'] }}" title="Minta Revisi">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>

                                                <!-- Tombol Tolak -->
                                                <button type="button" class="ps-act-btn ps-act-reject btn-action-reject"
                                                        data-id="{{ $t['id'] }}" data-title="{{ $t['uraian_tugas'] }}" title="Tolak Tugas">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            @else
                                                <span class="small fw-semibold" style="color: #046B26;" title="Telah Disetujui">
                                                    <i class="bi bi-check-all fs-6"></i>
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-calendar-x display-5 d-block mb-3 text-secondary opacity-50"></i>
                                    <h6 class="fw-bold">Belum ada catatan kegiatan</h6>
                                    <p class="small mb-0">Pegawai ini belum memiliki tugas/kegiatan yang tercatat pada periode ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="psEmptySearchRow" class="d-none">
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-search fs-3 d-block mb-2 opacity-50"></i>
                            <div class="fw-semibold">Tidak ada kegiatan yang cocok dengan pencarian</div>
                            <div class="small">Coba kata kunci lain atau kosongkan kolom pencarian.</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- DataTables-style Pagination Footer -->
        <div class="px-4 py-3 bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2" id="psPaginationFooter">
            <div class="small text-muted" id="psPaginationInfo" style="font-size: 0.82rem;">
                Menampilkan 0 tugas
            </div>
            <nav aria-label="Navigasi halaman kegiatan">
                <ul class="pagination pagination-sm mb-0" id="psPaginationControls"></ul>
            </nav>
        </div>
    </div>
</div>

<!-- Modal Rincian Pekerjaan (AJAX Loaded) -->
<div class="modal fade" id="modalTaskDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2.5 px-3">
                <h6 class="modal-title fw-bold" id="modalTaskDetailTitle"><i class="bi bi-info-circle me-1.5"></i>Rincian Kegiatan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" id="modalTaskDetailBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status"></div>
                    <div class="small text-muted mt-2">Memuat rincian kegiatan...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Input Catatan Evaluasi (Revisi / Tolak) -->
<div class="modal fade" id="modalEvaluasiNote" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-2.5 px-3" id="modalEvaluasiHeader">
                <h6 class="modal-title fw-bold" id="modalEvaluasiTitle">Catatan Evaluasi Atasan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <p class="small text-muted mb-2" id="modalEvaluasiPrompt">Tuliskan rincian poin evaluasi atau alasan perbaikan:</p>
                <div class="fw-bold text-dark mb-2 small" id="modalEvaluasiTaskName"></div>
                <textarea id="evaluasiCatatanInput" class="form-control form-control-sm" rows="4" 
                          placeholder="Tuliskan arahan perbaikan atau catatan revisi di sini..." required></textarea>
                <div class="invalid-feedback" id="evaluasiFeedback">Catatan wajib diisi.</div>
            </div>
            <div class="modal-footer py-2 px-3">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm text-white fw-semibold" id="btnSubmitEvaluasi">Kirim Evaluasi</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Penentuan / Koreksi Jam Kerja oleh Kabid -->
<div class="modal fade" id="modalEditDurasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="bi bi-clock-history me-2"></i>Tetapkan Jam Kerja Kegiatan
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.68rem; letter-spacing: 0.05em;">Kegiatan Staf</div>
                <div class="fw-bold text-dark mb-3" id="editDurasiTaskTitle" style="font-size: 0.9rem; line-height: 1.35;"></div>

                <label class="form-label small fw-bold text-dark mb-1.5">Pilih Cepat Durasi</label>
                <div class="d-flex flex-wrap gap-1.5 mb-3" id="durasiPresetGroup">
                    @foreach([30 => '30 mnt', 45 => '45 mnt', 60 => '1 jam', 90 => '1,5 jam', 120 => '2 jam', 180 => '3 jam', 240 => '4 jam'] as $pMin => $pLabel)
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 px-2.5 py-1 fw-semibold btn-durasi-preset"
                                data-menit="{{ $pMin }}" style="font-size: 0.76rem;">
                            {{ $pLabel }}
                        </button>
                    @endforeach
                </div>

                <label for="inputEditDurasiMenit" class="form-label small fw-bold text-dark mb-1">Durasi Kerja (Menit)</label>
                <div class="input-group">
                    <input type="number" id="inputEditDurasiMenit" class="form-control fw-bold" min="5" max="1440" step="5" value="60">
                    <span class="input-group-text bg-light fw-semibold" id="previewEditDurasiLabel" style="color: #046B26;">1 jam</span>
                </div>
                <div class="form-text" style="font-size: 0.74rem;">
                    Durasi yang ditetapkan Kabid akan terkunci dan tidak tertimpa oleh sinkronisasi ulang SIHUMAS.
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" id="btnSaveDurasiOnly" style="border-color: #046B26; color: #046B26;">
                        Simpan Durasi
                    </button>
                    <button type="button" class="btn btn-sm text-white fw-semibold" id="btnSaveDurasiApprove" style="background-color: #046B26; border-color: #046B26;">
                        <i class="bi bi-check2-circle me-1"></i>Tetapkan &amp; Setujui
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const checkAll = document.getElementById('checkAllMaster');
    const taskCheckboxes = document.querySelectorAll('.check-task-item:not([disabled])');
    const btnBatchApprove = document.getElementById('btnBatchApprove');
    const selectedCountBadge = document.getElementById('selectedCountBadge');

    // ─────────────────────────────────────────────────────────────────────────
    // Checkbox Master & Batch Selection
    // ─────────────────────────────────────────────────────────────────────────
    function updateBatchButton() {
        const checkedBoxes = document.querySelectorAll('.check-task-item:checked');
        const count = checkedBoxes.length;
        if (selectedCountBadge) selectedCountBadge.textContent = count;
        if (btnBatchApprove) btnBatchApprove.disabled = (count === 0);
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            const visibleCheckboxes = document.querySelectorAll('tr.task-row:not(.d-none) .check-task-item:not([disabled])');
            visibleCheckboxes.forEach(cb => {
                cb.checked = this.checked;
            });
            updateBatchButton();
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Client-Side Pagination (Default 10) & Live Search dengan Date Group Header
    // ─────────────────────────────────────────────────────────────────────────
    const psPageLengthEl = document.getElementById('psPageLength');
    const psSearchInputEl = document.getElementById('psSearchInput');
    const psPaginationInfo = document.getElementById('psPaginationInfo');
    const psPaginationControls = document.getElementById('psPaginationControls');
    const psEmptySearchRow = document.getElementById('psEmptySearchRow');
    const psPaginationFooter = document.getElementById('psPaginationFooter');
    const allTaskRows = Array.from(document.querySelectorAll('#tableCatatanKegiatan tbody tr.task-row'));
    const allDateHeaders = Array.from(document.querySelectorAll('#tableCatatanKegiatan tbody tr.date-group-header-row'));

    let psCurrentPage = 1;

    function renderPsTablePage() {
        if (allTaskRows.length === 0) {
            if (psPaginationFooter) psPaginationFooter.classList.add('d-none');
            return;
        }

        const pageLen = parseInt(psPageLengthEl?.value || '10', 10);
        const query = (psSearchInputEl?.value || '').trim().toLowerCase();

        const matchedRows = allTaskRows.filter(row => {
            if (!query) return true;
            const hay = (row.getAttribute('data-search-text') || row.textContent || '').toLowerCase();
            return hay.includes(query);
        });

        const totalMatched = matchedRows.length;
        const effectiveLen = pageLen === -1 ? Math.max(1, totalMatched) : pageLen;
        const totalPages = Math.max(1, Math.ceil(totalMatched / effectiveLen));
        if (psCurrentPage > totalPages) psCurrentPage = totalPages;
        if (psCurrentPage < 1) psCurrentPage = 1;

        const startIdx = (psCurrentPage - 1) * effectiveLen;
        const endIdx = Math.min(startIdx + effectiveLen, totalMatched);
        const visibleSet = new Set(matchedRows.slice(startIdx, endIdx));
        const visibleDateGroups = new Set();

        allTaskRows.forEach(row => {
            if (visibleSet.has(row)) {
                row.classList.remove('d-none');
                visibleDateGroups.add(row.getAttribute('data-date-group'));
            } else {
                row.classList.add('d-none');
            }
        });

        allDateHeaders.forEach(hdr => {
            const grp = hdr.getAttribute('data-date-group');
            hdr.classList.toggle('d-none', !visibleDateGroups.has(grp));
        });

        if (psEmptySearchRow) {
            psEmptySearchRow.classList.toggle('d-none', totalMatched > 0);
        }

        if (checkAll) {
            const visibleEnabled = Array.from(document.querySelectorAll('tr.task-row:not(.d-none) .check-task-item:not([disabled])'));
            checkAll.checked = visibleEnabled.length > 0 && visibleEnabled.every(c => c.checked);
        }

        // Info text
        if (psPaginationInfo) {
            if (totalMatched === 0) {
                psPaginationInfo.textContent = 'Menampilkan 0 dari ' + allTaskRows.length + ' tugas';
            } else {
                let info = `Menampilkan ${startIdx + 1} sampai ${endIdx} dari ${totalMatched} tugas`;
                if (query && totalMatched !== allTaskRows.length) {
                    info += ` (disaring dari ${allTaskRows.length} total tugas)`;
                }
                psPaginationInfo.textContent = info;
            }
        }

        // Pagination buttons
        if (psPaginationControls) {
            psPaginationControls.innerHTML = '';
            const makeItem = (label, page, disabled, active) => {
                const li = document.createElement('li');
                li.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');
                const a = document.createElement('a');
                a.className = 'page-link';
                a.href = '#';
                a.innerHTML = label;
                if (active) {
                    a.style.backgroundColor = '#046B26';
                    a.style.borderColor = '#046B26';
                    a.style.color = '#ffffff';
                } else if (!disabled) {
                    a.style.color = '#046B26';
                }
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (disabled || active) return;
                    psCurrentPage = page;
                    renderPsTablePage();
                });
                li.appendChild(a);
                return li;
            };

            psPaginationControls.appendChild(makeItem('&laquo;', 1, psCurrentPage === 1, false));
            psPaginationControls.appendChild(makeItem('&lsaquo;', psCurrentPage - 1, psCurrentPage === 1, false));

            const maxButtons = 5;
            let pStart = Math.max(1, psCurrentPage - Math.floor(maxButtons / 2));
            let pEnd = Math.min(totalPages, pStart + maxButtons - 1);
            pStart = Math.max(1, pEnd - maxButtons + 1);

            for (let p = pStart; p <= pEnd; p++) {
                psPaginationControls.appendChild(makeItem(String(p), p, false, p === psCurrentPage));
            }

            psPaginationControls.appendChild(makeItem('&rsaquo;', psCurrentPage + 1, psCurrentPage === totalPages, false));
            psPaginationControls.appendChild(makeItem('&raquo;', totalPages, psCurrentPage === totalPages, false));
        }
    }

    if (psPageLengthEl) {
        psPageLengthEl.addEventListener('change', function () {
            psCurrentPage = 1;
            renderPsTablePage();
        });
    }
    if (psSearchInputEl) {
        psSearchInputEl.addEventListener('input', function () {
            psCurrentPage = 1;
            renderPsTablePage();
        });
    }

    renderPsTablePage();

    taskCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            const allChecked = Array.from(taskCheckboxes).every(c => c.checked);
            if (checkAll) checkAll.checked = allChecked;
            updateBatchButton();
        });
    });

    // ─────────────────────────────────────────────────────────────────────────
    // Batch Approve
    // ─────────────────────────────────────────────────────────────────────────
    if (btnBatchApprove) {
        btnBatchApprove.addEventListener('click', function () {
            const checkedBoxes = document.querySelectorAll('.check-task-item:checked');
            const ids = Array.from(checkedBoxes).map(cb => parseInt(cb.value));

            if (ids.length === 0) return;

            Swal.fire({
                title: 'Setujui ' + ids.length + ' Tugas?',
                text: 'Tugas yang dipilih akan divalidasi dan disetujui sebagai atasan.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#046B26',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Setujui Semua',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    btnBatchApprove.disabled = true;
                    btnBatchApprove.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';

                    fetch("{{ route('pemantauan-staff.batch-validate') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            ids: ids,
                            action: 'approve'
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: data.message || 'Semua tugas terpilih berhasil disetujui!',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Gagal', data.message || 'Gagal memproses validasi tugas.', 'error');
                            btnBatchApprove.disabled = false;
                            updateBatchButton();
                        }
                    })
                    .catch(err => {
                        Swal.fire('Terjadi Kesalahan', 'Gagal menghubungi server.', 'error');
                        btnBatchApprove.disabled = false;
                        updateBatchButton();
                    });
                }
            });
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Quick Single Validate: Approve
    // ─────────────────────────────────────────────────────────────────────────
    document.querySelectorAll('.btn-action-approve').forEach(btn => {
        btn.addEventListener('click', function () {
            const taskId = this.getAttribute('data-id');
            const taskTitle = this.getAttribute('data-title');

            Swal.fire({
                title: 'Setujui Pekerjaan?',
                html: `<div class="small text-muted mb-2">Anda akan menyetujui tugas:</div><div class="fw-bold text-dark">${taskTitle}</div>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#046B26',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="bi bi-check-lg me-1"></i>Ya, Setujui',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    executeValidate(taskId, 'approve', '');
                }
            });
        });
    });

    // ─────────────────────────────────────────────────────────────────────────
    // Quick Single Validate: Revise / Reject with Modal Note
    // ─────────────────────────────────────────────────────────────────────────
    let activeTaskId = null;
    let activeAction = null;
    const modalEvaluasi = new bootstrap.Modal(document.getElementById('modalEvaluasiNote'));
    const modalHeader = document.getElementById('modalEvaluasiHeader');
    const modalTitle = document.getElementById('modalEvaluasiTitle');
    const taskNameEl = document.getElementById('modalEvaluasiTaskName');
    const catatanInput = document.getElementById('evaluasiCatatanInput');
    const btnSubmit = document.getElementById('btnSubmitEvaluasi');

    document.querySelectorAll('.btn-action-revise').forEach(btn => {
        btn.addEventListener('click', function () {
            activeTaskId = this.getAttribute('data-id');
            activeAction = 'revise';
            modalHeader.className = 'modal-header py-2.5 px-3 bg-warning text-dark';
            modalTitle.innerHTML = '<i class="bi bi-arrow-repeat me-1.5"></i>Permintaan Revisi Pekerjaan';
            taskNameEl.textContent = this.getAttribute('data-title');
            catatanInput.value = '';
            catatanInput.placeholder = 'Tuliskan poin atau bagian yang perlu direvisi/diperbaiki...';
            btnSubmit.className = 'btn btn-sm btn-warning text-dark fw-bold';
            btnSubmit.textContent = 'Kirim Revisi';
            modalEvaluasi.show();
        });
    });

    document.querySelectorAll('.btn-action-reject').forEach(btn => {
        btn.addEventListener('click', function () {
            activeTaskId = this.getAttribute('data-id');
            activeAction = 'reject';
            modalHeader.className = 'modal-header py-2.5 px-3 bg-danger text-white';
            modalTitle.innerHTML = '<i class="bi bi-x-circle me-1.5"></i>Tolak Pekerjaan';
            taskNameEl.textContent = this.getAttribute('data-title');
            catatanInput.value = '';
            catatanInput.placeholder = 'Tuliskan alasan penolakan pekerjaan ini...';
            btnSubmit.className = 'btn btn-sm btn-danger text-white fw-bold';
            btnSubmit.textContent = 'Tolak Pekerjaan';
            modalEvaluasi.show();
        });
    });

    btnSubmit.addEventListener('click', function () {
        const note = catatanInput.value.trim();
        if (!note) {
            catatanInput.classList.add('is-invalid');
            return;
        }
        catatanInput.classList.remove('is-invalid');
        modalEvaluasi.hide();
        executeValidate(activeTaskId, activeAction, note);
    });

    function executeValidate(taskId, action, catatan) {
        Swal.fire({
            title: 'Memproses Validasi...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const targetUrl = `{{ url('pemantauan-staff/validate-task') }}/${taskId}`;

        fetch(targetUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                action: action,
                catatan: catatan
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire('Gagal', data.message || 'Gagal memproses validasi.', 'error');
            }
        })
        .catch(err => {
            Swal.fire('Error', 'Terjadi kesalahan sistem saat memproses validasi.', 'error');
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // View Task Detail Modal
    // ─────────────────────────────────────────────────────────────────────────
    const modalDetailEl = new bootstrap.Modal(document.getElementById('modalTaskDetail'));
    const modalBody = document.getElementById('modalTaskDetailBody');

    document.querySelectorAll('.btn-view-task-detail').forEach(btn => {
        btn.addEventListener('click', function () {
            const taskId = this.getAttribute('data-id');
            modalBody.innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-success mb-2" role="status"></div>
                    <div class="small text-muted fw-semibold">Memuat rincian kegiatan...</div>
                </div>
            `;
            modalDetailEl.show();

            const url = `{{ url('rencana-kerja') }}/${taskId}/modal-detail`;

            fetch(url, {
                headers: {
                    'Accept': 'text/html, application/xhtml+xml',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('Network response not ok');
                return res.text();
            })
            .then(html => {
                modalBody.innerHTML = html;
            })
            .catch(err => {
                modalBody.innerHTML = `
                    <div class="alert alert-danger py-3 small text-center mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Gagal memuat rincian pekerjaan. Silakan coba lagi.
                    </div>
                `;
            });
        });
    });

    // ─────────────────────────────────────────────────────────────────────────
    // Live Ticker Durasi Dinamis Tanpa Refresh Halaman
    // ─────────────────────────────────────────────────────────────────────────
    function formatLiveDuration(totalSeconds) {
        if (totalSeconds <= 0) return '< 1 menit';
        const h = Math.floor(totalSeconds / 3600);
        const m = Math.floor((totalSeconds % 3600) / 60);
        if (h > 0 && m > 0) {
            return h + ' jam ' + m + ' menit';
        } else if (h > 0) {
            return h + ' jam';
        } else if (m > 0) {
            return m + ' menit';
        } else {
            return '< 1 menit';
        }
    }

    const runningTimerEls = document.querySelectorAll('.live-running-timer');
    if (runningTimerEls.length > 0) {
        setInterval(function() {
            const nowTs = Math.floor(Date.now() / 1000);
            const addedSecPerGroup = {};

            runningTimerEls.forEach(function(el) {
                const baseSec = parseInt(el.getAttribute('data-base-seconds')) || 0;
                const startTs = parseInt(el.getAttribute('data-timestamp')) || nowTs;
                const elapsed = Math.max(0, nowTs - startTs);
                const currentTotal = baseSec + elapsed;

                el.textContent = formatLiveDuration(currentTotal);

                const grp = el.getAttribute('data-group-date');
                if (grp) {
                    addedSecPerGroup[grp] = (addedSecPerGroup[grp] || 0) + elapsed;
                }
            });

            document.querySelectorAll('.group-summary-badge').forEach(function(badge) {
                const grp = badge.getAttribute('data-group-date');
                if (addedSecPerGroup[grp] !== undefined) {
                    const count = badge.getAttribute('data-count') || '0';
                    const baseGroupSec = parseInt(badge.getAttribute('data-base-seconds')) || 0;
                    const totalGroupSec = baseGroupSec + addedSecPerGroup[grp];
                    badge.textContent = count + ' tugas · Total: ' + formatLiveDuration(totalGroupSec);
                }
            });
        }, 1000);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Modal Koreksi / Penetapan Jam Kerja Per Kegiatan oleh Kabid
    // ─────────────────────────────────────────────────────────────────────────
    const modalDurasiEl = document.getElementById('modalEditDurasi');
    const inputDurasiMenit = document.getElementById('inputEditDurasiMenit');
    const previewDurasiLabel = document.getElementById('previewEditDurasiLabel');
    const editDurasiTaskTitle = document.getElementById('editDurasiTaskTitle');
    const btnSaveDurasiOnly = document.getElementById('btnSaveDurasiOnly');
    const btnSaveDurasiApprove = document.getElementById('btnSaveDurasiApprove');
    let activeDurasiTaskId = null;

    function updateDurasiPreview(menit) {
        const mVal = Math.max(0, parseInt(menit, 10) || 0);
        const h = Math.floor(mVal / 60);
        const m = mVal % 60;
        if (previewDurasiLabel) {
            previewDurasiLabel.textContent = h > 0
                ? (m > 0 ? `${h} jam ${m} menit` : `${h} jam`)
                : `${m} menit`;
        }
        document.querySelectorAll('.btn-durasi-preset').forEach(function (btn) {
            const isMatch = parseInt(btn.getAttribute('data-menit'), 10) === mVal;
            btn.style.backgroundColor = isMatch ? '#046B26' : '';
            btn.style.borderColor = isMatch ? '#046B26' : '';
            btn.style.color = isMatch ? '#ffffff' : '';
        });
    }

    if (inputDurasiMenit) {
        inputDurasiMenit.addEventListener('input', function () {
            updateDurasiPreview(this.value);
        });
    }

    document.querySelectorAll('.btn-durasi-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const m = parseInt(this.getAttribute('data-menit'), 10) || 60;
            if (inputDurasiMenit) inputDurasiMenit.value = m;
            updateDurasiPreview(m);
        });
    });

    document.querySelectorAll('.btn-edit-durasi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeDurasiTaskId = this.getAttribute('data-id');
            const title = this.getAttribute('data-title') || '';
            const menit = parseInt(this.getAttribute('data-menit'), 10) || 60;
            const isApproved = this.getAttribute('data-approved') === '1';

            if (editDurasiTaskTitle) editDurasiTaskTitle.textContent = title;
            if (inputDurasiMenit) inputDurasiMenit.value = menit;
            updateDurasiPreview(menit);

            if (btnSaveDurasiApprove) {
                btnSaveDurasiApprove.classList.toggle('d-none', isApproved);
            }

            if (modalDurasiEl) {
                bootstrap.Modal.getOrCreateInstance(modalDurasiEl).show();
            }
        });
    });

    function submitTaskDuration(approveNow) {
        if (!activeDurasiTaskId) return;
        const menit = parseInt(inputDurasiMenit?.value, 10);
        if (!menit || menit < 5 || menit > 1440) {
            alert('Durasi harus antara 5 sampai 1440 menit.');
            return;
        }

        const activeBtn = approveNow ? btnSaveDurasiApprove : btnSaveDurasiOnly;
        const origHtml = activeBtn.innerHTML;
        activeBtn.disabled = true;
        activeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

        fetch(`{{ url('pemantauan-staff/update-durasi') }}/${activeDurasiTaskId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                durasi_menit: menit,
                approve_now: approveNow ? 1 : 0
            })
        })
        .then(r => r.json())
        .then(res => {
            activeBtn.disabled = false;
            activeBtn.innerHTML = origHtml;
            if (res.success) {
                bootstrap.Modal.getInstance(modalDurasiEl)?.hide();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: approveNow ? 'Disetujui & Ditetapkan' : 'Durasi Diperbarui',
                        text: res.message,
                        timer: 1400,
                        showConfirmButton: false
                    }).then(() => window.location.reload());
                } else {
                    window.location.reload();
                }
            } else {
                alert(res.message || 'Gagal memperbarui durasi kerja.');
            }
        })
        .catch(() => {
            activeBtn.disabled = false;
            activeBtn.innerHTML = origHtml;
            alert('Terjadi kesalahan jaringan.');
        });
    }

    if (btnSaveDurasiOnly) {
        btnSaveDurasiOnly.addEventListener('click', () => submitTaskDuration(false));
    }
    if (btnSaveDurasiApprove) {
        btnSaveDurasiApprove.addEventListener('click', () => submitTaskDuration(true));
    }
});
</script>
<style>
    /* Styling Pemantauan Staff: Border & Shadow Tegas & Jelas */
    .card-table {
        border: 1px solid #cbd5e1 !important;
        border-radius: 12px !important;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08), 0 2px 6px rgba(15, 23, 42, 0.04) !important;
        background-color: #ffffff !important;
        overflow: hidden !important;
    }
    .shadow-xs {
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06) !important;
    }
    .shadow-2xs {
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04) !important;
    }
    .date-group-header-row td {
        background-color: #f8fafc !important;
        border-top: 2px solid #cbd5e1 !important;
        border-bottom: 1px solid #cbd5e1 !important;
    }
    .task-row:hover td {
        background-color: #f1f8f4 !important;
    }
</style>
@endsection
