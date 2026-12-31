@extends('layouts.dashboard.template')

@section('content')
<style>
    /* Architectural Executive Surface System (UIS Brand: #046B26 & #FED802) */
    .rk-shell {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    /* Page Header */
    .rk-title {
        font-size: 1.45rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
        line-height: 1.25;
        margin: 0;
    }
    .rk-subtitle {
        font-size: 0.82rem;
        color: #64748b;
        margin-top: 3px;
    }
    .rk-btn {
        height: 36px;
        padding: 0 14px;
        font-size: 0.82rem;
        font-weight: 600;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .rk-btn-primary {
        background-color: #046B26;
        border: 1px solid #046B26;
        color: #ffffff;
    }
    .rk-btn-primary:hover {
        background-color: #03541e;
        border-color: #03541e;
        color: #ffffff;
    }
    .rk-btn-outline-uis {
        background-color: #ffffff;
        border: 1px solid #046B26;
        color: #046B26;
    }
    .rk-btn-outline-uis:hover {
        background-color: #E8F5EC;
        color: #03541e;
    }
    .rk-btn-neutral {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .rk-btn-neutral:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    /* Segmented Period Control */
    .rk-segmented {
        display: inline-flex;
        background-color: #f1f5f9;
        padding: 3px;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        gap: 2px;
        flex-wrap: wrap;
    }
    .rk-segmented button {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.80rem;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 7px;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .rk-segmented button:hover {
        color: #0f172a;
    }
    .rk-segmented button.is-active {
        background-color: #046B26;
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(4, 107, 38, 0.25);
    }

    /* Uniform Filter Controls */
    .rk-filter-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin-bottom: 5px;
        display: block;
    }
    .rk-filter-bar .form-control,
    .rk-filter-bar .form-select {
        height: 38px;
        font-size: 0.84rem;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .rk-filter-bar .input-group > .form-control,
    .rk-filter-bar .input-group > .form-select,
    .rk-filter-bar .input-group > .btn {
        height: 38px;
    }

    /* Unified Architectural KPI Strip (No floating AI boxes) */
    .rk-kpi-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .rk-kpi-cell {
        padding: 16px 20px;
        border-right: 1px solid #e2e8f0;
        position: relative;
        transition: background-color 0.15s ease;
    }
    .rk-kpi-cell:last-child {
        border-right: none;
    }
    .rk-kpi-cell:hover {
        background-color: #fafdfb;
    }
    .rk-kpi-cell::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background-color: transparent;
        transition: background-color 0.15s ease;
    }
    .rk-kpi-cell.accent-green::before  { background-color: #046B26; }
    .rk-kpi-cell.accent-red::before    { background-color: #dc2626; }
    .rk-kpi-cell.accent-gold::before   { background-color: #FED802; }
    .rk-kpi-cell.accent-slate::before  { background-color: #94a3b8; }

    .rk-kpi-title {
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 6px;
    }
    .rk-kpi-value {
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
        color: #0f172a;
    }
    .rk-kpi-meta {
        font-size: 0.74rem;
        color: #64748b;
        margin-top: 4px;
    }

    /* Tabs */
    .rk-tabs {
        border-bottom: none;
        gap: 4px;
    }
    .rk-tabs .nav-link {
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 12px 16px;
        background: transparent;
        white-space: nowrap;
    }
    .rk-tabs .nav-link:hover {
        color: #046B26;
    }
    .rk-tabs .nav-link.active {
        color: #046B26;
        border-bottom-color: #046B26;
        background: transparent;
    }

    /* Crisp Table & Progress Bar */
    .rk-table {
        font-size: 0.83rem;
        margin-bottom: 0;
    }
    .rk-table tbody td {
        padding: 12px 12px;
        border-bottom: 1px solid #eef2f6;
        vertical-align: middle;
    }
    .rk-table tbody tr:hover td {
        background-color: #f8fbf9;
    }
    .rk-bar-track {
        height: 6px;
        width: 100%;
        min-width: 96px;
        background-color: #e2e8f0;
        border-radius: 99px;
        overflow: hidden;
        display: flex;
    }
    .rk-bar-rutin      { background-color: #046B26; height: 100%; }
    .rk-bar-panitia    { background-color: #FED802; height: 100%; }
    .rk-bar-insidentil { background-color: #64748b; height: 100%; }

    .abk-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .abk-badge-success { background-color: #E8F5EC; color: #046B26; border: 1px solid #bbf7d0; }
    .abk-badge-danger  { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .abk-badge-warning { background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; }
    .abk-badge-info    { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .abk-badge-muted   { background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

    /* Responsive Breakpoints (Tablet, Mobile, Laptop 14"-16") */
    @media (max-width: 1199.98px) {
        .rk-kpi-cell { padding: 14px 16px; }
        .rk-kpi-value { font-size: 1.35rem; }
    }
    @media (max-width: 991.98px) {
        .rk-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rk-kpi-cell { border-bottom: 1px solid #e2e8f0; }
        .rk-kpi-cell:nth-child(2n) { border-right: none; }
        .rk-kpi-cell:nth-last-child(-n+2) { border-bottom: none; }
    }
    @media (max-width: 575.98px) {
        .rk-title { font-size: 1.25rem; }
        .rk-kpi-strip { grid-template-columns: 1fr; }
        .rk-kpi-cell { border-right: none; border-bottom: 1px solid #e2e8f0; padding: 12px 16px; }
        .rk-kpi-cell:last-child { border-bottom: none; }
        .rk-actions-wrap { width: 100%; }
        .rk-actions-wrap .rk-btn { flex: 1 1 auto; }
        .rk-segmented { width: 100%; }
        .rk-segmented button { flex: 1 1 auto; text-align: center; padding: 6px 8px; font-size: 0.76rem; }
    }
</style>

<!-- Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="rk-title">Rekapitulasi Kinerja</h1>
        <div class="rk-subtitle">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Dashboard</a>
            <span class="mx-1">/</span>
            <span class="text-dark fw-medium">{{ $periodeLabel }}</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 rk-actions-wrap">
        @if($isLeaderRekap ?? false)
            <button type="button" class="rk-btn rk-btn-outline-uis"
                    data-bs-toggle="modal" data-bs-target="#modalStatusSettings"
                    title="Ubah istilah status, kalimat rekomendasi, dan batas persentase">
                <i class="bi bi-sliders"></i>
                <span>Atur Status</span>
            </button>
        @endif
        <a href="{{ route('rekapitulasi.index') }}" class="rk-btn rk-btn-neutral text-decoration-none" title="Reset filter">
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Reset</span>
        </a>
        <a href="{{ route('rekapitulasi.export-abk-excel', request()->all()) }}" class="rk-btn rk-btn-primary text-decoration-none">
            <i class="bi bi-file-earmark-excel-fill"></i>
            <span>Export Excel</span>
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="rk-shell p-3 p-md-4 mb-4 rk-filter-bar">
    <form method="GET" action="{{ route('rekapitulasi.index') }}" id="formAbkFilter">
        <input type="hidden" name="periode_mode" id="inputPeriodeMode" value="{{ $periodeMode }}">

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
            <div class="rk-segmented" role="group" aria-label="Pilih Periode">
                <button type="button" class="{{ $periodeMode === 'bulanan' ? 'is-active' : '' }}" data-mode="bulanan">Bulanan</button>
                <button type="button" class="{{ $periodeMode === 'mingguan' ? 'is-active' : '' }}" data-mode="mingguan">Mingguan</button>
                <button type="button" class="{{ $periodeMode === 'semester' ? 'is-active' : '' }}" data-mode="semester">Periode Akademik</button>
            </div>

            <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-2" style="background-color: #FEF9C3; border: 1px solid #fde047; color: #034418; font-size: 0.78rem; font-weight: 600;">
                <i class="bi bi-clock" style="color: #046B26;"></i>
                <span>Target: {{ $targetJam }} jam ({{ $workingDays }} hari &times; {{ $jamPerHari }} jam)</span>
            </div>
        </div>

        <div class="row g-3 align-items-end">
            <div class="{{ ($isLeaderRekap ?? false) ? 'col-12 col-sm-6 col-lg-3' : 'col-12 col-md-5' }}">
                @if($periodeMode === 'mingguan')
                    <label class="rk-filter-label">Minggu ({{ $startDate->translatedFormat('d M') }} – {{ $endDate->translatedFormat('d M Y') }})</label>
                    <div class="input-group">
                        <a href="{{ route('rekapitulasi.index', array_merge(request()->all(), ['periode_mode' => 'mingguan', 'week_start' => $prevWeekStart])) }}"
                           class="btn btn-outline-secondary bg-white d-inline-flex align-items-center px-2.5" style="border-color: #cbd5e1;" title="Minggu Sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                        <input type="date" name="week_start" class="form-control text-center fw-semibold" value="{{ $weekStart }}" onchange="this.form.submit()">
                        <a href="{{ route('rekapitulasi.index', array_merge(request()->all(), ['periode_mode' => 'mingguan', 'week_start' => $nextWeekStart])) }}"
                           class="btn btn-outline-secondary bg-white d-inline-flex align-items-center px-2.5" style="border-color: #cbd5e1;" title="Minggu Berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>
                @elseif($periodeMode === 'bulanan')
                    <label class="rk-filter-label">Bulan &amp; Tahun</label>
                    <div class="input-group">
                        <select name="bulan" class="form-select fw-semibold" onchange="this.form.submit()">
                            @foreach($daftarBulan as $num => $nama)
                                <option value="{{ $num }}" {{ (int)$bulan === $num ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                        <select name="tahun" class="form-select fw-semibold" style="max-width: 96px;" onchange="this.form.submit()">
                            @for($y = now()->year - 2; $y <= now()->year + 2; $y++)
                                <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                @else
                    <label class="rk-filter-label">Periode Akademik</label>
                    <select name="periode_akademik_id" class="form-select fw-semibold" onchange="this.form.submit()">
                        @foreach($periodeAkademiks as $pa)
                            <option value="{{ $pa->id }}" {{ (int)$selectedPeriodeId === (int)$pa->id ? 'selected' : '' }}>
                                {{ $pa->nama_periode }} {{ $pa->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            @if($isLeaderRekap ?? false)
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="rk-filter-label">Unit OTK</label>
                    <select name="unit" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Unit ({{ $availableUnits->count() }})</option>
                        @foreach($availableUnits as $uName)
                            <option value="{{ $uName }}" {{ $selectedUnit === $uName ? 'selected' : '' }}>{{ $uName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="rk-filter-label">Status Beban</label>
                    <select name="status_beban" class="form-select" onchange="this.form.submit()">
                        <option value="all" {{ $selectedStatusBeban === 'all' ? 'selected' : '' }}>Semua Status</option>
                        @foreach(($statusSettings ?? collect()) as $sCode => $sObj)
                            <option value="{{ $sCode }}" {{ $selectedStatusBeban === $sCode ? 'selected' : '' }}>{{ $sObj->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="rk-filter-label">Cari Staff</label>
                    <div class="input-group">
                        <input type="search" name="search" class="form-control" value="{{ $searchKeyword }}" placeholder="Nama, jabatan, NUP...">
                        <button type="submit" class="btn text-white px-3" style="background-color: #046B26; border-color: #046B26;">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </form>
</div>

@if($isLeaderRekap ?? false)
@php
    $stIdeal = ($statusSettings ?? collect())->get('ideal');
    $stTemp = ($statusSettings ?? collect())->get('overload_temporer');
    $stUnder = ($statusSettings ?? collect())->get('underload');
    $minIdealPct = rtrim(rtrim(number_format((float) ($stIdeal->min_rasio_total ?? 70), 1, ',', '.'), '0'), ',');
    $maxIdealPct = rtrim(rtrim(number_format((float) ($stTemp->min_rasio_total ?? 100), 1, ',', '.'), '0'), ',');
@endphp
<!-- Unified Executive KPI Strip -->
<div class="rk-kpi-strip mb-4">
    <div class="rk-kpi-cell accent-green">
        <div class="rk-kpi-title">{{ $stIdeal->label ?? 'Sesuai Target' }} ({{ $minIdealPct }}–{{ $maxIdealPct }}%)</div>
        <div class="rk-kpi-value" style="color: #046B26;">{{ $summary['ideal_count'] }} <span class="fs-6 fw-normal text-muted">/ {{ $summary['total_staff'] }}</span></div>
        <div class="rk-kpi-meta">Beban kerja proporsional</div>
    </div>
    <div class="rk-kpi-cell accent-red">
        <div class="rk-kpi-title">Overload Struktural (&gt; {{ $maxIdealPct }}%)</div>
        <div class="rk-kpi-value text-danger">{{ $summary['overload_struktural_count'] }} <span class="fs-6 fw-normal text-muted">staf</span></div>
        <div class="rk-kpi-meta">Evaluasi redistribusi atau formasi</div>
    </div>
    <div class="rk-kpi-cell accent-gold">
        <div class="rk-kpi-title">{{ $stTemp->label ?? 'Overload Temporer' }}</div>
        <div class="rk-kpi-value" style="color: #b45309;">{{ $summary['overload_temporer_count'] }} <span class="fs-6 fw-normal text-muted">staf</span></div>
        <div class="rk-kpi-meta">Lonjakan kepanitiaan atau insidentil</div>
    </div>
    <div class="rk-kpi-cell accent-slate">
        <div class="rk-kpi-title">{{ $stUnder->label ?? 'Underload' }} (&lt; {{ $minIdealPct }}%)</div>
        <div class="rk-kpi-value text-secondary">{{ $summary['underload_count'] }} <span class="fs-6 fw-normal text-muted">staf</span></div>
        <div class="rk-kpi-meta">Kapasitas kerja masih longgar</div>
    </div>
</div>
@endif

<!-- Main Table Shell -->
<div class="rk-shell overflow-hidden mb-4">
    <div class="px-3 px-md-4 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav rk-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabStaffAbk" type="button" role="tab">
                    {{ ($isLeaderRekap ?? false) ? 'Per Staff (' . $staffRows->count() . ')' : 'Capaian Saya' }}
                </button>
            </li>
            @if($isLeaderRekap ?? false)
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUnitFormasi" type="button" role="tab">
                        Formasi Unit ({{ $unitAnalysis->count() }})
                    </button>
                </li>
            @endif
        </ul>

        <div class="d-flex flex-wrap align-items-center gap-3 py-2" style="font-size: 0.75rem; color: #475569;">
            <span class="d-inline-flex align-items-center gap-1.5"><span class="rounded-1 d-inline-block" style="width: 9px; height: 9px; background: #046B26;"></span>Rutinitas: <strong class="text-dark">{{ $summary['total_rutinitas_label'] }}</strong></span>
            <span class="d-inline-flex align-items-center gap-1.5"><span class="rounded-1 d-inline-block" style="width: 9px; height: 9px; background: #FED802; border: 1px solid #d4b200;"></span>Kepanitiaan: <strong class="text-dark">{{ $summary['total_kepanitiaan_label'] }}</strong></span>
            <span class="d-inline-flex align-items-center gap-1.5"><span class="rounded-1 d-inline-block" style="width: 9px; height: 9px; background: #64748b;"></span>Insidentil: <strong class="text-dark">{{ $summary['total_insidentil_label'] }}</strong></span>
        </div>
    </div>

    <div class="tab-content">
        <!-- TAB 1: PER STAFF -->
        <div class="tab-pane fade show active" id="tabStaffAbk" role="tabpanel">
            <div class="px-3 px-md-4 py-2.5 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.81rem;">
                @if($isLeaderRekap ?? false)
                    <div class="d-flex align-items-center gap-2 text-secondary">
                        <span>Tampilkan</span>
                        <select id="abkPageLength" class="form-select form-select-sm fw-semibold" style="width: auto; min-width: 68px; border-color: #cbd5e1;">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="-1">Semua</option>
                        </select>
                        <span>baris</span>
                    </div>
                @else
                    <div class="text-secondary fw-medium">Ringkasan jam kerja tersertifikasi</div>
                @endif
                <div class="text-muted" style="font-size: 0.77rem;">
                    <i class="bi bi-check-circle-fill me-1" style="color: #046B26;"></i>Hanya menghitung kegiatan berstatus <strong>Disetujui / Selesai</strong>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table rk-table align-middle" id="tableAbkStaff">
                    <thead>
                        <tr class="text-center align-middle">
                            <th rowspan="2" class="py-2.5" style="width: 46px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">No</th>
                            <th rowspan="2" class="text-start py-2.5 px-3" style="min-width: 230px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">Staff &amp; Unit</th>
                            <th colspan="3" class="py-2 fw-bold" style="background-color: #FED802 !important; color: #034418 !important; border: 1px solid #e5c100;">Rincian Jam Kerja</th>
                            <th colspan="2" class="py-2 fw-bold" style="background-color: #024B1A !important; color: #fff !important; border: 1px solid #023b15;">Capaian (Target {{ $targetJam }} Jam)</th>
                            <th rowspan="2" class="text-start py-2.5 px-3" style="min-width: 230px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">Status &amp; Rekomendasi</th>
                            <th rowspan="2" class="py-2.5" style="width: 84px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">Detail</th>
                        </tr>
                        <tr class="text-center align-middle" style="font-size: 0.73rem;">
                            <th class="py-2 fw-semibold" style="min-width: 88px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Rutinitas</th>
                            <th class="py-2 fw-semibold" style="min-width: 88px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Kepanitiaan</th>
                            <th class="py-2 fw-semibold" style="min-width: 84px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Insidentil</th>
                            <th class="py-2 fw-semibold" style="min-width: 96px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Total Jam</th>
                            <th class="py-2 fw-semibold" style="min-width: 130px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Rasio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffRows as $idx => $row)
                            @php
                                $u = $row['user'];
                                $wRutin = min(100, $row['rasio_rutinitas']);
                                $wPanitia = min(max(0, 100 - $wRutin), $row['rasio_kepanitiaan']);
                                $wInsid = min(max(0, 100 - $wRutin - $wPanitia), $row['rasio_insidentil']);
                            @endphp
                            <tr class="abk-staff-row">
                                <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                                <td class="px-3">
                                    <div class="fw-bold text-dark lh-sm">{{ $u->name }}</div>
                                    <div class="mt-0.5" style="color: #046B26; font-weight: 600; font-size: 0.75rem;">{{ $u->jabatan ?: 'Staf' }}</div>
                                    <div class="text-muted" style="font-size: 0.71rem;">
                                        {{ $row['unit_label'] }}
                                        @if($row['pending_count'] > 0)
                                            &middot; <span style="color: #b45309; font-weight: 600;">{{ $row['pending_count'] }} menunggu validasi</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($row['rutinitas_detik'] > 0)
                                        <span class="fw-semibold" style="color: #046B26;">{{ $row['rutinitas_label'] }}</span>
                                    @else
                                        <span class="text-muted opacity-50">-</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($row['kepanitiaan_detik'] > 0)
                                        <span class="fw-semibold" style="color: #854d0e;">{{ $row['kepanitiaan_label'] }}</span>
                                    @else
                                        <span class="text-muted opacity-50">-</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($row['insidentil_detik'] > 0)
                                        <span class="fw-medium text-secondary">{{ $row['insidentil_label'] }}</span>
                                    @else
                                        <span class="text-muted opacity-50">-</span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold text-nowrap {{ $row['total_detik'] > 0 ? 'text-dark' : 'text-muted' }}">
                                    {{ $row['total_label'] }}
                                </td>
                                <td class="px-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.74rem; font-variant-numeric: tabular-nums;">
                                        <span class="fw-bold {{ $row['rasio_total'] > 100 ? 'text-danger' : ($row['rasio_total'] >= 70 ? 'text-success' : 'text-secondary') }}">
                                            {{ number_format($row['rasio_total'], 1, ',', '.') }}%
                                        </span>
                                        <span class="text-muted" style="font-size: 0.68rem;">Rutin {{ number_format($row['rasio_rutinitas'], 0) }}%</span>
                                    </div>
                                    <div class="rk-bar-track" title="Rutinitas {{ $row['rasio_rutinitas'] }}%, Kepanitiaan {{ $row['rasio_kepanitiaan'] }}%, Insidentil {{ $row['rasio_insidentil'] }}%">
                                        <div class="rk-bar-rutin" style="width: {{ $wRutin }}%;"></div>
                                        <div class="rk-bar-panitia" style="width: {{ $wPanitia }}%;"></div>
                                        <div class="rk-bar-insidentil" style="width: {{ $wInsid }}%;"></div>
                                    </div>
                                </td>
                                <td class="px-3">
                                    <span class="abk-badge {{ $row['badge_class'] }}">{{ $row['status_label'] }}</span>
                                    <div class="text-muted mt-1" style="font-size: 0.73rem; line-height: 1.35;">{{ $row['rekomendasi'] }}</div>
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-sm bg-white px-2.5 py-1 rounded-2 fw-semibold btn-abk-detail text-nowrap"
                                            style="border: 1px solid {{ $row['approved_count'] > 0 ? '#046B26' : '#cbd5e1' }}; color: {{ $row['approved_count'] > 0 ? '#046B26' : '#64748b' }}; font-size: 0.75rem;"
                                            data-name="{{ $u->name }}"
                                            data-jabatan="{{ $u->jabatan ?: 'Staf' }}"
                                            data-unit="{{ $row['unit_label'] }}"
                                            data-total="{{ $row['total_label'] }}"
                                            data-target="{{ $row['target_label'] }}"
                                            data-tasks='@json($row["detail_tasks"])'
                                            title="Lihat daftar kegiatan {{ $u->name }}">
                                        <i class="bi bi-list-ul me-1"></i>{{ $row['approved_count'] }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold">Tidak ada data staf untuk filter ini</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-3 px-md-4 py-3 bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2" id="abkPaginationFooter">
                <div class="small text-muted" id="abkPaginationInfo">Menampilkan 0 staf</div>
                <nav aria-label="Navigasi halaman">
                    <ul class="pagination pagination-sm mb-0" id="abkPaginationControls"></ul>
                </nav>
            </div>
        </div>

        <!-- TAB 2: FORMASI UNIT -->
        @if($isLeaderRekap ?? false)
        <div class="tab-pane fade" id="tabUnitFormasi" role="tabpanel">
            <div class="p-3 p-md-4">
                <div class="p-3 rounded-2 mb-3 d-flex align-items-start gap-2.5" style="background-color: #E8F5EC; border: 1px solid #bbf7d0; color: #034418; font-size: 0.81rem;">
                    <i class="bi bi-info-circle-fill mt-0.5 flex-shrink-0" style="color: #046B26;"></i>
                    <div>
                        <strong>Dasar Perhitungan Formasi:</strong>
                        Kebutuhan staf ideal dihitung dari <code>Total Jam Rutinitas Unit &divide; Target ({{ $targetJam }} jam)</code>. Kegiatan kepanitiaan jangka panjang (3–5 bulan) dihitung berdasarkan sesi aktual periode berjalan agar keputusan formasi tetap akurat.
                    </div>
                </div>

                <div class="table-responsive border rounded-2">
                    <table class="table rk-table align-middle">
                        <thead>
                            <tr class="text-center">
                                <th class="py-2.5 px-3 text-start" style="min-width: 170px; background-color: #046B26 !important; color: #fff !important;">Unit OTK</th>
                                <th class="py-2.5" style="width: 90px; background-color: #046B26 !important; color: #fff !important;">Staf</th>
                                <th class="py-2.5" style="width: 110px; background-color: #046B26 !important; color: #fff !important;">Kapasitas</th>
                                <th class="py-2.5" style="width: 130px; background-color: #046B26 !important; color: #fff !important;">Rutinitas</th>
                                <th class="py-2.5" style="width: 130px; background-color: #046B26 !important; color: #fff !important;">Total</th>
                                <th class="py-2.5" style="width: 115px; background-color: #046B26 !important; color: #fff !important;">Ideal</th>
                                <th class="py-2.5 px-3 text-start" style="min-width: 250px; background-color: #046B26 !important; color: #fff !important;">Kesimpulan Formasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($unitAnalysis as $uRow)
                                @php
                                    $uBadgeClass = match($uRow['level']) {
                                        'danger' => 'abk-badge-danger',
                                        'warning' => 'abk-badge-warning',
                                        'info' => 'abk-badge-info',
                                        'success' => 'abk-badge-success',
                                        default => 'abk-badge-muted',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-3 fw-bold text-dark">{{ $uRow['unit'] }}</td>
                                    <td class="text-center fw-bold text-nowrap">{{ $uRow['jumlah_staf'] }} org</td>
                                    <td class="text-center text-muted text-nowrap">{{ $uRow['kapasitas_label'] }}</td>
                                    <td class="text-center text-nowrap">
                                        <span class="fw-semibold" style="color: #046B26;">{{ $uRow['rutinitas_label'] }}</span>
                                        <div class="text-muted" style="font-size: 0.71rem;">{{ number_format($uRow['rasio_rutinitas'], 1, ',', '.') }}%</div>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="fw-bold text-dark">{{ $uRow['total_label'] }}</span>
                                        <div class="text-muted" style="font-size: 0.71rem;">{{ number_format($uRow['rasio_total'], 1, ',', '.') }}%</div>
                                    </td>
                                    <td class="text-center fw-bold text-nowrap">{{ number_format($uRow['kebutuhan_ideal'], 1, ',', '.') }} org</td>
                                    <td class="px-3">
                                        <span class="abk-badge {{ $uBadgeClass }}">{{ $uRow['kesimpulan'] }}</span>
                                        <div class="text-muted mt-1" style="font-size: 0.73rem;">{{ $uRow['catatan'] }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal Rincian Kegiatan Staff -->
<div class="modal fade" id="modalAbkStaffDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="abkDetailName" style="font-size: 1rem;">Rincian Kegiatan</h5>
                    <div id="abkDetailMeta" style="font-size: 0.76rem; color: #dcfce7;"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="abkDetailBody"></div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@if($isLeaderRekap ?? false)
<!-- Modal Pengaturan Custom Status & Rekomendasi -->
<div class="modal fade" id="modalStatusSettings" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form id="formStatusSettings" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem;">
                        <i class="bi bi-sliders me-2"></i>Pengaturan Status &amp; Rekomendasi
                    </h5>
                    <div style="font-size: 0.76rem; color: #dcfce7;">
                        Sesuaikan label status, kalimat rekomendasi, dan batas persentase beban kerja
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive border rounded-2">
                    <table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;">
                        <thead>
                            <tr style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <th class="py-2.5 px-3 fw-bold text-dark" style="min-width: 210px;">Label Status</th>
                                <th class="py-2.5 px-2 fw-bold text-dark" style="min-width: 280px;">Kalimat Rekomendasi</th>
                                <th class="py-2.5 px-2 text-center fw-bold text-dark" style="width: 120px;">Min. Total (%)</th>
                                <th class="py-2.5 px-2 text-center fw-bold text-dark" style="width: 130px;">Min. Rutinitas (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($statusSettings ?? collect()) as $sCode => $sObj)
                                @php
                                    $needRutin = in_array($sCode, ['overload_kritis', 'overload_ringan'], true);
                                    $isUnderload = $sCode === 'underload';
                                @endphp
                                <tr class="status-setting-row" data-code="{{ $sCode }}">
                                    <td class="py-2.5 px-3">
                                        <input type="text" class="form-control form-control-sm fw-semibold input-st-label"
                                               value="{{ $sObj->label }}" maxlength="100" required>
                                    </td>
                                    <td class="py-2.5 px-2">
                                        <input type="text" class="form-control form-control-sm input-st-rekom"
                                               value="{{ $sObj->rekomendasi }}" maxlength="255" required>
                                    </td>
                                    <td class="py-2.5 px-2 text-center">
                                        <input type="number" step="1" min="0" max="500"
                                               class="form-control form-control-sm text-center fw-bold input-st-total"
                                               value="{{ (float) $sObj->min_rasio_total }}"
                                               {{ $isUnderload ? 'readonly' : '' }}>
                                    </td>
                                    <td class="py-2.5 px-2 text-center">
                                        <input type="number" step="1" min="0" max="500"
                                               class="form-control form-control-sm text-center input-st-rutin"
                                               value="{{ (float) $sObj->min_rasio_rutinitas }}"
                                               {{ !$needRutin ? 'readonly' : '' }}>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="small text-muted mt-2">
                    <i class="bi bi-info-circle me-1"></i>Urutan evaluasi: <strong>Overload Kritis</strong> &rarr; <strong>Overload Ringan</strong> &rarr; <strong>Overload Temporer</strong> &rarr; <strong>Sesuai Target</strong> &rarr; sisanya masuk kategori terakhir.
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex flex-wrap justify-content-between gap-2">
                <button type="button" id="btnResetStatusSettings" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Bawaan
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSaveStatusSettings" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Pengaturan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Switcher Periode Mode
    const formFilter = document.getElementById('formAbkFilter');
    const modeInput = document.getElementById('inputPeriodeMode');
    document.querySelectorAll('.rk-segmented button[data-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (modeInput) modeInput.value = this.getAttribute('data-mode');
            if (formFilter) formFilter.submit();
        });
    });

    // 2. Client-side Pagination (Default 10)
    const pageLenEl = document.getElementById('abkPageLength');
    const infoEl = document.getElementById('abkPaginationInfo');
    const controlsEl = document.getElementById('abkPaginationControls');
    const footerEl = document.getElementById('abkPaginationFooter');
    const rows = Array.from(document.querySelectorAll('#tableAbkStaff tbody tr.abk-staff-row'));
    let currentPage = 1;

    function renderAbkPage() {
        if (rows.length === 0) {
            if (footerEl) footerEl.classList.add('d-none');
            return;
        }
        const len = parseInt(pageLenEl?.value || '10', 10);
        const effLen = len === -1 ? rows.length : len;
        const totalPages = Math.max(1, Math.ceil(rows.length / effLen));
        if (currentPage > totalPages) currentPage = totalPages;

        const start = (currentPage - 1) * effLen;
        const end = Math.min(start + effLen, rows.length);

        rows.forEach((tr, i) => {
            tr.classList.toggle('d-none', i < start || i >= end);
        });

        if (infoEl) {
            infoEl.textContent = `Menampilkan ${start + 1} sampai ${end} dari ${rows.length} staf`;
        }

        if (controlsEl) {
            controlsEl.innerHTML = '';
            const addBtn = (label, page, disabled, active) => {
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
                a.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (disabled || active) return;
                    currentPage = page;
                    renderAbkPage();
                });
                li.appendChild(a);
                controlsEl.appendChild(li);
            };

            addBtn('&laquo;', 1, currentPage === 1, false);
            addBtn('&lsaquo;', currentPage - 1, currentPage === 1, false);
            const maxBtns = 5;
            let s = Math.max(1, currentPage - 2);
            let e = Math.min(totalPages, s + maxBtns - 1);
            s = Math.max(1, e - maxBtns + 1);
            for (let p = s; p <= e; p++) addBtn(String(p), p, false, p === currentPage);
            addBtn('&rsaquo;', currentPage + 1, currentPage === totalPages, false);
            addBtn('&raquo;', totalPages, currentPage === totalPages, false);
        }
    }

    if (pageLenEl) {
        pageLenEl.addEventListener('change', () => {
            currentPage = 1;
            renderAbkPage();
        });
    }
    renderAbkPage();

    // 3. Modal Rincian Kegiatan Staff
    const detailModalEl = document.getElementById('modalAbkStaffDetail');
    const detailNameEl = document.getElementById('abkDetailName');
    const detailMetaEl = document.getElementById('abkDetailMeta');
    const detailBodyEl = document.getElementById('abkDetailBody');

    function escHtml(str) {
        return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    let currentDetailTasks = [];
    let currentDetailSort = 'desc';

    function renderDetailTasksTable() {
        if (!detailBodyEl) return;
        if (currentDetailTasks.length === 0) {
            detailBodyEl.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>Belum ada kegiatan berstatus Disetujui atau Selesai pada periode ini.</div>';
            return;
        }

        const sorted = [...currentDetailTasks].sort((a, b) => {
            const cmp = String(a.tanggal_iso || '').localeCompare(String(b.tanggal_iso || ''));
            if (cmp !== 0) return currentDetailSort === 'asc' ? cmp : -cmp;
            return currentDetailSort === 'asc' ? (a.id - b.id) : (b.id - a.id);
        });

        const sortIcon = currentDetailSort === 'desc' ? 'bi-sort-down' : 'bi-sort-up';
        const sortLabel = currentDetailSort === 'desc' ? 'Terbaru' : 'Terlama';

        let html = `<div class="table-responsive border rounded-2"><table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;">
            <thead><tr class="bg-light">
                <th class="py-2 px-3 text-nowrap">
                    <button type="button" id="btnToggleDetailSort" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold text-dark d-inline-flex align-items-center gap-1" title="Klik untuk balik urutan tanggal (DESC / ASC)">
                        <span>Tanggal</span>
                        <i class="bi ${sortIcon}" style="color: #046B26;"></i>
                        <span class="fw-normal text-muted" style="font-size: 0.72rem;">(${sortLabel})</span>
                    </button>
                </th>
                <th class="py-2">Kegiatan</th>
                <th class="py-2 text-center">Kategori</th>
                <th class="py-2 px-3 text-end">Durasi</th>
            </tr></thead><tbody>`;

        sorted.forEach(t => {
            const katStyle = t.kategori === 'Kepanitiaan'
                ? 'background:#FEF9C3;color:#854d0e;border:1px solid #fde047;'
                : (t.kategori === 'Insidentil'
                    ? 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;'
                    : 'background:#E8F5EC;color:#046B26;border:1px solid #bbf7d0;');
            html += `<tr>
                <td class="px-3 text-nowrap text-muted">${escHtml(t.tanggal)}</td>
                <td class="fw-medium text-dark">${escHtml(t.uraian)}</td>
                <td class="text-center"><span class="badge rounded-2" style="${katStyle}">${escHtml(t.kategori)}</span></td>
                <td class="px-3 text-end fw-bold text-nowrap" style="color:#046B26;">${escHtml(t.durasi_label)}</td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        detailBodyEl.innerHTML = html;

        document.getElementById('btnToggleDetailSort')?.addEventListener('click', function () {
            currentDetailSort = currentDetailSort === 'desc' ? 'asc' : 'desc';
            renderDetailTasksTable();
        });
    }

    document.querySelectorAll('.btn-abk-detail').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const name = this.getAttribute('data-name');
            const jab = this.getAttribute('data-jabatan');
            const unit = this.getAttribute('data-unit');
            const total = this.getAttribute('data-total');
            const target = this.getAttribute('data-target');
            let tasks = [];
            try { tasks = JSON.parse(this.getAttribute('data-tasks') || '[]'); } catch (e) {}

            if (detailNameEl) detailNameEl.textContent = name;
            if (detailMetaEl) detailMetaEl.textContent = `${jab} · ${unit} · Total Disetujui: ${total} / Target ${target}`;

            currentDetailTasks = tasks;
            currentDetailSort = 'desc';
            renderDetailTasksTable();

            bootstrap.Modal.getOrCreateInstance(detailModalEl).show();
        });
    });

    // 4. Simpan / Reset Pengaturan Custom Status & Rekomendasi
    const formStatusSettings = document.getElementById('formStatusSettings');
    const btnSaveStatus = document.getElementById('btnSaveStatusSettings');
    const btnResetStatus = document.getElementById('btnResetStatusSettings');
    const statusCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    if (formStatusSettings) {
        formStatusSettings.addEventListener('submit', function (e) {
            e.preventDefault();
            const items = [];
            document.querySelectorAll('.status-setting-row').forEach(function (tr) {
                items.push({
                    code: tr.getAttribute('data-code'),
                    label: tr.querySelector('.input-st-label')?.value?.trim() || '',
                    rekomendasi: tr.querySelector('.input-st-rekom')?.value?.trim() || '',
                    min_rasio_total: parseFloat(tr.querySelector('.input-st-total')?.value || '0'),
                    min_rasio_rutinitas: parseFloat(tr.querySelector('.input-st-rutin')?.value || '0'),
                });
            });

            const origHtml = btnSaveStatus.innerHTML;
            btnSaveStatus.disabled = true;
            btnSaveStatus.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

            fetch('{{ route('rekapitulasi.status-settings.save') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': statusCsrf
                },
                body: JSON.stringify({ items: items })
            })
            .then(r => r.json())
            .then(res => {
                btnSaveStatus.disabled = false;
                btnSaveStatus.innerHTML = origHtml;
                if (res.success) {
                    bootstrap.Modal.getInstance(document.getElementById('modalStatusSettings'))?.hide();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Disimpan', text: res.message, confirmButtonColor: '#046B26' })
                            .then(() => window.location.reload());
                    } else {
                        window.location.reload();
                    }
                } else {
                    alert(res.message || 'Gagal menyimpan pengaturan.');
                }
            })
            .catch(() => {
                btnSaveStatus.disabled = false;
                btnSaveStatus.innerHTML = origHtml;
                alert('Terjadi kesalahan jaringan.');
            });
        });
    }

    if (btnResetStatus) {
        btnResetStatus.addEventListener('click', function () {
            if (!confirm('Kembalikan seluruh label status, rekomendasi, dan batas persentase ke bawaan?')) return;
            fetch('{{ route('rekapitulasi.status-settings.save') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': statusCsrf
                },
                body: JSON.stringify({ reset_defaults: 1 })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) window.location.reload();
                else alert(res.message || 'Gagal mereset pengaturan.');
            });
        });
    }
});
</script>
@endpush
