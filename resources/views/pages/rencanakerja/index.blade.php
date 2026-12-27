@extends('layouts.dashboard.template')

@section('page-style-class', 'menu-page-rencana-kerja')
@section('content')

<style>
    /* Styling tabel dan header presisi seperti contoh referensi */
    #rencanakerja-table {
        border: 1px solid #cbd5e1 !important;
        border-collapse: collapse !important;
        width: 100% !important;
    }
    #rencanakerja-table thead,
    body.menu-page-rencana-kerja #rencanakerja-table > thead {
        display: table-header-group !important;
        background-color: #046B26 !important;
    }
    #rencanakerja-table thead th,
    body.menu-page-rencana-kerja #rencanakerja-table > thead > tr > th {
        background-color: #046B26 !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        font-size: 0.85rem !important;
        border: 1px solid #03541e !important;
        padding: 12px 10px !important;
        vertical-align: middle !important;
        letter-spacing: 0.2px;
    }
    #rencanakerja-table tbody td,
    body.menu-page-rencana-kerja #rencanakerja-table > tbody > tr > td {
        border: 1px solid #e2e8f0 !important;
        vertical-align: middle !important;
        padding: 10px 12px !important;
        background-color: #ffffff;
    }
    #rencanakerja-table tbody tr:hover td {
        background-color: #f8fafc !important;
    }
    #rencanakerja-table tbody tr.group-header-row td {
        background-color: #f8fafc !important;
        border-top: 1px solid #cbd5e1 !important;
        border-bottom: 1px solid #cbd5e1 !important;
        padding: 9px 14px !important;
    }
    body.menu-page-rencana-kerja .card-header-green {
        background: linear-gradient(135deg, #046B26 0%, #03541e 100%) !important;
    }
    body.menu-page-rencana-kerja .btn-filter-pill.btn-filter-pill-proyek {
        color: #046B26;
        border-color: #bbf7d0 !important;
    }
    body.menu-page-rencana-kerja .btn-filter-pill.btn-filter-pill-proyek i {
        color: #046B26;
    }
    body.menu-page-rencana-kerja .btn-filter-pill.active,
    body.menu-page-rencana-kerja .btn-filter-pill.active i,
    body.menu-page-rencana-kerja .btn-filter-pill.active span {
        background-color: #046B26 !important;
        border-color: #046B26 !important;
        color: #ffffff !important;
    }
    body.menu-page-rencana-kerja .pagination .page-item.active .page-link {
        background-color: #046B26 !important;
        border-color: #046B26 !important;
        color: #ffffff !important;
    }
    body.menu-page-rencana-kerja .btn-voice-modern {
        background: #FED802 !important;
        color: #046B26 !important;
        font-weight: 700 !important;
        border: none !important;
        box-shadow: 0 1px 3px rgba(4, 107, 38, 0.25) !important;
    }
    body.menu-page-rencana-kerja .btn-voice-modern:hover {
        background: #ebd002 !important;
        color: #03541e !important;
    }

    /* Dropdown Sub-Kegiatan styling (solid UIS green #046B26, clean & structured) */
    .rk-btn-toggle-sub {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.72rem;
        font-weight: 600;
        color: #046B26;
        background-color: #f0fdf4;
        border: 1px solid #86efac;
        border-radius: 6px;
        padding: 2px 9px;
        line-height: 1.45;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .rk-btn-toggle-sub:hover,
    .rk-btn-toggle-sub.is-open {
        background-color: #046B26;
        border-color: #046B26;
        color: #ffffff;
    }
    .rk-btn-toggle-sub .rk-chevron-icon {
        display: inline-block;
        font-size: 0.68rem;
        transition: transform 0.18s ease;
    }
    .rk-btn-toggle-sub.is-open .rk-chevron-icon {
        transform: rotate(90deg);
    }
    #rencanakerja-table tbody tr.rk-sub-dropdown-row {
        display: none;
    }
    #rencanakerja-table tbody tr.rk-sub-dropdown-row.is-visible {
        display: table-row;
    }
    #rencanakerja-table tbody tr.rk-sub-dropdown-row td {
        background-color: #f8fbf9 !important;
        padding-top: 8px !important;
        padding-bottom: 8px !important;
    }
    #rencanakerja-table tbody tr.rk-sub-dropdown-row:hover td {
        background-color: #f0f7f2 !important;
    }
    #rencanakerja-table tbody tr.rk-sub-dropdown-row td:first-child {
        box-shadow: inset 3px 0 0 #046B26;
    }
    #rencanakerja-table tbody tr.rk-sub-dropdown-row td:nth-child(4) {
        padding-left: 24px !important;
    }
    .rk-sub-title-wrap {
        display: flex;
        align-items: center;
        gap: 7px;
    }
    .rk-tree-branch {
        display: inline-block;
        width: 11px;
        height: 11px;
        border-left: 2px solid #046B26;
        border-bottom: 2px solid #046B26;
        border-bottom-left-radius: 3px;
        margin-top: -5px;
        flex-shrink: 0;
        opacity: 0.75;
    }
    .rk-sub-pill {
        display: inline-flex;
        align-items: center;
        font-size: 0.66rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #046B26;
        background-color: #e6f4ea;
        border: 1px solid #bbf7d0;
        border-radius: 4px;
        padding: 1px 5px;
        flex-shrink: 0;
    }
    .rk-btn-add-sub {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 0.72rem;
        font-weight: 600;
        color: #046B26;
        background-color: #ffffff;
        border: 1px solid #86efac;
        border-radius: 6px;
        padding: 2px 9px;
        text-decoration: none;
        line-height: 1.45;
        transition: all 0.15s ease;
    }
    .rk-btn-add-sub:hover {
        background-color: #046B26;
        border-color: #046B26;
        color: #ffffff;
    }
    .rk-pinned-badge {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 0.67rem;
        font-weight: 700;
        color: #046B26;
        background-color: #e6f4ea;
        border: 1px solid #bbf7d0;
        border-radius: 5px;
        padding: 1px 6px;
        vertical-align: middle;
    }
    .rk-btn-pin {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background-color: #ffffff;
        color: #94a3b8;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }
    .rk-btn-pin:hover {
        border-color: #046B26;
        color: #046B26;
        background-color: #f0fdf4;
    }
    .rk-btn-pin.is-pinned {
        background-color: #046B26;
        border-color: #046B26;
        color: #ffffff;
    }
    .rk-btn-pin.is-pinned:hover {
        background-color: #03541e;
        border-color: #03541e;
        color: #ffffff;
    }
</style>


<div class="pagetitle">
    @if(request('from') === 'layanan' || request()->filled('jabatan'))
        @php
            $jbtUpper = strtoupper(request('jabatan', ''));
            $titleLayanan = 'Layanan LPTI';
            if (str_contains($jbtUpper, 'TROUBLESHOOTING')) {
                $titleLayanan = 'Layanan Dukungan Teknis';
            } elseif (str_contains($jbtUpper, 'PROGRAMMER')) {
                $titleLayanan = 'Pengembangan dan Pemeliharaan Aplikasi';
            } elseif (str_contains($jbtUpper, 'INFRASTRUKTUR') || str_contains($jbtUpper, 'JARINGAN')) {
                $titleLayanan = 'Pengelolaan Infrastruktur dan Jaringan';
            } elseif (str_contains($jbtUpper, 'SISTEM INFORMASI')) {
                $titleLayanan = 'Pengembangan Sistem Informasi dan Aplikasi';
            } elseif (str_contains($jbtUpper, 'KEPALA')) {
                $titleLayanan = 'Manajemen LPTI';
            }
        @endphp
        <h1>{{ $titleLayanan }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                <li class="breadcrumb-item">Modul Layanan</li>
                <li class="breadcrumb-item">Layanan LPTI</li>
                <li class="breadcrumb-item active">{{ $titleLayanan }}</li>
            </ol>
        </nav>
    @else
        <h1>Rutinitas</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Rutinitas</li>
            </ol>
        </nav>
    @endif
</div><!-- End Page Title -->

<section class="section">
    <input type="hidden" id="filter-jabatan" value="{{ request('jabatan', '') }}">

    @if(isset($pendingRequests) && $pendingRequests->isNotEmpty())
    <!-- Section: Permohonan Perpanjangan Waktu Masuk -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="p-3 p-sm-3.5 rounded-3 shadow-xs" style="background-color: #fffdf5; border: 1px solid #fde68a; border-left: 5px solid #f59e0b; width: 100%; max-width: 100%; box-sizing: border-box;">
                <!-- Header Banner -->
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2.5 pb-2 border-bottom" style="border-color: #fef08a !important;">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-danger rounded-pill px-2.5 py-1 fw-bold shadow-2xs" style="font-size: 0.78rem;">
                            <i class="bi bi-bell-fill me-1"></i> {{ $pendingRequests->count() }} Permohonan Masuk
                        </span>
                        <span class="text-dark small fw-semibold">Tugas melewati estimasi dan membutuhkan persetujuan perpanjangan waktu:</span>
                    </div>
                </div>

                <!-- List of Items -->
                <div class="d-flex flex-column gap-3">
                    @foreach($pendingRequests as $pr)
                    @php
                        $rReason = $pr->estimasi_unlock_reason;
                        $tujuanPimpinan = null;
                        if (preg_match('/^\[Tujuan:\s*([^\]]+)\]\s*(.*)$/s', $rReason, $mMatches)) {
                            $tujuanPimpinan = $mMatches[1];
                            $rReason = $mMatches[2];
                        }
                    @endphp
                    <div class="p-3 bg-white rounded-3 border shadow-2xs" style="border-color: #fed7aa !important; width: 100%; max-width: 100%; box-sizing: border-box;">
                        <!-- 1. Header: Pegawai & Timestamp -->
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2 pb-2 border-bottom border-light-subtle">
                            <div class="d-flex align-items-center gap-2">
                                <div class="d-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width: 34px; height: 34px; font-size: 1rem;">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <span class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $pr->user->name ?? '-' }}</span>
                                        @if(!empty($pr->user->jabatan))
                                            <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.68rem; padding: 2px 6px;">{{ $pr->user->jabatan }}</span>
                                        @endif
                                    </div>
                                    <div class="text-muted d-flex align-items-center gap-1 mt-0.5" style="font-size: 0.72rem;">
                                        <i class="bi bi-clock"></i>
                                        <span>{{ \Carbon\Carbon::parse($pr->estimasi_unlock_requested_at)->diffForHumans() }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Uraian Tugas -->
                        <div class="mb-2.5" style="word-break: break-word;">
                            <div class="d-flex align-items-baseline gap-1.5">
                                <span class="badge bg-primary text-white flex-shrink-0" style="font-size: 0.68rem; padding: 3px 6px; border-radius: 4px;">Tugas</span>
                                <span class="fw-bold text-dark" style="font-size: 0.88rem; line-height: 1.45;">{{ $pr->uraian_tugas }}</span>
                            </div>
                        </div>

                        <!-- 3. Tujuan & Kendala -->
                        <div class="d-flex flex-column gap-1.5 mb-2.5" style="font-size: 0.78rem;">
                            @if($tujuanPimpinan)
                                <div class="d-flex align-items-center gap-2 p-1.5 px-2.5 rounded-2 bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.76rem;">
                                    <i class="bi bi-person-badge-fill flex-shrink-0"></i>
                                    <span class="text-truncate">Tujuan: <strong>{{ $tujuanPimpinan }}</strong></span>
                                </div>
                            @endif
                            <div class="d-flex align-items-start gap-2 p-1.5 px-2.5 rounded-2 bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.76rem; word-break: break-word;">
                                <i class="bi bi-exclamation-circle-fill flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <span class="fw-bold me-1">Kendala:</span>
                                    <span class="text-dark fw-medium">{{ strip_tags($rReason) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- 4. Tombol di Bawah -->
                        <div class="pt-2 border-top" style="border-color: #f1f5f9 !important;">
                            @if(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isPimpinanRektorat() || auth()->user()->isPimpinanUnit()))
                            <button type="button" 
                                    class="btn btn-warning btn-sm w-100 fw-bold d-flex align-items-center justify-content-center text-dark shadow-2xs" 
                                    style="background-color: #ffc107; border-color: #ffc107; padding: 8px 14px; font-size: 0.85rem; border-radius: 7px;"
                                    data-id="{{ $pr->id }}" 
                                    data-uraian="{{ e($pr->uraian_tugas) }}" 
                                    data-pegawai="{{ e($pr->user->name ?? '-') }}" 
                                    data-reason="{{ e($pr->estimasi_unlock_reason) }}" 
                                    data-tgl-selesai="{{ e($pr->estimasi_tanggal_selesai ?? date('Y-m-d')) }}" 
                                    data-jam-selesai="{{ e($pr->estimasi_jam_selesai ? substr($pr->estimasi_jam_selesai, 0, 5) : '23:59') }}" 
                                    data-route="{{ route('rencana-kerja.approve-extension', $pr->id) }}" 
                                    onclick="window.openApproveExtensionModal(this)">
                                <i class="bi bi-clock-history me-2 fs-6"></i>
                                <span>Beri Perpanjangan Waktu</span>
                            </button>
                            @else
                            <div class="text-center text-muted small py-1" style="font-size: 0.75rem;">
                                <i class="bi bi-hourglass-split me-1 text-warning"></i> Menunggu Persetujuan Pimpinan
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Bottom Section: Checklist Tugas -->
    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow-sm border-0">
                <div class="card-header-green d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                    <div class="header-title-text d-flex align-items-center gap-2 flex-wrap text-white py-1">
                        <i class="bi bi-calendar-check-fill text-warning me-1" style="font-size: 1.15rem;"></i>
                        <span class="fw-bold text-white fs-6 mb-0">{{ (request('from') === 'layanan' || request()->filled('jabatan')) ? 'Layanan' : 'Rutinitas' }}</span>
                        <span class="text-white d-none d-sm-inline">:</span>
                        <span id="judul-jabatan" class="fw-semibold" style="color: #f1f5f9; font-size: 0.95rem;">
                            {{ $judulJabatan ?? (auth()->user()->jabatan ? auth()->user()->jabatan . ' - ' . auth()->user()->name : auth()->user()->name) }}
                        </span>
                    </div>
                    <div class="header-action-group d-flex align-items-center gap-2 flex-wrap flex-sm-nowrap me-auto me-xl-0">
                        <div class="filter-status-modern" title="Filter checklist berdasarkan kategori">
                            <i class="bi bi-tag-fill text-warning" style="font-size: 0.85rem;"></i>
                            <span class="small fw-semibold text-secondary text-nowrap d-none d-xxl-inline" style="font-size: 0.78rem;">Kategori:</span>
                            <select id="filter-kategori" class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark p-0 pe-3 shadow-none">
                                <option value="">Semua Kategori</option>
                                <option value="Rencana Kerja">Rutinitas</option>
                                <option value="Insidentil">Insidentil</option>
                                <option value="Kepanitiaan">Kepanitiaan</option>
                            </select>
                        </div>
                        <div class="filter-status-modern" title="Filter checklist berdasarkan status">
                            <i class="bi bi-funnel-fill text-success" style="font-size: 0.85rem;"></i>
                            <span class="small fw-semibold text-secondary text-nowrap d-none d-xxl-inline" style="font-size: 0.78rem;">Status:</span>
                            <select id="filter-status" class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark p-0 pe-3 shadow-none">
                                <option value="">Semua Status</option>
                                <option value="has_sub">Proyek / Sub-Kegiatan</option>
                                <option value="Disetujui">Disetujui / Selesai</option>
                                <option value="Menunggu Validasi">Menunggu Validasi</option>
                                <option value="Perlu Revisi">Perlu Revisi</option>
                                <option value="Proses">Proses / Berjalan</option>
                                <option value="Belum Dimulai">Belum Dimulai</option>
                            </select>
                        </div>
                        <button type="button" id="btn-voice-rencanakerja" class="btn btn-header-action btn-voice-modern" title="Dengarkan / Perintah Suara">
                            <i class="bi bi-volume-up-fill me-1.5"></i>
                            <span>Suara</span>
                        </button>
                        <button type="button" class="btn btn-header-action btn-light-modern" data-bs-toggle="modal" data-bs-target="#modalImportExcel" title="Import Rutinitas dari Excel">
                            <i class="bi bi-file-earmark-excel-fill text-success me-1.5"></i>
                            <span>Import Excel</span>
                        </button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <!-- Quick Status Filter Pills & Batch Action Toolbar -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                        <div class="d-flex flex-wrap align-items-center gap-2" id="filter-status-pills">
                            <button type="button" class="btn btn-sm btn-filter-pill active fw-semibold shadow-2xs" data-status="">
                                <i class="bi bi-grid-fill me-1"></i> Semua (<span id="count-status-all">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-filter-pill btn-filter-pill-proyek fw-semibold shadow-2xs bg-white border" data-status="has_sub">
                                <i class="bi bi-diagram-3-fill me-1"></i> Proyek / Sub-Kegiatan (<span id="count-status-hassub">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-filter-pill fw-semibold shadow-2xs bg-white border text-success" data-status="Disetujui">
                                <i class="bi bi-patch-check-fill me-1 text-success"></i> Disetujui (<span id="count-status-selesai">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-filter-pill fw-semibold shadow-2xs bg-white border" data-status="Menunggu Validasi" style="color: #b45309 !important;">
                                <i class="bi bi-clock-history me-1" style="color: #d97706 !important;"></i> Menunggu Validasi (<span id="count-status-menunggu">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-filter-pill fw-semibold shadow-2xs bg-white border" data-status="Perlu Revisi" style="color: #c2410c !important;">
                                <i class="bi bi-exclamation-circle-fill me-1" style="color: #ea580c !important;"></i> Perlu Revisi (<span id="count-status-revisi">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-filter-pill fw-semibold shadow-2xs bg-white border text-primary" data-status="Proses">
                                <i class="bi bi-hourglass-split me-1 text-primary"></i> Berjalan / Jeda (<span id="count-status-proses">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-filter-pill fw-semibold shadow-2xs bg-white border text-secondary" data-status="Belum Dimulai">
                                <i class="bi bi-dash-circle me-1 text-secondary"></i> Belum Dimulai (<span id="count-status-belum">0</span>)
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div id="selected-badge" class="badge border px-2.5 py-1.5 d-none align-items-center gap-1.5 fw-semibold" style="font-size: 0.8rem; background-color: #f1f5f9; color: #334155 !important; border-color: #cbd5e1 !important;">
                                <i class="bi bi-check2-square text-primary"></i> <span id="selected-count" class="text-dark fw-bold">0</span> <span style="color: #334155;">terpilih</span>
                            </div>
                            @if(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isPimpinanRektorat() || auth()->user()->isPimpinanUnit() || auth()->user()->subordinates()->exists()))
                            <button type="button" id="btn-batch-approve" class="btn btn-sm btn-success d-none fw-semibold shadow-2xs d-inline-flex align-items-center text-white" style="background-color: #046B26; border-color: #046B26; height: 34px;">
                                <i class="bi bi-check-all me-1 fs-6 text-white"></i> Setujui Terpilih
                            </button>
                            @endif
                            <button type="button" id="btn-bulk-delete" class="btn btn-sm btn-outline-danger d-none fw-semibold shadow-2xs d-inline-flex align-items-center" style="height: 34px;">
                                <i class="bi bi-trash-fill me-1"></i> Hapus Terpilih
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0 w-100" id="rencanakerja-table" style="border: 1px solid #cbd5e1; border-collapse: collapse;">
                            <thead style="background-color: #046B26 !important; color: #ffffff !important;">
                                <tr>
                                    <th width="35px" class="text-center align-middle" style="background-color: #046B26 !important; color: #ffffff !important; border: 1px solid #03541e; padding: 12px 6px;">
                                        <input type="checkbox" id="th-check-all" class="form-check-input" style="cursor: pointer; width: 16px; height: 16px;">
                                    </th>
                                    <th width="115px" class="text-center align-middle" style="background-color: #046B26 !important; color: #ffffff !important; font-weight: 600; font-size: 0.85rem; border: 1px solid #03541e; padding: 12px 10px;">Jam</th>
                                    <th width="135px" class="text-center align-middle" style="background-color: #046B26 !important; color: #ffffff !important; font-weight: 600; font-size: 0.85rem; border: 1px solid #03541e; padding: 12px 8px;">Total jam kerja</th>
                                    <th class="align-middle" style="background-color: #046B26 !important; color: #ffffff !important; font-weight: 600; font-size: 0.85rem; border: 1px solid #03541e; padding: 12px 14px;">Kegiatan</th>
                                    <th width="110px" class="text-center align-middle" style="background-color: #046B26 !important; color: #ffffff !important; font-weight: 600; font-size: 0.85rem; border: 1px solid #03541e; padding: 12px 10px;">Jenis</th>
                                    <th width="135px" class="text-center align-middle" style="background-color: #046B26 !important; color: #ffffff !important; font-weight: 600; font-size: 0.85rem; border: 1px solid #03541e; padding: 12px 10px;">Status</th>
                                    <th width="145px" class="text-center align-middle" style="background-color: #046B26 !important; color: #ffffff !important; font-weight: 600; font-size: 0.85rem; border: 1px solid #03541e; padding: 12px 10px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Import Excel -->
<div class="modal fade" id="modalImportExcel" tabindex="-1" aria-labelledby="modalImportExcelLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background-color: #2d6a4f;">
                <h5 class="modal-title fw-bold" id="modalImportExcelLabel">
                    <i class="bi bi-file-earmark-excel me-2"></i> Import Rutinitas Excel
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('rencana-kerja.import-excel') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="p-3 mb-3 rounded" style="background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                        <div class="d-flex align-items-start gap-2 mb-2">
                            <i class="bi bi-check-circle-fill text-success fs-5 mt-0.5"></i>
                            <div style="font-size: 0.88rem;" class="text-dark">
                                <span class="fw-bold text-success d-block mb-1">Sistem Dinamis Multi-Format:</span>
                                Anda dapat mengunggah <strong>File Hasil "Export Laporan"</strong> secara langsung, atau menggunakan <strong>Template Standar Excel</strong>. Sistem akan mendeteksi formatnya secara otomatis.
                            </div>
                        </div>
                        <div class="pt-2 border-top border-success-subtle d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span class="text-muted small"><i class="bi bi-info-circle me-1"></i>Belum punya format?</span>
                            <a href="{{ route('rencana-kerja.download-template') }}" class="btn btn-sm btn-outline-success fw-bold py-1 px-2.5" style="font-size: 0.82rem; border-radius: 6px;">
                                <i class="bi bi-download me-1"></i> Download Template Standar
                            </a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark mb-2">Periode Akademik Default <span class="text-muted fw-normal" style="font-size: 0.85rem;">(Opsional, jika di Excel kosong)</span></label>
                        <select name="periode_akademik_id" class="form-select bg-white">
                            <option value="">-- Otomatis Sesuai Data Excel --</option>
                            @if(isset($periodeAkademiks))
                                @foreach($periodeAkademiks as $p)
                                    <option value="{{ $p->id }}">{{ $p->formatted_ta ?? $p->nama_periode }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark mb-2">Pilih File Excel (.xlsx, .xls, .csv)</label>
                        <input type="file" name="file_excel" class="form-control bg-white" accept=".xlsx,.xls,.csv" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 text-white fw-bold" style="background-color: #046B26; border-color: #046B26;">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Quick Tag Rekan Kerja -->
<div class="modal fade" id="modalQuickTag" tabindex="-1" aria-labelledby="modalQuickTagLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background-color: #046B26;">
                <h5 class="modal-title fw-bold" id="modalQuickTagLabel">
                    <i class="bi bi-person-plus-fill me-2"></i> Tag Rekan Kerja
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="form-quick-tag" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary mb-1">Uraian Tugas</label>
                        <div id="quick-tag-uraian" class="fw-semibold text-dark p-2 bg-light border rounded" style="font-size: 0.95rem; word-break: break-word;"></div>
                    </div>
                    <div class="mb-3">
                        <label for="quick_tagged_users" class="form-label fw-bold text-dark mb-1">
                            Pilih Rekan Kerja <span class="text-danger">*</span>
                        </label>
                        <select name="tagged_users[]" id="quick_tagged_users" class="form-select select2-multiple" multiple="multiple" style="width: 100%;">
                            @foreach($usersWithJabatan as $u)
                                <option value="{{ $u->id }}">{{ $u->jabatan ?? '-' }} - {{ $u->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted small mt-1">Pilih satu atau beberapa rekan kerja untuk pengerjaan tugas yang sama.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 text-white fw-bold btn-save-quick-tag" style="background-color: #046B26; border-color: #046B26; height: 38px;">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Rencana Kerja (Pengganti Dropdown) -->
<div class="modal fade" id="modalDetailRencanaKerja" tabindex="-1" aria-labelledby="modalDetailRencanaKerjaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header text-white" style="background-color: #046B26;">
                <h5 class="modal-title fs-6 fw-bold text-white d-flex align-items-center gap-2" id="modalDetailRencanaKerjaLabel">
                    <i class="bi bi-card-checklist" style="color: #FED802 !important;"></i>
                    <span>Rincian Kegiatan</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-sm-4" id="modalDetailRencanaKerjaContent">
                <!-- Konten rincian akan dimuat melalui AJAX -->
            </div>
        </div>
    </div>
</div>
@include('partials.milestone-scripts')
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#btn-voice-rencanakerja').on('click', function() {
            let jabatanVal = $('#filter-jabatan').length ? $('#filter-jabatan').val() : '';
            let voiceText = "Halaman Laporan Kegiatan untuk " + (jabatanVal ? "jabatan " + jabatanVal : "{{ auth()->user()->name }}") + ". ";

            let taskItems = [];
            if (typeof table !== 'undefined' && table.rows) {
                let rowsData = table.rows({ search: 'applied' }).data();
                for (let i = 0; i < rowsData.length; i++) {
                    let rData = rowsData[i];
                    if (rData && rData.voice_narration) {
                        let parts = rData.voice_narration.split('|||');
                        let uraianTitle = parts[0] || '';
                        let detailsStr = parts[1] || '';
                        taskItems.push("Uraian Kerja " + (i + 1) + ": " + uraianTitle + ". " + detailsStr);
                    }
                }
            }

            // Fallback to DOM parsing if DataTables rows are empty or initializing
            if (taskItems.length === 0) {
                $('#rencanakerja-table tbody tr').each(function(idx) {
                    let row = $(this);
                    let taskTitle = row.find('.text-dark.fw-semibold, .fw-semibold.text-dark, .lh-sm').first().text().trim();
                    if (taskTitle) {
                        let textContent = row.text();
                        let no = idx + 1;
                        let uraianStr = "Uraian Kerja " + no + ": " + taskTitle + ". ";

                        // Estimasi
                        let estStr = "Estimasi: ";
                        let estMatch = textContent.match(/Estimasi Pelaksanaan:\s*([^\n\r\t]+)/i);
                        if (estMatch && estMatch[1] && estMatch[1].trim() !== '-') {
                            estStr += estMatch[1].trim() + ". ";
                        } else {
                            estStr += "Belum ada. ";
                        }

                        // Waktu Mulai
                        let mulaiStr = "Waktu mulai: ";
                        let mulaiMatch = textContent.match(/Waktu Mulai:\s*([^\n\r\t]+)/i);
                        if (mulaiMatch && mulaiMatch[1] && mulaiMatch[1].trim() !== '-') {
                            mulaiStr += mulaiMatch[1].trim() + ". ";
                        } else {
                            mulaiStr += "Belum dimulai. ";
                        }

                        // Waktu Selesai
                        let selesaiStr = "Waktu selesai: ";
                        let selesaiMatch = textContent.match(/Waktu Selesai:\s*([^\n\r\t]+)/i);
                        if (selesaiMatch && selesaiMatch[1] && selesaiMatch[1].trim() !== '-') {
                            selesaiStr += selesaiMatch[1].trim() + ". ";
                        } else {
                            selesaiStr += "Belum selesai. ";
                        }

                        // Durasi
                        let durasiStr = "Durasi: ";
                        let durasiMatch = textContent.match(/Total Durasi:\s*([^\n\r\t]+)/i);
                        if (durasiMatch && durasiMatch[1] && durasiMatch[1].trim() !== '-') {
                            durasiStr += durasiMatch[1].trim() + ". ";
                        } else {
                            durasiStr += "Belum ada. ";
                        }

                        // Target Durasi jika ada
                        let targetMatch = textContent.match(/Target Durasi:\s*([^\n\r\t]+)/i);
                        if (targetMatch && targetMatch[1] && targetMatch[1].trim() !== '-') {
                            durasiStr += "Target durasi " + targetMatch[1].trim() + ". ";
                        }

                        // Analisis & Ketepatan Waktu Real
                        let statusText = "Belum Dimulai";
                        if (textContent.includes("Selesai")) statusText = "Selesai";
                        else if (textContent.includes("Proses")) statusText = "Proses";

                        let analisisStr = "Analisis: ";
                        if (statusText === "Selesai") {
                            // Cek apakah ada indikator terlambat dari perbandingan tanggal
                            let isLate = false;
                            if (selesaiMatch && selesaiMatch[1] && estMatch && estMatch[1]) {
                                try {
                                    let sParts = selesaiMatch[1].match(/(\d{2})\/(\d{2})\/(\d{4})/);
                                    let eParts = estMatch[1].match(/(\d{2})\/(\d{2})\/(\d{4})/g);
                                    if (sParts && eParts && eParts.length > 0) {
                                        let lastEst = eParts[eParts.length - 1].match(/(\d{2})\/(\d{2})\/(\d{4})/);
                                        if (lastEst) {
                                            let sDate = new Date(sParts[3], sParts[2]-1, sParts[1]);
                                            let eDate = new Date(lastEst[3], lastEst[2]-1, lastEst[1]);
                                            if (sDate > eDate) isLate = true;
                                        }
                                    }
                                } catch (e) {}
                            }
                            if (isLate) {
                                analisisStr += "Selesai tetapi terlambat melewati estimasi target. ";
                            } else {
                                analisisStr += "Selesai tepat waktu. ";
                            }
                        } else if (statusText === "Proses") {
                            analisisStr += "Masih berproses. ";
                        } else {
                            analisisStr += "Belum dikerjakan. ";
                        }

                        // Link Eksternal Only
                        let hasLink = row.find('.bi-link-45deg, .bi-box-arrow-up-right').length > 0 || textContent.includes('Link External') || textContent.includes('http');
                        let linkStr = "Link eksternal: " + (hasLink ? "Ada link eksternal." : "Tidak ada link eksternal.") + " ";

                        taskItems.push(uraianStr + estStr + mulaiStr + selesaiStr + durasiStr + analisisStr + linkStr);
                    }
                });
            }

            if (taskItems.length > 0) {
                voiceText += "Menampilkan " + taskItems.length + " uraian kerja: " + taskItems.join(" ");

                // Combined Rekapitulasi Capaian Kinerja across ALL tasks in dataset
                let totalCount = taskItems.length;
                let selesaiCount = 0;
                let prosesCount = 0;
                let belumCount = 0;

                if (typeof window.latestOverallRekap !== 'undefined' && window.latestOverallRekap) {
                    totalCount = window.latestOverallRekap.total || taskItems.length;
                    selesaiCount = window.latestOverallRekap.selesai || 0;
                    prosesCount = window.latestOverallRekap.proses || 0;
                    belumCount = window.latestOverallRekap.belum || 0;
                } else if (typeof table !== 'undefined' && table.rows) {
                    let rowsData = table.rows().data();
                    totalCount = rowsData.length;
                    for (let i = 0; i < rowsData.length; i++) {
                        let rData = rowsData[i];
                        let txt = rData ? (rData.task_details || '') + (rData.voice_narration || '') : '';
                        if (txt.includes('Selesai')) selesaiCount++;
                        else if (txt.includes('Proses')) prosesCount++;
                        else belumCount++;
                    }
                }

                let percent = totalCount > 0 ? Math.round((selesaiCount / totalCount) * 100) : 0;
                let rekapStr = " Rekapitulasi keseluruhan capaian kinerja: Dari gabungan " + totalCount + " rencana kerja, sebanyak " + selesaiCount + " tugas telah selesai, " + prosesCount + " tugas sedang berproses, dan " + belumCount + " tugas belum dimulai. ";
                rekapStr += "Tingkat capaian kinerja Anda secara keseluruhan mencapai " + percent + " persen. ";

                if (percent >= 80) {
                    rekapStr += "Capaian kinerja Anda sangat bagus dan sangat memuaskan! Pertahankan prestasi kinerja luar biasa ini!";
                } else if (percent >= 50) {
                    rekapStr += "Capaian kinerja Anda sudah baik, mari tingkatkan penyelesaian tugas-tugas yang masih berproses!";
                } else {
                    rekapStr += "Capaian kinerja Anda perlu peningkatan dan percepatan agar seluruh target tugas dapat rampung tepat waktu!";
                }

                voiceText += rekapStr;
            } else {
                voiceText += "Belum ada rincian uraian kerja yang ditampilkan pada tabel.";
            }

            toggleSpeech(voiceText, 'btn-voice-rencanakerja', 'Suara');
        });

        function toggleSpeech(text, btnId, defaultText) {
            if (!('speechSynthesis' in window)) {
                alert('Peramban Anda belum mendukung fitur narasi suara.');
                return;
            }

            const btn = $('#' + btnId);

            if (window.speechSynthesis.speaking && !window.speechSynthesis.paused) {
                window.speechSynthesis.cancel();
                btn.removeClass('btn-danger').addClass('btn-warning').html('<i class="bi bi-volume-up-fill me-1"></i> ' + defaultText);
                return;
            }

            window.speechSynthesis.cancel();

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'id-ID';
            utterance.rate = 0.95;

            const voices = window.speechSynthesis.getVoices();
            const idVoice = voices.find(v => v.lang.includes('id') || v.lang.includes('ID'));
            if (idVoice) utterance.voice = idVoice;

            utterance.onstart = function() {
                btn.removeClass('btn-warning').addClass('btn-danger').html('<i class="bi bi-stop-fill me-1"></i> Stop');
            };

            utterance.onend = function() {
                btn.removeClass('btn-danger').addClass('btn-warning').html('<i class="bi bi-volume-up-fill me-1"></i> ' + defaultText);
            };

            utterance.onerror = function() {
                btn.removeClass('btn-danger').addClass('btn-warning').html('<i class="bi bi-volume-up-fill me-1"></i> ' + defaultText);
            };

            window.speechSynthesis.speak(utterance);
        }

        // Prevent Bootstrap 5 Modal focus trap from blocking Select2 search field input
        $(document).on('focusin', function(e) {
            if ($(e.target).closest('.select2-container').length) {
                e.stopImmediatePropagation();
            }
        });

        if ($('#filter-jabatan').is('select')) {
            $('#filter-jabatan').select2({
                theme: 'bootstrap-5',
                placeholder: "Cari & pilih jabatan - nama...",
                allowClear: true
            });
        }

        var table = $('#rencanakerja-table').DataTable({
            processing: true,
            serverSide: true,
            stateSave: false,
            ordering: false,
            autoWidth: false,
            ajax: {
                url: "{{ app()->environment('production') ? str_replace('http:', 'https:', route('rutinitas.index')) : route('rutinitas.index') }}",
                data: function(d) {
                    if ($('#filter-jabatan').length) {
                        d.jabatan = $('#filter-jabatan').val();
                    }
                    d.status = $('#filter-status').val();
                    d.kategori = $('#filter-kategori').val();
                    d.from = "{{ request('from', '') }}";
                }
            },
            columns: [
                { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false, className: 'text-center align-middle px-1', width: '35px' },
                { data: 'jam', name: 'jam', orderable: false, searchable: false, className: 'text-center align-middle small text-secondary text-nowrap px-2', width: '115px' },
                { data: 'total_jam', name: 'total_jam', orderable: false, searchable: false, className: 'text-center align-middle small text-dark fw-medium text-nowrap px-2', width: '135px' },
                { data: 'kegiatan', name: 'uraian_tugas', orderable: false, searchable: true, className: 'align-middle px-3 py-2 text-start' },
                { data: 'jenis', name: 'kategori', orderable: false, searchable: false, className: 'text-center align-middle px-2', width: '110px' },
                { data: 'status_badge', name: 'status', orderable: false, searchable: false, className: 'text-center align-middle px-2', width: '135px' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center align-middle text-nowrap px-2', width: '145px' },
                { data: 'date_group', name: 'date_group', visible: false, searchable: false },
                { data: 'durasi_detik_raw', name: 'durasi_detik_raw', visible: false, searchable: false }
            ],
            drawCallback: function(settings) {
                var api = this.api();
                var rows = api.rows({ page: 'current' }).nodes();
                var last = null;

                // Hitung ringkasan jumlah kegiatan dan total durasi jam per tanggal (persis seperti contoh)
                var dateStats = {};
                api.rows({ page: 'current' }).every(function() {
                    var data = this.data();
                    var grp = data.date_group || 'Kegiatan';
                    if (!dateStats[grp]) {
                        dateStats[grp] = { count: 0, seconds: 0 };
                    }
                    dateStats[grp].count += 1;
                    dateStats[grp].seconds += (parseInt(data.durasi_detik_raw) || 0);
                });

                api.column(7, { page: 'current' }).data().each(function(group, i) {
                    if (last !== group) {
                        var stats = dateStats[group] || { count: 0, seconds: 0 };
                        var hoursText = '0 jam';
                        if (stats.seconds > 0) {
                            var gh = Math.floor(stats.seconds / 3600);
                            var gm = Math.floor((stats.seconds % 3600) / 60);
                            if (gh > 0 && gm > 0) {
                                hoursText = gh + ' jam ' + gm + ' menit';
                            } else if (gh > 0) {
                                hoursText = gh + ' jam';
                            } else if (gm > 0) {
                                hoursText = gm + ' menit';
                            } else {
                                hoursText = '< 1 menit';
                            }
                        }
                        var summaryText = stats.count + ' kegiatan • ' + hoursText;

                        var isPinnedGroup = (group === 'Disematkan (Prioritas)');
                        var grpIcon = isPinnedGroup
                            ? '<i class="bi bi-pin-angle-fill me-2" style="color: #046B26;"></i>'
                            : '<i class="bi bi-calendar-event text-secondary me-2"></i>';
                        var grpBg = isPinnedGroup ? '#f0fdf4' : '#f8fafc';
                        var grpBorder = isPinnedGroup ? '#bbf7d0' : '#e2e8f0';

                        $(rows).eq(i).before(
                            '<tr class="group-header-row">' +
                                '<td colspan="7" class="py-2.5 px-3 align-middle" style="background-color: ' + grpBg + ' !important; border: 1px solid ' + grpBorder + ' !important;">' +
                                    '<div class="d-flex align-items-center text-dark" style="font-size: 0.85rem;">' +
                                        grpIcon +
                                        '<span class="fw-bold" style="color: ' + (isPinnedGroup ? '#046B26' : '#0f172a') + ';">' + (group || 'Kegiatan') + '</span>' +
                                        '<span class="group-summary-badge text-muted small ms-3 fw-normal" data-group-date="' + group + '" data-count="' + stats.count + '" data-base-seconds="' + stats.seconds + '" data-timestamp="' + Math.floor(Date.now() / 1000) + '">' + summaryText + '</span>' +
                                    '</div>' +
                                '</td>' +
                            '</tr>'
                        );
                        last = group;
                    }
                });

                // Render seluruh Sub-Kegiatan sebagai dropdown collapsible tepat di bawah Kegiatan Induknya
                // (meskipun tanggal sub-kegiatan berbeda-beda, tetap terikat di induknya).
                window.rkExpandedParents = window.rkExpandedParents || new Set();
                var activeSearch = (api.search() || '').trim();
                var activeStatusFilter = ($('#filter-status').val() || '').trim();

                api.rows({ page: 'current' }).every(function() {
                    var data = this.data();
                    if (!data.sub_rows_html) return;

                    var parentId = String(data.id);
                    var $parentTr = $(this.node());
                    var hasRunningSub = !!data.sub_has_running;
                    var shouldExpand = window.rkExpandedParents.has(parentId) || activeSearch.length > 0 || activeStatusFilter.length > 0 || hasRunningSub;

                    var $subNodes = $(data.sub_rows_html);
                    if (shouldExpand) {
                        $subNodes.addClass('is-visible');
                        $parentTr.find('.rk-btn-toggle-sub').addClass('is-open').attr('aria-expanded', 'true');
                    }
                    $parentTr.after($subNodes);
                });

                // Inisialisasi Live Ticker Durasi Dinamis tanpa refresh
                initLiveRunningTimers();
            },
            language: {
                search: "Cari Tugas:",
                lengthMenu: "Tampilkan _MENU_ data",
                zeroRecords: "Belum ada kegiatan / checklist tugas untuk filter ini",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ tugas",
                infoEmpty: "Tidak ada data"
            }
        });

        table.on('xhr.dt', function(e, settings, json, xhr) {
            if (json && json.overall_rekap) {
                window.latestOverallRekap = json.overall_rekap;
                $('#count-status-all').text(json.overall_rekap.total || 0);
                $('#count-status-hassub').text(json.overall_rekap.has_sub || 0);
                $('#count-status-selesai').text(json.overall_rekap.selesai || 0);
                $('#count-status-menunggu').text(json.overall_rekap.menunggu_validasi || 0);
                $('#count-status-revisi').text(json.overall_rekap.perlu_revisi || 0);
                $('#count-status-proses').text(json.overall_rekap.proses || 0);
                $('#count-status-belum').text(json.overall_rekap.belum || 0);
            }
        });

        // Sematkan / Lepas Sematan (Pin) Kegiatan Prioritas
        $(document).on('click', '.rk-btn-pin', function() {
            var $btn = $(this);
            var id = $btn.data('id');
            $btn.prop('disabled', true);

            $.ajax({
                url: "{{ url('rencana-kerja') }}/" + id + "/toggle-pin",
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(res) {
                    if (res && res.status === 'success') {
                        table.ajax.reload(null, false);
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal mengubah status sematan.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: msg, confirmButtonColor: '#046B26' });
                    } else {
                        alert(msg);
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });

        // Toggle dropdown Sub-Kegiatan di bawah Kegiatan Induk
        $(document).on('click', '.rk-btn-toggle-sub', function() {
            var $btn = $(this);
            var parentId = String($btn.data('parent-id'));
            window.rkExpandedParents = window.rkExpandedParents || new Set();

            var isOpen = $btn.hasClass('is-open');
            var $subRows = $('#rencanakerja-table tbody tr.rk-sub-dropdown-row[data-parent-id="' + parentId + '"]');

            if (isOpen) {
                $btn.removeClass('is-open').attr('aria-expanded', 'false');
                $subRows.removeClass('is-visible');
                window.rkExpandedParents.delete(parentId);
            } else {
                $btn.addClass('is-open').attr('aria-expanded', 'true');
                $subRows.addClass('is-visible');
                window.rkExpandedParents.add(parentId);
            }
        });

        // Filter Kategori Dropdown Change
        $('#filter-kategori').on('change', function() {
            table.ajax.reload();
        });

        // Filter Status Dropdown Change
        $('#filter-status').on('change', function() {
            var val = $(this).val();
            $('.btn-filter-pill').removeClass('active');
            $('.btn-filter-pill[data-status="' + val + '"]').addClass('active');
            table.ajax.reload();
        });

        // Filter Status Pills Click
        $('.btn-filter-pill').on('click', function() {
            var status = $(this).data('status');
            $('.btn-filter-pill').removeClass('active');
            $(this).addClass('active');
            $('#filter-status').val(status);
            table.ajax.reload();
        });

        if ($('#filter-jabatan').is('select')) {
            $('#filter-jabatan').on('change', function() {
                var selectedText = $(this).find('option:selected').text();
                var val = $(this).val();
                let ownTitle = "{{ auth()->user()->jabatan ? auth()->user()->jabatan . ' - ' . auth()->user()->name : auth()->user()->name }}";

                if (!val || val === '__own__') {
                    $('#judul-jabatan').text(ownTitle);
                } else if (val === '__all__' || val === 'all') {
                    $('#judul-jabatan').text('Semua Jabatan');
                } else {
                    $('#judul-jabatan').text(selectedText.trim());
                }

                if ($('#export_jabatan').length) {
                    $('#export_jabatan').val(val).trigger('change');
                }

                table.ajax.reload();
            });
        }

        // Multi Select & Bulk Delete State Management
        let selectedIds = new Set();

        function updateBulkDeleteButton() {
            let count = selectedIds.size;
            $('#selected-count').text(count);
            $('.selected-count-num').text(count);
            if (count > 0) {
                $('#btn-bulk-delete').removeClass('d-none');
                $('#btn-batch-approve').removeClass('d-none');
                $('#selected-badge').removeClass('d-none').addClass('d-inline-flex');
            } else {
                $('#btn-bulk-delete').addClass('d-none');
                $('#btn-batch-approve').addClass('d-none');
                $('#selected-badge').addClass('d-none').removeClass('d-inline-flex');
            }
        }

        // Toggle check-all
        $(document).on('change', '#check-all, #th-check-all', function() {
            let isChecked = $(this).is(':checked');
            $('#check-all, #th-check-all').prop('checked', isChecked);
            $('.select-row-checkbox').prop('checked', isChecked);
            $('.select-row-checkbox').each(function() {
                let val = parseInt($(this).val());
                if (isChecked) {
                    selectedIds.add(val);
                } else {
                    selectedIds.delete(val);
                }
            });
            updateBulkDeleteButton();
        });

        // Individual row checkbox change
        $(document).on('change', '.select-row-checkbox', function() {
            let val = parseInt($(this).val());
            if ($(this).is(':checked')) {
                selectedIds.add(val);
            } else {
                selectedIds.delete(val);
            }

            let totalOnPage = $('.select-row-checkbox').length;
            let checkedOnPage = $('.select-row-checkbox:checked').length;
            let allChecked = totalOnPage > 0 && totalOnPage === checkedOnPage;
            let indet = checkedOnPage > 0 && checkedOnPage < totalOnPage;
            $('#check-all, #th-check-all').prop('checked', allChecked);
            $('#check-all, #th-check-all').prop('indeterminate', indet);

            updateBulkDeleteButton();
        });

    function initTinyMCEEditors() {
        if (typeof tinymce !== 'undefined') {
            tinymce.remove('.tinymce-editor');
            tinymce.init({
                selector: '.tinymce-editor',
                height: 150,
                menubar: false,
                plugins: 'lists link table',
                toolbar: 'undo redo | bold italic underline | bullist numlist | removeformat',
                content_style: 'body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 13px; }',
                setup: function (editor) {
                    editor.on('change blur', function () {
                        editor.save();
                    });
                }
            });
        }
    }

    // Sync checkbox status on table redraw (pagination, search, reload)
    table.on('draw', function() {
        let totalOnPage = $('.select-row-checkbox').length;
        let checkedOnPage = 0;

        $('.select-row-checkbox').each(function() {
            let val = parseInt($(this).val());
            if (selectedIds.has(val)) {
                $(this).prop('checked', true);
                checkedOnPage++;
            } else {
                $(this).prop('checked', false);
            }
        });

        $('#check-all, #th-check-all').prop('checked', totalOnPage > 0 && totalOnPage === checkedOnPage);
        $('#check-all, #th-check-all').prop('indeterminate', checkedOnPage > 0 && checkedOnPage < totalOnPage);

        if ($('#selectAllToolbarRencanaKerja').length && $('#rencanakerja-table').length) {
            $('#selectAllToolbarRencanaKerja').insertBefore('#rencanakerja-table');
        }

        updateBulkDeleteButton();
        setTimeout(initTinyMCEEditors, 150);
    });

    // Re-init TinyMCE when a task collapse is shown to ensure correct rendering dimensions
    $(document).on('shown.bs.collapse', function (e) {
        if (typeof tinymce !== 'undefined') {
            $(e.target).find('.tinymce-editor').each(function() {
                let id = $(this).attr('id');
                if (id) {
                    tinymce.remove('#' + id);
                    tinymce.init({
                        selector: '#' + id,
                        height: 150,
                        menubar: false,
                        plugins: 'lists link table',
                        toolbar: 'undo redo | bold italic underline | bullist numlist | removeformat',
                        content_style: 'body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 13px; }',
                        setup: function (editor) {
                            editor.on('change blur', function () {
                                editor.save();
                            });
                        }
                    });
                }
            });
        }
    });


        // Quick Tag Modal Handlers
        let currentQuickTagId = null;

        if ($('#quick_tagged_users').length) {
            $('#quick_tagged_users').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#modalQuickTag'),
                placeholder: "Cari & pilih rekan kerja...",
                allowClear: true
            });
        }

        $(document).on('click', '.btn-quick-tag', function() {
            let btn = $(this);
            currentQuickTagId = btn.data('id');
            let uraian = btn.data('uraian');
            let tags = btn.data('tags'); // Array of user IDs

            $('#quick-tag-uraian').text(uraian);
            
            // Set select values
            $('#quick_tagged_users').val(tags).trigger('change');

            $('#modalQuickTag').modal('show');
        });

        $('#form-quick-tag').on('submit', function(e) {
            e.preventDefault();
            if (!currentQuickTagId) return;

            let form = $(this);
            let btn = form.find('.btn-save-quick-tag');
            let formData = form.serialize();

            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

            $.ajax({
                url: "{{ url('rencana-kerja') }}/" + currentQuickTagId + "/update-tags",
                type: 'POST',
                data: formData,
                success: function(response) {
                    btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i> Simpan');
                    if (response.success) {
                        $('#modalQuickTag').modal('hide');
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: response.message,
                            showConfirmButton: false,
                            timer: 4000,
                            timerProgressBar: true
                        });
                        table.ajax.reload(null, false);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i> Simpan');
                    let msg = 'Terjadi kesalahan saat memperbarui rekan kerja.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: msg
                    });
                }
            });
        });

        // Handle Bulk Delete Click
        $(document).on('click', '#btn-bulk-delete', function() {
            let ids = Array.from(selectedIds);
            if (ids.length === 0) return;

            Swal.fire({
                title: 'Hapus Kegiatan Terpilih?',
                text: 'Apakah Anda yakin ingin menghapus ' + ids.length + ' kegiatan terpilih ini secara permanen?',
                icon: 'warning',
                showCancelButton: true,
                confirmColor: '#d33',
                cancelColor: '#6c757d',
                confirmButtonText: '<i class="bi bi-trash-fill me-1"></i> Ya, Hapus ' + ids.length + ' Data',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('rencana-kerja.bulk-delete') }}",
                        type: 'POST',
                        data: {
                            "_token": "{{ csrf_token() }}",
                            "ids": ids
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: response.message,
                                    showConfirmButton: false,
                                    timer: 4000,
                                    timerProgressBar: true
                                });
                                selectedIds.clear();
                                updateBulkDeleteButton();
                                $('#check-all').prop('checked', false).prop('indeterminate', false);
                                $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Terjadi kesalahan saat menghapus data terpilih.'
                            });
                        }
                    });
                }
            });
        });

        // Handle Batch Approve Click
        $(document).on('click', '#btn-batch-approve', function() {
            let ids = Array.from(selectedIds);
            if (ids.length === 0) {
                Swal.fire('Perhatian', 'Pilih minimal satu tugas yang ingin disetujui.', 'warning');
                return;
            }

            Swal.fire({
                title: 'Setujui ' + ids.length + ' Tugas Terpilih?',
                text: 'Semua tugas terpilih yang berada di bawah wewenang validasi Anda akan disetujui sekaligus.',
                icon: 'question',
                showCancelButton: true,
                confirmColor: '#046B26',
                cancelColor: '#6c757d',
                confirmButtonText: '<i class="bi bi-check-all me-1"></i> Ya, Setujui Semua',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses Validasi...',
                        text: 'Mohon tunggu sebentar',
                        allowOutsideClick: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    $.ajax({
                        url: "{{ route('rencana-kerja.batch-validate') }}",
                        type: 'POST',
                        data: {
                            "_token": "{{ csrf_token() }}",
                            "ids": ids,
                            "action": "approve"
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: response.message,
                                    timer: 2500,
                                    showConfirmButton: false
                                });
                                selectedIds.clear();
                                updateBulkDeleteButton();
                                $('#check-all, #th-check-all').prop('checked', false).prop('indeterminate', false);
                                $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                            }
                        },
                        error: function(xhr) {
                            let msg = 'Gagal memproses validasi tugas.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                            Swal.fire('Gagal', msg, 'error');
                        }
                    });
                }
            });
        });
    });

    // Open Detail Modal (pengganti dropdown)
    $(document).on('click', '.btn-detail-task', function() {
        let id = $(this).data('id');
        if (!id) return;
        window.activeDetailTaskId = id;

        $('#modalDetailRencanaKerjaContent').html(
            '<div class="text-center py-5">' +
                '<div class="spinner-border text-success" role="status"></div>' +
                '<div class="text-muted mt-2 small">Memuat rincian tugas...</div>' +
            '</div>'
        );
        $('#modalDetailRencanaKerja').modal('show');

        $.ajax({
            url: "{{ url('rencana-kerja') }}/" + id + "/modal-detail",
            type: 'GET',
            success: function(html) {
                $('#modalDetailRencanaKerjaContent').html(html);
            },
            error: function() {
                $('#modalDetailRencanaKerjaContent').html(
                    '<div class="alert alert-danger my-3">Gagal memuat rincian tugas. Silakan coba lagi.</div>'
                );
            }
        });
    });

    // Handle Modal Upload and Hasil Kerja Form Submit
    $(document).on('submit', '.form-modal-upload', function(e) {
        e.preventDefault();
        var form = $(this);
        var id = form.data('id');
        var btn = form.find('button[type="submit"]');
        var formData = new FormData(this);
        formData.append('_token', "{{ csrf_token() }}");

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: "{{ url('rencana-kerja') }}/" + id + "/upload-attachment",
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                btn.prop('disabled', false).html('<i class="bi bi-cloud-arrow-up-fill me-1"></i> Simpan Hasil & Berkas');
                if (response.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 3500,
                        timerProgressBar: true
                    });
                    $('#rencanakerja-table').DataTable().ajax.reload(null, false);

                    // Re-fetch modal content so updated uploaded files and text are visible
                    $.ajax({
                        url: "{{ url('rencana-kerja') }}/" + id + "/modal-detail",
                        type: 'GET',
                        success: function(html) {
                            $('#modalDetailRencanaKerjaContent').html(html);
                        }
                    });
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="bi bi-cloud-arrow-up-fill me-1"></i> Simpan Hasil & Berkas');
                var msg = 'Terjadi kesalahan saat menyimpan berkas/hasil kerja.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Menyimpan',
                    text: msg
                });
            }
        });
    });

    window.startTaskQuick = function(id) {
        window.startTimer(id);
    };

    window.pauseTaskQuick = function(id) {
        if (typeof window.pauseTaskTimer === 'function') {
            window.pauseTaskTimer(id, 'rencana-kerja');
        } else {
            console.error('pauseTaskTimer function not found');
        }
    };

    window.stopTaskQuick = function(id) {
        window.stopTimer(id);
    };

    window.reopenTaskQuick = function(id) {
        Swal.fire({
            title: 'Buka Kunci Tugas?',
            text: 'Apakah Anda ingin membuka kunci tugas ini agar dapat dikerjakan kembali?',
            icon: 'question',
            showCancelButton: true,
            confirmColor: '#f59e0b',
            cancelColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-unlock-fill me-1"></i> Ya, Buka Kunci',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('rencana-kerja') }}/" + id + "/reopen",
                    type: 'POST',
                    data: {
                        "_token": "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: response.message || 'Kunci tugas berhasil dibuka.',
                                showConfirmButton: false,
                                timer: 3500,
                                timerProgressBar: true
                            });
                            $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                            if ($('#modalDetailRencanaKerja').is(':visible')) {
                                $('#modalDetailRencanaKerja').modal('hide');
                            }
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Terjadi kesalahan saat membuka kunci tugas.'
                        });
                    }
                });
            }
        });
    };

    window.validateTaskQuick = function(id, action, catatan = '') {
        function performValidation(taskId, act, note) {
            Swal.fire({
                title: 'Memproses Validasi...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.ajax({
                url: "{{ url('rencana-kerja') }}/" + taskId + "/validate-task",
                type: 'POST',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "action": act,
                    "catatan": note
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: response.message || 'Validasi tugas berhasil diproses.',
                            showConfirmButton: false,
                            timer: 3500,
                            timerProgressBar: true
                        });
                        $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                        if ($('#modalDetailRencanaKerja').is(':visible')) {
                            $('#modalDetailRencanaKerja').modal('hide');
                        }
                    }
                },
                error: function(xhr) {
                    let msg = 'Terjadi kesalahan saat memvalidasi tugas.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Memproses Validasi',
                        text: msg
                    });
                }
            });
        }

        if (action === 'approve') {
            Swal.fire({
                title: 'Setujui Tugas Ini?',
                text: 'Tugas yang disetujui akan dihitung 100% tuntas dalam capaian kinerja.',
                icon: 'question',
                showCancelButton: true,
                confirmColor: '#046B26',
                cancelColor: '#6c757d',
                confirmButtonText: '<i class="bi bi-check-lg me-1"></i> Ya, Setujui',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    performValidation(id, action, catatan);
                }
            });
        } else {
            performValidation(id, action, catatan);
        }
    };

    window.openReviseModal = function(id) {
        Swal.fire({
            title: 'Minta Revisi Tugas',
            text: 'Tuliskan catatan atau instruksi bagian mana yang harus diperbaiki oleh pegawai:',
            input: 'textarea',
            inputPlaceholder: 'Contoh: Lampirkan bukti foto dan perbaiki rincian hasil kerja...',
            showCancelButton: true,
            confirmButtonText: '<i class="bi bi-arrow-repeat me-1"></i> Kirim Permintaan Revisi',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#6c757d',
            inputValidator: (value) => {
                if (!value || !value.trim()) {
                    return 'Catatan revisi wajib diisi agar staf mengetahui bagian mana yang perlu diperbaiki!';
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.validateTaskQuick(id, 'revise', result.value);
            }
        });
    };

    window.openRejectModal = function(id) {
        Swal.fire({
            title: 'Tolak Tugas',
            text: 'Tuliskan alasan evaluasi atau penolakan tugas ini:',
            input: 'textarea',
            inputPlaceholder: 'Contoh: Kegiatan tidak sesuai dengan rencana kerja periode ini...',
            showCancelButton: true,
            confirmButtonText: '<i class="bi bi-x-circle me-1"></i> Tolak Tugas',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6c757d',
            inputValidator: (value) => {
                if (!value || !value.trim()) {
                    return 'Alasan penolakan wajib diisi!';
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.validateTaskQuick(id, 'reject', result.value);
            }
        });
    };

    window.submitModalValidation = function(id, action) {
        let catatan = $('#modal-validation-catatan').val() || '';
        if ((action === 'revise' || action === 'reject') && !catatan.trim()) {
            Swal.fire({
                icon: 'warning',
                title: 'Catatan Wajib Diisi',
                text: 'Mohon isi catatan arahan atau alasan pada kotak teks sebelum meminta revisi atau menolak tugas.'
            });
            $('#modal-validation-catatan').focus();
            return;
        }

        window.validateTaskQuick(id, action, catatan);
    };

    window.resubmitValidationQuick = function(id) {
        Swal.fire({
            title: 'Ajukan Ulang Validasi?',
            text: 'Pastikan Anda telah memperbarui rincian atau berkas hasil perbaikan sesuai arahan atasan.',
            icon: 'question',
            showCancelButton: true,
            confirmColor: '#046B26',
            cancelColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-send-check-fill me-1"></i> Ya, Ajukan Ulang',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Mengirim Pengajuan...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: "{{ url('rencana-kerja') }}/" + id + "/resubmit-validation",
                    type: 'POST',
                    data: {
                        "_token": "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: response.message || 'Tugas berhasil diajukan ulang.',
                                showConfirmButton: false,
                                timer: 3500,
                                timerProgressBar: true
                            });
                            $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                            if ($('#modalDetailRencanaKerja').is(':visible')) {
                                $('#modalDetailRencanaKerja').modal('hide');
                            }
                        }
                    },
                    error: function(xhr) {
                        let msg = 'Gagal mengajukan ulang validasi.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: msg
                        });
                    }
                });
            }
        });
    };

    $(document).on('click', '.btn-start-timer', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        if (id) window.startTimer(id);
    });

    $(document).on('click', '.btn-stop-timer', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        if (id) window.stopTimer(id);
    });

    $(document).on('click', '.btn-delete-timer', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        if (id) window.deleteRencanaKerja(id);
    });

    // Handle inline file and url_external upload form submit
    $(document).on('submit', '.form-inline-upload', function(e) {
        e.preventDefault();
        if (typeof tinymce !== 'undefined') {
            tinymce.triggerSave();
        }
        var form = $(this);
        var id = form.data('id');
        var btn = form.find('.btn-simpan-inline');
        var formData = new FormData(this);
        formData.append('_token', "{{ csrf_token() }}");

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>');

        $.ajax({
            url: "{{ url('rencana-kerja') }}/" + id + "/upload-attachment",
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                btn.prop('disabled', false).html('<i class="bi bi-cloud-arrow-up-fill me-1"></i> Simpan');
                if (response.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 4000,
                        timerProgressBar: true
                    });
                    $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="bi bi-cloud-arrow-up-fill me-1"></i> Simpan');
                var msg = 'Terjadi kesalahan saat menyimpan berkas/link.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Menyimpan',
                    text: msg
                });
            }
        });
    });

    // Get current laptop time formatted as HH:mm:ss and date YYYY-MM-DD
    window.getLaptopDateTime = function() {
        var now = new Date();
        var year = now.getFullYear();
        var month = String(now.getMonth() + 1).padStart(2, '0');
        var day = String(now.getDate()).padStart(2, '0');
        var hours = String(now.getHours()).padStart(2, '0');
        var minutes = String(now.getMinutes()).padStart(2, '0');
        var seconds = String(now.getSeconds()).padStart(2, '0');

        return {
            date: year + '-' + month + '-' + day,
            time: hours + ':' + minutes + ':' + seconds
        };
    };

    window.startTimer = function(id) {
        var dt = window.getLaptopDateTime();
        
        Swal.fire({
            title: 'Konfirmasi Pelaksanaan Tugas',
            text: 'Waktu mulai pelaksanaan tugas akan dicatat secara otomatis sesuai waktu sistem Anda (' + dt.time + ')',
            icon: 'question',
            showCancelButton: true,
            confirmColor: '#046B26',
            cancelColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-play-fill"></i> Ya, Mulai Pelaksanaan',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('rencana-kerja') }}/" + id + "/start",
                    type: 'POST',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "client_time": dt.time,
                        "client_date": dt.date
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: response.message,
                                showConfirmButton: false,
                                timer: 4000,
                                timerProgressBar: true
                            });
                            $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Terjadi kesalahan saat mencatat waktu mulai.'
                        });
                    }
                });
            }
        });
    };

    window.stopTimer = function(id) {
        var dt = window.getLaptopDateTime();

        Swal.fire({
            title: 'Konfirmasi Penyelesaian Tugas',
            text: 'Waktu penyelesaian tugas akan dicatat secara otomatis sesuai waktu sistem Anda (' + dt.time + ')',
            icon: 'question',
            showCancelButton: true,
            confirmColor: '#8b0000',
            cancelColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-stop-fill"></i> Ya, Selesaikan Tugas',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('rencana-kerja') }}/" + id + "/stop",
                    type: 'POST',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "client_time": dt.time,
                        "client_date": dt.date
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: response.message,
                                showConfirmButton: false,
                                timer: 4000,
                                timerProgressBar: true
                            });
                            $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        let errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan saat mencatat waktu selesai.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: errMsg
                        });
                    }
                });
            }
        });
    };

    window.deleteRencanaKerja = function(id) {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data rutinitas ini akan dihapus permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmColor: '#d33',
            cancelColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('rencana-kerja') }}/" + id,
                    type: 'DELETE',
                    data: {
                        "_token": "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: response.message,
                                showConfirmButton: false,
                                timer: 4000,
                                timerProgressBar: true
                            });
                            $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Terjadi kesalahan saat menghapus data.'
                        });
                    }
                });
            }
        });
    };

    /**
     * Live Ticker Durasi Dinamis Tanpa Refresh Halaman
     */
    function initLiveRunningTimers() {
        if (window._liveTimerInterval) {
            clearInterval(window._liveTimerInterval);
        }

        function formatDuration(totalSeconds) {
            if (totalSeconds <= 0) return '< 1 menit';
            var h = Math.floor(totalSeconds / 3600);
            var m = Math.floor((totalSeconds % 3600) / 60);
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

        if ($('.live-running-timer').length === 0) {
            return;
        }

        window._liveTimerInterval = setInterval(function() {
            var nowTs = Math.floor(Date.now() / 1000);
            var runningTimers = $('.live-running-timer');
            if (runningTimers.length === 0) {
                clearInterval(window._liveTimerInterval);
                return;
            }

            var addedSecondsPerGroup = {};

            runningTimers.each(function() {
                var el = $(this);
                var baseSec = parseInt(el.attr('data-base-seconds')) || 0;
                var startTs = parseInt(el.attr('data-timestamp')) || nowTs;
                var elapsed = Math.max(0, nowTs - startTs);
                var currentTotal = baseSec + elapsed;

                el.text(formatDuration(currentTotal));

                // Auto-stop otomatis jika sudah mencapai batas target waktu estimasi
                var targetTs = parseInt(el.attr('data-target-ts')) || 0;
                var taskId = el.attr('data-id');
                if (targetTs > 0 && nowTs >= targetTs && taskId && !el.data('auto-stopping')) {
                    el.data('auto-stopping', true);
                    var dt = (typeof window.getLaptopDateTime === 'function') ? window.getLaptopDateTime() : { time: '', date: '' };
                    $.ajax({
                        url: "{{ url('rencana-kerja') }}/" + taskId + "/stop",
                        type: 'POST',
                        data: {
                            "_token": "{{ csrf_token() }}",
                            "client_time": dt.time,
                            "client_date": dt.date
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'info',
                                    title: 'Target jam tercapai. Tugas otomatis diselesaikan.',
                                    showConfirmButton: false,
                                    timer: 4500,
                                    timerProgressBar: true
                                });
                                if ($('#rencanakerja-table').length) {
                                    $('#rencanakerja-table').DataTable().ajax.reload(null, false);
                                }
                            }
                        }
                    });
                }

                var grp = el.attr('data-group-date');
                if (grp) {
                    addedSecondsPerGroup[grp] = (addedSecondsPerGroup[grp] || 0) + elapsed;
                }
            });

            // Update teks rekap pada header grup tanggal
            $('.group-summary-badge').each(function() {
                var badge = $(this);
                var grp = badge.attr('data-group-date');
                if (addedSecondsPerGroup[grp] !== undefined) {
                    var count = badge.attr('data-count') || '0';
                    var baseGroupSec = parseInt(badge.attr('data-base-seconds')) || 0;
                    var totalGroupSec = baseGroupSec + addedSecondsPerGroup[grp];
                    badge.text(count + ' kegiatan • ' + formatDuration(totalGroupSec));
                }
            });
        }, 1000);
    }
</script>
@if(isset($dataTable))
    @if(app()->environment('production'))
        {!! str_replace('http:', 'https:', $dataTable->scripts()) !!}
    @else
        {!! $dataTable->scripts() !!}
    @endif
@endif
@endpush
