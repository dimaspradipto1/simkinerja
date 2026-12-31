@extends('layouts.dashboard.template')

@section('content')
<style>
    .abk-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .abk-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }
    .abk-kpi-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 18px;
    }
    .abk-kpi-label {
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 4px;
    }
    .abk-kpi-num {
        font-size: 1.45rem;
        font-weight: 700;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .abk-mode-pills .btn {
        font-size: 0.81rem;
        font-weight: 600;
        border-radius: 8px;
        padding: 6px 14px;
    }
    .abk-mode-pills .btn-mode-active {
        background-color: #046B26;
        border-color: #046B26;
        color: #ffffff;
    }
    .abk-mode-pills .btn-mode-idle {
        background-color: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }
    .abk-mode-pills .btn-mode-idle:hover {
        border-color: #046B26;
        color: #046B26;
        background-color: #f0fdf4;
    }
    .abk-bar-track {
        height: 7px;
        width: 100%;
        min-width: 105px;
        background-color: #e2e8f0;
        border-radius: 99px;
        overflow: hidden;
        display: flex;
    }
    .abk-bar-rutin { background-color: #046B26; height: 100%; }
    .abk-bar-panitia { background-color: #FED802; height: 100%; }
    .abk-bar-insidentil { background-color: #64748b; height: 100%; }

    .abk-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .abk-badge-success { background-color: #E8F5EC; color: #046B26; border: 1px solid #bbf7d0; }
    .abk-badge-danger  { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .abk-badge-warning { background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; }
    .abk-badge-info    { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .abk-badge-muted   { background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

    .abk-nav-tabs .nav-link {
        font-size: 0.86rem;
        font-weight: 600;
        color: #475569;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 10px 18px;
        background: transparent;
    }
    .abk-nav-tabs .nav-link.active {
        color: #046B26;
        border-bottom-color: #046B26;
        background: transparent;
    }
    @media (max-width: 991.98px) {
        .abk-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .abk-kpi-grid { grid-template-columns: 1fr; }
    }
</style>

<!-- Header Halaman -->
<div class="pagetitle d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="fw-bold mb-1" style="color: #046B26; font-size: 1.55rem; letter-spacing: -0.3px;">
            <i class="bi bi-bar-chart-steps me-2" style="color: #046B26;"></i>Rekapitulasi Beban Kerja
        </h1>
        <nav>
            <ol class="breadcrumb mb-0" style="font-size: 0.84rem;">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Rekapitulasi Kinerja &amp; Formasi Staf</li>
            </ol>
        </nav>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        @if($isLeaderRekap ?? false)
            <button type="button"
                    class="btn btn-sm bg-white fw-semibold px-3 py-2 rounded-2 border d-inline-flex align-items-center gap-1.5"
                    style="border-color: #046B26; color: #046B26; font-size: 0.83rem;"
                    data-bs-toggle="modal" data-bs-target="#modalStatusSettings"
                    title="Ubah teks Status, Rekomendasi & batas persentase sesuai kebutuhan">
                <i class="bi bi-sliders"></i>
                <span>Atur Status &amp; Rekomendasi</span>
            </button>
        @endif
        <a href="{{ route('rekapitulasi.index') }}" class="btn btn-sm btn-outline-secondary bg-white text-dark fw-semibold px-3 py-2 rounded-2 border" style="border-color: #cbd5e1; font-size: 0.83rem;">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
        </a>
        <a href="{{ route('rekapitulasi.export-abk-excel', request()->all()) }}"
           class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-2 d-inline-flex align-items-center gap-1.5"
           style="background-color: #046B26; border-color: #046B26; font-size: 0.84rem;">
            <i class="bi bi-file-earmark-excel-fill"></i>
            <span>Export Excel</span>
        </a>
    </div>
</div>

<!-- Filter & Period Control Card -->
<div class="abk-card p-4 mb-4">
    <form method="GET" action="{{ route('rekapitulasi.index') }}" id="formAbkFilter">
        <input type="hidden" name="periode_mode" id="inputPeriodeMode" value="{{ $periodeMode }}">

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3 border-bottom">
            <div class="abk-mode-pills d-flex flex-wrap align-items-center gap-1.5">
                <button type="button" class="btn {{ $periodeMode === 'bulanan' ? 'btn-mode-active' : 'btn-mode-idle' }}" data-mode="bulanan">
                    <i class="bi bi-calendar-month me-1"></i>Bulanan
                </button>
                <button type="button" class="btn {{ $periodeMode === 'mingguan' ? 'btn-mode-active' : 'btn-mode-idle' }}" data-mode="mingguan">
                    <i class="bi bi-calendar-week me-1"></i>Mingguan (30 Jam)
                </button>
                <button type="button" class="btn {{ $periodeMode === 'semester' ? 'btn-mode-active' : 'btn-mode-idle' }}" data-mode="semester">
                    <i class="bi bi-mortarboard me-1"></i>Periode Akademik
                </button>
            </div>

            <div class="d-flex align-items-center gap-2 small">
                <span class="badge rounded-2 px-2.5 py-1.5 fw-semibold" style="background-color: #FEF9C3; color: #034418; border: 1px solid #fde047;">
                    <i class="bi bi-clock me-1" style="color: #046B26;"></i>Target: {{ $targetJam }} jam ({{ $workingDays }} hari &times; {{ $jamPerHari }} jam)
                </span>
            </div>
        </div>

        <div class="row g-3 align-items-end">
            <!-- Pemilih Periode Dinamis -->
            <div class="col-lg-4 col-md-6">
                @if($periodeMode === 'mingguan')
                    <label class="form-label small fw-bold text-dark mb-1">
                        Rentang Minggu: <span style="color: #046B26;">{{ $startDate->translatedFormat('d M Y') }} s/d {{ $endDate->translatedFormat('d M Y') }}</span>
                    </label>
                    <div class="input-group input-group-sm">
                        <a href="{{ route('rekapitulasi.index', array_merge(request()->all(), ['periode_mode' => 'mingguan', 'week_start' => $prevWeekStart])) }}"
                           class="btn btn-outline-secondary bg-white" title="Minggu Sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                        <input type="date" name="week_start" class="form-control text-center fw-semibold" value="{{ $weekStart }}" onchange="this.form.submit()">
                        <a href="{{ route('rekapitulasi.index', array_merge(request()->all(), ['periode_mode' => 'mingguan', 'week_start' => $nextWeekStart])) }}"
                           class="btn btn-outline-secondary bg-white" title="Minggu Berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>
                @elseif($periodeMode === 'bulanan')
                    <label class="form-label small fw-bold text-dark mb-1">Bulan &amp; Tahun</label>
                    <div class="input-group input-group-sm">
                        <select name="bulan" class="form-select fw-semibold" onchange="this.form.submit()">
                            @foreach($daftarBulan as $num => $nama)
                                <option value="{{ $num }}" {{ (int)$bulan === $num ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                        <select name="tahun" class="form-select fw-semibold" style="max-width: 95px;" onchange="this.form.submit()">
                            @for($y = now()->year - 2; $y <= now()->year + 2; $y++)
                                <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                @else
                    <label class="form-label small fw-bold text-dark mb-1">Periode Akademik</label>
                    <select name="periode_akademik_id" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                        @foreach($periodeAkademiks as $pa)
                            <option value="{{ $pa->id }}" {{ (int)$selectedPeriodeId === (int)$pa->id ? 'selected' : '' }}>
                                {{ $pa->nama_periode }} {{ $pa->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <!-- Filter Unit OTK, Status Beban & Cari Staff (Khusus Pimpinan / Admin) -->
            @if($isLeaderRekap ?? false)
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1">Unit OTK</label>
                    <select name="unit" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Unit ({{ $availableUnits->count() }})</option>
                        @foreach($availableUnits as $uName)
                            <option value="{{ $uName }}" {{ $selectedUnit === $uName ? 'selected' : '' }}>{{ $uName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1">Status Beban</label>
                    <select name="status_beban" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $selectedStatusBeban === 'all' ? 'selected' : '' }}>Semua Status</option>
                        @foreach(($statusSettings ?? collect()) as $sCode => $sObj)
                            <option value="{{ $sCode }}" {{ $selectedStatusBeban === $sCode ? 'selected' : '' }}>{{ $sObj->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1">Cari Staff</label>
                    <div class="input-group input-group-sm">
                        <input type="search" name="search" class="form-control" value="{{ $searchKeyword }}" placeholder="Nama, jabatan, NUP...">
                        <button type="submit" class="btn text-white" style="background-color: #046B26; border-color: #046B26;">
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
    $stKritis = ($statusSettings ?? collect())->get('overload_kritis');
    $stTemp = ($statusSettings ?? collect())->get('overload_temporer');
    $stUnder = ($statusSettings ?? collect())->get('underload');
    $minIdealPct = (float) ($stIdeal->min_rasio_total ?? 70);
    $maxIdealPct = (float) ($stTemp->min_rasio_total ?? 100);
@endphp
<!-- Executive KPI Strip (Khusus Pimpinan / Admin) -->
<div class="abk-kpi-grid mb-4">
    <div class="abk-kpi-box">
        <div class="abk-kpi-label">{{ $stIdeal->label ?? 'Sesuai Target' }} ({{ $minIdealPct }}–{{ $maxIdealPct }}%)</div>
        <div class="abk-kpi-num" style="color: #046B26;">{{ $summary['ideal_count'] }} <span class="fs-6 fw-normal text-muted">/ {{ $summary['total_staff'] }} staf</span></div>
        <div class="small text-muted mt-1" style="font-size: 0.74rem;">{{ $stIdeal->rekomendasi ?? 'Beban kerja sehat & proporsional' }}</div>
    </div>
    <div class="abk-kpi-box">
        <div class="abk-kpi-label">Overload Struktural (&gt; {{ $maxIdealPct }}%)</div>
        <div class="abk-kpi-num text-danger">{{ $summary['overload_struktural_count'] }} <span class="fs-6 fw-normal text-muted">staf</span></div>
        <div class="small text-muted mt-1" style="font-size: 0.74rem;">Dasar redistribusi atau tambahan staf</div>
    </div>
    <div class="abk-kpi-box">
        <div class="abk-kpi-label">{{ $stTemp->label ?? 'Overload Temporer' }}</div>
        <div class="abk-kpi-num" style="color: #b45309;">{{ $summary['overload_temporer_count'] }} <span class="fs-6 fw-normal text-muted">staf</span></div>
        <div class="small text-muted mt-1" style="font-size: 0.74rem;">{{ $stTemp->rekomendasi ?? 'Lonjakan musiman SK, belum perlu rekrut tetap' }}</div>
    </div>
    <div class="abk-kpi-box">
        <div class="abk-kpi-label">{{ $stUnder->label ?? 'Underload' }} (&lt; {{ $minIdealPct }}%)</div>
        <div class="abk-kpi-num text-secondary">{{ $summary['underload_count'] }} <span class="fs-6 fw-normal text-muted">staf</span></div>
        <div class="small text-muted mt-1" style="font-size: 0.74rem;">{{ $stUnder->rekomendasi ?? 'Siap menerima limpahan tugas unit' }}</div>
    </div>
</div>
@endif

<!-- Main Card with 2 Tabs -->
<div class="abk-card overflow-hidden mb-4">
    <div class="px-4 pt-2 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav abk-nav-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabStaffAbk" type="button" role="tab">
                    <i class="bi bi-people-fill me-1.5"></i>{{ ($isLeaderRekap ?? false) ? 'Rekapitulasi per Staff (' . $staffRows->count() . ')' : 'Rekapitulasi Capaian Saya' }}
                </button>
            </li>
            @if($isLeaderRekap ?? false)
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUnitFormasi" type="button" role="tab">
                        <i class="bi bi-building-check me-1.5"></i>Analisis Formasi Unit ({{ $unitAnalysis->count() }})
                    </button>
                </li>
            @endif
        </ul>

        <div class="d-flex flex-wrap align-items-center gap-3 pb-2 pb-md-0" style="font-size: 0.74rem; color: #475569;">
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width: 10px; height: 10px; background: #046B26;"></span>Rutinitas: <strong>{{ $summary['total_rutinitas_label'] }}</strong></span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width: 10px; height: 10px; background: #FED802; border: 1px solid #d4b200;"></span>Kepanitiaan: <strong>{{ $summary['total_kepanitiaan_label'] }}</strong></span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width: 10px; height: 10px; background: #64748b;"></span>Insidentil: <strong>{{ $summary['total_insidentil_label'] }}</strong></span>
        </div>
    </div>

    <div class="tab-content">
        <!-- TAB 1: REKAPITULASI BEBAN KERJA PER STAFF -->
        <div class="tab-pane fade show active" id="tabStaffAbk" role="tabpanel">
            <div class="px-4 py-2.5 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.82rem;">
                <div class="d-flex align-items-center gap-2 text-secondary">
                    <span>Tampilkan</span>
                    <select id="abkPageLength" class="form-select form-select-sm fw-semibold" style="width: auto; min-width: 70px;">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="-1">Semua</option>
                    </select>
                    <span>staf &middot; Periode: <strong class="text-dark">{{ $periodeLabel }}</strong></span>
                </div>
                <div class="text-muted small">
                    <i class="bi bi-check-circle-fill me-1" style="color: #046B26;"></i>Hanya menghitung kegiatan berstatus <strong>Disetujui / Selesai</strong>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.83rem;" id="tableAbkStaff">
                    <thead>
                        <tr class="text-center align-middle">
                            <th rowspan="2" class="py-2.5" style="width: 48px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">No</th>
                            <th rowspan="2" class="text-start py-2.5 px-3" style="min-width: 240px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">Nama Staff &amp; Unit OTK</th>
                            <th colspan="3" class="py-2 fw-bold" style="background-color: #FED802 !important; color: #034418 !important; border: 1px solid #e5c100;">Rincian Jam Kerja Aktual</th>
                            <th colspan="3" class="py-2 fw-bold" style="background-color: #024B1A !important; color: #fff !important; border: 1px solid #023b15;">Capaian vs Target ({{ $targetJam }} Jam)</th>
                            <th rowspan="2" class="py-2.5 px-3" style="min-width: 225px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">Status &amp; Rekomendasi</th>
                            <th rowspan="2" class="py-2.5" style="width: 92px; background-color: #046B26 !important; color: #fff !important; border: 1px solid #03541e;">Rincian</th>
                        </tr>
                        <tr class="text-center align-middle" style="font-size: 0.74rem;">
                            <th class="py-2 fw-semibold" style="min-width: 95px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Rutinitas</th>
                            <th class="py-2 fw-semibold" style="min-width: 95px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Kepanitiaan</th>
                            <th class="py-2 fw-semibold" style="min-width: 90px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Insidentil</th>
                            <th class="py-2 fw-semibold" style="min-width: 100px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Total Jam</th>
                            <th class="py-2 fw-semibold" style="min-width: 72px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Target</th>
                            <th class="py-2 fw-semibold" style="min-width: 130px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Rasio &amp; Proporsi</th>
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
                                    <div class="fw-bold text-dark">{{ $u->name }}</div>
                                    <div class="small" style="color: #046B26; font-weight: 600; font-size: 0.76rem;">{{ $u->jabatan ?: 'Staf' }}</div>
                                    <div class="text-muted" style="font-size: 0.71rem;">
                                        {{ $row['unit_label'] }}
                                        @if($row['pending_count'] > 0)
                                            &bull; <span style="color: #b45309; font-weight: 600;">{{ $row['pending_count'] }} menunggu validasi</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center fw-semibold text-nowrap" style="color: #046B26;">{{ $row['rutinitas_label'] }}</td>
                                <td class="text-center text-nowrap" style="color: #854d0e;">{{ $row['kepanitiaan_label'] }}</td>
                                <td class="text-center text-nowrap text-secondary">{{ $row['insidentil_label'] }}</td>
                                <td class="text-center fw-bold text-dark text-nowrap">{{ $row['total_label'] }}</td>
                                <td class="text-center text-muted text-nowrap">{{ $row['target_label'] }}</td>
                                <td class="px-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.74rem;">
                                        <span class="fw-bold {{ $row['rasio_total'] > 100 ? 'text-danger' : ($row['rasio_total'] >= 70 ? 'text-success' : 'text-secondary') }}">
                                            {{ number_format($row['rasio_total'], 1, ',', '.') }}%
                                        </span>
                                        <span class="text-muted" style="font-size: 0.69rem;">Rutin {{ number_format($row['rasio_rutinitas'], 0) }}%</span>
                                    </div>
                                    <div class="abk-bar-track" title="Rutinitas {{ $row['rasio_rutinitas'] }}% · Kepanitiaan {{ $row['rasio_kepanitiaan'] }}% · Insidentil {{ $row['rasio_insidentil'] }}%">
                                        <div class="abk-bar-rutin" style="width: {{ $wRutin }}%;"></div>
                                        <div class="abk-bar-panitia" style="width: {{ $wPanitia }}%;"></div>
                                        <div class="abk-bar-insidentil" style="width: {{ $wInsid }}%;"></div>
                                    </div>
                                </td>
                                <td class="px-3">
                                    <span class="abk-badge {{ $row['badge_class'] }} mb-1">{{ $row['status_label'] }}</span>
                                    <div class="text-muted" style="font-size: 0.73rem; line-height: 1.35;">{{ $row['rekomendasi'] }}</div>
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-success bg-white px-2.5 py-1 rounded-2 fw-semibold btn-abk-detail text-nowrap"
                                            style="border-color: #046B26; color: #046B26; font-size: 0.75rem;"
                                            data-name="{{ $u->name }}"
                                            data-jabatan="{{ $u->jabatan ?: 'Staf' }}"
                                            data-unit="{{ $row['unit_label'] }}"
                                            data-total="{{ $row['total_label'] }}"
                                            data-target="{{ $row['target_label'] }}"
                                            data-tasks='@json($row["detail_tasks"])'>
                                        <i class="bi bi-list-ul me-1"></i>{{ $row['approved_count'] }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold">Tidak ada data staf untuk filter ini</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2" id="abkPaginationFooter">
                <div class="small text-muted" id="abkPaginationInfo">Menampilkan 0 staf</div>
                <nav aria-label="Navigasi halaman rekapitulasi">
                    <ul class="pagination pagination-sm mb-0" id="abkPaginationControls"></ul>
                </nav>
            </div>
        </div>

        <!-- TAB 2: ANALISIS FORMASI KEBUTUHAN STAF PER UNIT -->
        <div class="tab-pane fade" id="tabUnitFormasi" role="tabpanel">
            <div class="p-4">
                <div class="p-3 rounded-2 mb-3 d-flex align-items-start gap-2.5" style="background-color: #E8F5EC; border: 1px solid #bbf7d0; color: #034418; font-size: 0.82rem;">
                    <i class="bi bi-info-circle-fill mt-0.5 flex-shrink-0" style="color: #046B26;"></i>
                    <div>
                        <strong>Metodologi Keputusan Formasi SDM (Anti Salah Rekrutmen):</strong>
                        Kebutuhan Staf Ideal dihitung dari <code>Total Jam Rutinitas Unit &divide; Target Jam ({{ $targetJam }} jam)</code>. Beban <strong>Kepanitiaan</strong> (termasuk SK jangka panjang 3–5 bulan seperti KRS) hanya dihitung pada sesi aktivitas aktual periode berjalan dan tidak dijadikan dasar penambahan pegawai tetap.
                    </div>
                </div>

                <div class="table-responsive border rounded-2">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.84rem;">
                        <thead>
                            <tr class="text-center" style="background-color: #046B26; color: #ffffff;">
                                <th class="py-2.5 px-3 text-start" style="background-color: #046B26 !important; color: #fff !important;">Unit Kerja OTK</th>
                                <th class="py-2.5" style="background-color: #046B26 !important; color: #fff !important;">Jumlah Staf</th>
                                <th class="py-2.5" style="background-color: #046B26 !important; color: #fff !important;">Kapasitas Unit</th>
                                <th class="py-2.5" style="background-color: #046B26 !important; color: #fff !important;">Realisasi Rutinitas</th>
                                <th class="py-2.5" style="background-color: #046B26 !important; color: #fff !important;">Realisasi Total</th>
                                <th class="py-2.5" style="background-color: #046B26 !important; color: #fff !important;">Kebutuhan Ideal</th>
                                <th class="py-2.5 px-3 text-start" style="min-width: 260px; background-color: #046B26 !important; color: #fff !important;">Kesimpulan &amp; Rekomendasi</th>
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
                                    <td class="text-center fw-bold">{{ $uRow['jumlah_staf'] }} org</td>
                                    <td class="text-center text-muted text-nowrap">{{ $uRow['kapasitas_label'] }}</td>
                                    <td class="text-center text-nowrap">
                                        <span class="fw-semibold" style="color: #046B26;">{{ $uRow['rutinitas_label'] }}</span>
                                        <div class="text-muted" style="font-size: 0.71rem;">{{ number_format($uRow['rasio_rutinitas'], 1, ',', '.') }}%</div>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="fw-bold text-dark">{{ $uRow['total_label'] }}</span>
                                        <div class="text-muted" style="font-size: 0.71rem;">{{ number_format($uRow['rasio_total'], 1, ',', '.') }}%</div>
                                    </td>
                                    <td class="text-center fw-bold">{{ number_format($uRow['kebutuhan_ideal'], 1, ',', '.') }} org</td>
                                    <td class="px-3">
                                        <span class="abk-badge {{ $uBadgeClass }} mb-1">{{ $uRow['kesimpulan'] }}</span>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $uRow['catatan'] }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Drill-Down Rincian Kegiatan Staff -->
<div class="modal fade" id="modalAbkStaffDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="abkDetailName" style="font-size: 1rem;">Rincian Kegiatan Staff</h5>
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
                        <i class="bi bi-sliders me-2"></i>Pengaturan Custom Status &amp; Rekomendasi
                    </h5>
                    <div style="font-size: 0.76rem; color: #dcfce7;">
                        Sesuaikan istilah label status, kalimat rekomendasi, dan batas persentase beban kerja
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive border rounded-2">
                    <table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;">
                        <thead>
                            <tr style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <th class="py-2.5 px-3 fw-bold text-dark" style="width: 230px;">Label Status</th>
                                <th class="py-2.5 px-2 fw-bold text-dark">Kalimat Rekomendasi</th>
                                <th class="py-2.5 px-2 text-center fw-bold text-dark" style="width: 125px;">Min. Total (%)</th>
                                <th class="py-2.5 px-2 text-center fw-bold text-dark" style="width: 135px;">Min. Rutinitas (%)</th>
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
                    <i class="bi bi-info-circle me-1"></i>Urutan evaluasi: <strong>Overload Kritis</strong> &rarr; <strong>Overload Ringan</strong> &rarr; <strong>Overload Temporer</strong> &rarr; <strong>Sesuai Target</strong> &rarr; sisanya masuk kategori terakhir (<strong>Underload</strong>).
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between">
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
    // 1. Switcher Periode Mode (Mingguan / Bulanan / Semester)
    const formFilter = document.getElementById('formAbkFilter');
    const modeInput = document.getElementById('inputPeriodeMode');
    document.querySelectorAll('.abk-mode-pills button[data-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (modeInput) modeInput.value = this.getAttribute('data-mode');
            if (formFilter) formFilter.submit();
        });
    });

    // 2. Client-side Pagination untuk Tabel Staff (Default 10)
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

    // 3. Modal Drill-Down Rincian Kegiatan Staff
    const detailModalEl = document.getElementById('modalAbkStaffDetail');
    const detailNameEl = document.getElementById('abkDetailName');
    const detailMetaEl = document.getElementById('abkDetailMeta');
    const detailBodyEl = document.getElementById('abkDetailBody');

    function escHtml(str) {
        return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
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

            if (detailBodyEl) {
                if (tasks.length === 0) {
                    detailBodyEl.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>Belum ada kegiatan berstatus Disetujui / Selesai pada periode ini.</div>';
                } else {
                    let html = '<div class="table-responsive border rounded-2"><table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;"><thead><tr class="bg-light"><th class="py-2 px-3">Tanggal</th><th class="py-2">Kegiatan</th><th class="py-2 text-center">Kategori</th><th class="py-2 px-3 text-end">Durasi</th></tr></thead><tbody>';
                    tasks.forEach(t => {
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
                }
            }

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
