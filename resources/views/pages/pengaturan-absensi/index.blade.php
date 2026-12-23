@extends('layouts.dashboard.template')

@section('page-style-class', 'menu-page-pengaturan-absensi')
@section('content')
<div class="pagetitle">
    <h1 class="fw-bold text-dark">Pengaturan Status Absensi</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Pengaturan</li>
            <li class="breadcrumb-item active">Status Absensi</li>
        </ol>
    </nav>
</div><!-- End Page Title -->

<section class="section">
    <!-- Header Banner -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="border-radius: 16px; background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #047857 100%); color: white;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div style="max-width: 680px;">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-success bg-opacity-25 text-success-light border border-success border-opacity-25 px-2.5 py-1 rounded-pill" style="font-size: 0.78rem;">
                                    <i class="bi bi-broadcast me-1"></i> Sinkronisasi Sidebar Presensi
                                </span>
                                <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-10 px-2.5 py-1 rounded-pill" style="font-size: 0.78rem;">
                                    <i class="bi bi-shield-check me-1"></i> Admin &amp; Pimpinan
                                </span>
                            </div>
                            <h4 class="fw-bold mb-2 text-white"><i class="bi bi-sliders2 me-2 text-success"></i>Kontrol Sesi Presensi Kepanitiaan</h4>
                            <p class="mb-0 text-white" style="font-size: 0.92rem; line-height: 1.55; opacity: 0.95;">
                                Sesi presensi yang berstatus <strong class="text-white text-decoration-underline">Aktif</strong> otomatis tampil pada menu sidebar (<strong class="text-warning">Sesi Presensi Aktif</strong>) dan dapat diakses/discan oleh peserta. Sesi yang <strong class="text-white">Tutup</strong> otomatis disembunyikan dari sidebar.
                            </p>
                        </div>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 16px;">
                            <div class="bg-white rounded-4 px-3 py-2 text-center shadow-sm" style="min-width: 115px; border: 1px solid rgba(255,255,255,0.8);">
                                <div class="fs-3 fw-bolder text-success" id="stat-active-sessions" style="line-height: 1.15;">{{ $activeCount }}</div>
                                <div class="fw-bold text-dark mt-1" style="font-size: 0.82rem; letter-spacing: 0.2px;">Aktif di Sidebar</div>
                            </div>
                            <div class="bg-white rounded-4 px-3 py-2 text-center shadow-sm" style="min-width: 115px; border: 1px solid rgba(255,255,255,0.8);">
                                <div class="fs-3 fw-bolder text-secondary" id="stat-closed-sessions" style="line-height: 1.15;">{{ $closedCount }}</div>
                                <div class="fw-bold text-dark mt-1" style="font-size: 0.82rem; letter-spacing: 0.2px;">Sesi Tutup</div>
                            </div>
                            <div class="bg-white rounded-4 px-3 py-2 text-center shadow-sm" style="min-width: 115px; border: 1px solid rgba(255,255,255,0.8);">
                                <div class="fs-3 fw-bolder text-primary" id="stat-total-sessions" style="line-height: 1.15;">{{ $totalCount }}</div>
                                <div class="fw-bold text-dark mt-1" style="font-size: 0.82rem; letter-spacing: 0.2px;">Total Sesi</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar: Filter Pills & Search -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Filter Pills -->
                <div class="d-flex flex-wrap align-items-center gap-2" id="filter-pills-group">
                    <button type="button" class="btn btn-sm btn-filter-pill active" data-filter="active">
                        <span class="pulse-dot-indicator"></span>
                        <span class="fw-semibold">Sedang Tampil di Sidebar</span>
                        <span class="badge rounded-pill bg-success text-white ms-1" id="badge-count-active">{{ $activeCount }}</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-filter-pill" data-filter="all">
                        <i class="bi bi-collection me-1"></i>
                        <span class="fw-semibold">Semua Sesi Kepanitiaan</span>
                        <span class="badge rounded-pill bg-secondary text-white ms-1" id="badge-count-total">{{ $totalCount }}</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-filter-pill" data-filter="closed">
                        <i class="bi bi-eye-slash me-1"></i>
                        <span class="fw-semibold">Tutup / Nonaktif</span>
                        <span class="badge rounded-pill bg-light text-secondary border ms-1" id="badge-count-closed">{{ $closedCount }}</span>
                    </button>
                </div>

                <!-- Quick Search & Tombol Buat Sesi Custom -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="position-relative" style="min-width: 240px;">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                        <input type="text" id="input-search-sesi" class="form-control form-control-sm rounded-pill ps-5 py-1.5 shadow-none" placeholder="Cari nama sesi atau kepanitiaan..." style="background-color: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.86rem;">
                    </div>
                    <button type="button" id="btnOpenCreateSesiCustom" class="btn btn-sm btn-success fw-bold rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5" style="background-color: #046B26; border-color: #046B26;">
                        <i class="bi bi-plus-circle-fill"></i>
                        <span>Buat Sesi Absensi Custom</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Grouped by Kepanitiaan -->
    <div id="kepanitiaan-container">
        @forelse ($kepanitiaans as $kepanitiaan)
            @php
                $activeInKep = $kepanitiaan->sesiAbsensis->where('is_active', true)->count();
                $totalInKep = $kepanitiaan->sesiAbsensis->count();
            @endphp
            <div class="card border-0 shadow-sm mb-4 kepanitiaan-card" 
                 data-kepanitiaan-id="{{ $kepanitiaan->id }}"
                 data-active-count="{{ $activeInKep }}"
                 style="border-radius: 14px; overflow: hidden;">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-bold" style="font-size: 0.84rem;">
                            <i class="bi bi-bookmark-check-fill me-1 text-primary"></i> Kepanitiaan: {{ $kepanitiaan->uraian_tugas }}
                        </span>
                        @if(!empty($kepanitiaan->unit))
                            <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1.5 fw-normal" style="font-size: 0.78rem;">
                                <i class="bi bi-building me-1"></i>{{ $kepanitiaan->unit }}
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1.5 small fw-semibold kep-session-summary">
                            <span class="text-success fw-bold kep-active-count">{{ $activeInKep }}</span> dari {{ $totalInKep }} Sesi Aktif
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead style="background-color: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                <tr>
                                    <th style="width: 50px;" class="text-center text-uppercase fw-bold text-muted small">#</th>
                                    <th class="text-uppercase fw-bold text-muted small">Nama Sesi Absensi</th>
                                    <th class="text-uppercase fw-bold text-muted small">Jadwal &amp; Waktu</th>
                                    <th class="text-center text-uppercase fw-bold text-muted small" style="width: 130px;">Kehadiran</th>
                                    <th style="width: 170px;" class="text-center text-uppercase fw-bold text-muted small">Status di Sidebar</th>
                                    <th style="width: 130px;" class="text-center text-uppercase fw-bold text-muted small">Aksi / Switch</th>
                                    <th style="width: 220px;" class="text-center text-uppercase fw-bold text-muted small">Aksi Presensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($kepanitiaan->sesiAbsensis as $sesi)
                                    @php
                                        $targetUrl = route('presensi.sesi.show', $sesi->id);
                                        $qrProcessUrl = route('presensi.scan-proses', ['token' => $sesi->token]);
                                    @endphp
                                    <tr class="sesi-row" 
                                        id="row-sesi-{{ $sesi->id }}"
                                        data-active="{{ $sesi->is_active ? '1' : '0' }}"
                                        data-search="{{ strtolower($sesi->nama_sesi . ' ' . $kepanitiaan->uraian_tugas . ' ' . $sesi->tanggal) }}">
                                        <td class="text-center fw-semibold text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @if($sesi->is_active)
                                                    <span class="pulse-dot-indicator flex-shrink-0 status-pulse-{{ $sesi->id }}"></span>
                                                @else
                                                    <span class="status-dot-closed flex-shrink-0 status-pulse-{{ $sesi->id }}"></span>
                                                @endif
                                                <div>
                                                    <div class="fw-bold text-dark" style="font-size: 0.94rem;">{{ $sesi->nama_sesi }}</div>
                                                    @php
                                                        $modeBadge = match($sesi->jenis_absen) {
                                                            'datang_pulang' => ['1 QR Datang & Pulang', 'bg-success-subtle text-success border-success-subtle'],
                                                            'rapat' => ['Rapat (1x Scan)', 'bg-info-subtle text-info border-info-subtle'],
                                                            'pulang' => ['Khusus Pulang', 'bg-primary-subtle text-primary border-primary-subtle'],
                                                            default => ['Khusus Datang', 'bg-light text-secondary border'],
                                                        };
                                                    @endphp
                                                    <small class="text-muted d-inline-flex align-items-center gap-1 mt-0.5" style="font-size: 0.74rem;">
                                                        <span class="badge border px-1.5 py-0.5 rounded {{ $modeBadge[1] }}">{{ $modeBadge[0] }}</span>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small text-dark fw-semibold">
                                                <i class="bi bi-calendar3 text-primary" style="margin-right: 5px;"></i>
                                                {{ $sesi->tanggal ? date('d M Y', strtotime($sesi->tanggal)) : 'Tanggal Berlangsung' }}
                                            </div>
                                            <div class="text-muted small mt-0.5 font-monospace" style="font-size: 0.74rem;">
                                                @if($sesi->jenis_absen !== 'pulang')
                                                    <div>
                                                        <span class="text-success fw-semibold">{{ $sesi->jenis_absen === 'rapat' ? 'Hadir:' : 'Datang:' }}</span>
                                                        {{ $sesi->waktu_mulai_datang ? substr($sesi->waktu_mulai_datang, 0, 5) : '00:00' }}&ndash;{{ $sesi->waktu_selesai_datang ? substr($sesi->waktu_selesai_datang, 0, 5) : '23:59' }}
                                                    </div>
                                                @endif
                                                @if(in_array($sesi->jenis_absen, ['datang_pulang', 'pulang'], true))
                                                    <div>
                                                        <span class="text-primary fw-semibold">Pulang:</span>
                                                        {{ $sesi->waktu_mulai_pulang ? substr($sesi->waktu_mulai_pulang, 0, 5) : '00:00' }}&ndash;{{ $sesi->waktu_selesai_pulang ? substr($sesi->waktu_selesai_pulang, 0, 5) : '23:59' }}
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1.5 fw-semibold" style="font-size: 0.8rem;">
                                                <i class="bi bi-people-fill text-primary" style="margin-right: 4px;"></i>
                                                {{ $sesi->presensis_count ?? 0 }} Pegawai
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span id="badge-status-{{ $sesi->id }}" 
                                                  class="badge rounded-pill px-3 py-1.5 fw-semibold {{ $sesi->is_active ? 'bg-success text-white' : 'bg-secondary text-white' }}"
                                                  style="font-size: 0.8rem;">
                                                <i class="bi {{ $sesi->is_active ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}" style="margin-right: 5px;"></i>
                                                <span class="badge-status-text">{{ $sesi->is_active ? 'Aktif (Tampil di Sidebar)' : 'Tutup (Sembunyi)' }}</span>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check form-switch d-inline-block m-0">
                                                <input class="form-check-input toggle-status" 
                                                       type="checkbox" 
                                                       role="switch"
                                                       id="switch-{{ $sesi->id }}"
                                                       data-id="{{ $sesi->id }}"
                                                       data-slug="{{ $sesi->legacy_slug ?: 'sesi-' . $sesi->id }}"
                                                       data-nama="{{ $sesi->nama_sesi }}"
                                                       data-kepanitiaan-id="{{ $kepanitiaan->id }}"
                                                       style="width: 2.8em; height: 1.4em; cursor: pointer;"
                                                       {{ $sesi->is_active ? 'checked' : '' }}>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex align-items-center justify-content-center" style="gap: 8px;">
                                                <!-- Link Buka Langsung (Halaman yang sama dengan sidebar) -->
                                                <a href="{{ $targetUrl }}" 
                                                   class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-sm"
                                                   title="Buka Halaman Presensi Sesi Ini (Sesuai Sidebar)">
                                                    <i class="bi bi-box-arrow-up-right" style="margin-right: 5px;"></i>
                                                    <span>Buka</span>
                                                </a>

                                                <!-- Tombol Layar QR Fullscreen (Proyektor / Cetak Poster) -->
                                                <a href="{{ route('presensi.sesi.qr-display', $sesi->id) }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="btn btn-sm btn-success text-white rounded-circle shadow-sm d-inline-flex align-items-center justify-content-center"
                                                   style="width: 32px; height: 32px; min-width: 32px; background-color: #046B26; border-color: #046B26;"
                                                   title="Tampilkan Layar QR Fullscreen / Cetak Poster">
                                                    <i class="bi bi-display fs-6"></i>
                                                </a>

                                                <!-- Tombol Edit Sesi Custom -->
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-warning text-dark rounded-circle shadow-sm btn-edit-sesi-custom d-inline-flex align-items-center justify-content-center"
                                                        style="width: 32px; height: 32px; min-width: 32px;"
                                                        data-id="{{ $sesi->id }}"
                                                        data-kepanitiaan-id="{{ $kepanitiaan->id }}"
                                                        data-nama="{{ $sesi->nama_sesi }}"
                                                        data-jenis="{{ $sesi->jenis_absen ?: 'datang_pulang' }}"
                                                        data-tanggal="{{ $sesi->tanggal ? \Carbon\Carbon::parse($sesi->tanggal)->format('Y-m-d') : '' }}"
                                                        data-wmd="{{ $sesi->waktu_mulai_datang ? substr($sesi->waktu_mulai_datang, 0, 5) : '' }}"
                                                        data-wsd="{{ $sesi->waktu_selesai_datang ? substr($sesi->waktu_selesai_datang, 0, 5) : '' }}"
                                                        data-wmp="{{ $sesi->waktu_mulai_pulang ? substr($sesi->waktu_mulai_pulang, 0, 5) : '' }}"
                                                        data-wsp="{{ $sesi->waktu_selesai_pulang ? substr($sesi->waktu_selesai_pulang, 0, 5) : '' }}"
                                                        data-active="{{ $sesi->is_active ? '1' : '0' }}"
                                                        title="Edit Nama Sesi & Jam Datang/Pulang">
                                                    <i class="bi bi-pencil-fill fs-6"></i>
                                                </button>

                                                <!-- Tombol Barcode QR Modal -->
                                                <button type="button" 
                                                        class="btn btn-sm btn-dark text-white rounded-circle shadow-sm btn-barcode-absensi d-inline-flex align-items-center justify-content-center"
                                                        style="width: 32px; height: 32px; min-width: 32px;"
                                                        data-slug="{{ $sesi->legacy_slug ?? 'sesi-' . $sesi->id }}"
                                                        data-token="{{ $sesi->token }}"
                                                        data-scan-url="{{ $qrProcessUrl }}"
                                                        data-title="{{ $sesi->nama_sesi }}"
                                                        data-url="{{ $qrProcessUrl }}"
                                                        data-active="{{ $sesi->is_active ? '1' : '0' }}"
                                                        onclick="window.openBarcodeModal(this)"
                                                        title="Tampilkan Barcode QR Sesi Ini">
                                                    <i class="bi bi-qr-code text-warning fs-6"></i>
                                                </button>

                                                @if(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() || auth()->user()->isKoordinatorPanitia() || ($kepanitiaan->user_id === auth()->id())))
                                                <!-- Tombol Hapus Sesi Presensi -->
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-danger rounded-circle shadow-sm btn-delete-sesi d-inline-flex align-items-center justify-content-center"
                                                        style="width: 32px; height: 32px; min-width: 32px;"
                                                        data-id="{{ $sesi->id }}"
                                                        data-nama="{{ $sesi->nama_sesi }}"
                                                        data-url="{{ route('presensi.sesi.destroy', $sesi->id) }}"
                                                        title="Hapus Sesi Presensi Ini">
                                                    <i class="bi bi-trash-fill fs-6"></i>
                                                </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="alert alert-info py-4 px-4 rounded-3 border-0 d-flex align-items-center gap-3">
                <i class="bi bi-info-circle fs-3 text-info"></i>
                <div>
                    <h6 class="fw-bold mb-1">Belum Ada Sesi Presensi Kepanitiaan</h6>
                    <p class="mb-0 small text-muted">Silakan tambahkan kepanitiaan dan sesi absensi pada menu <a href="{{ route('kepanitiaan.index') }}" class="fw-bold alert-link">Kegiatan Kepanitiaan</a>.</p>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Empty Filter Notice -->
    <div id="filter-empty-alert" class="alert alert-warning py-4 px-4 rounded-3 border-0 d-none text-center">
        <i class="bi bi-funnel fs-3 text-warning d-block mb-2"></i>
        <h6 class="fw-bold text-dark mb-1">Tidak Ada Sesi Presensi yang Sesuai dengan Filter</h6>
        <p class="mb-0 text-muted small">Coba ubah pilihan filter di atas atau cari dengan kata kunci lain.</p>
    </div>
</section>

<!-- Modal Buat / Edit Sesi Absensi Custom -->
<div class="modal fade" id="modalSesiCustom" tabindex="-1" aria-labelledby="modalSesiCustomLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <form id="formSesiCustom" method="POST">
                @csrf
                <input type="hidden" id="sesi_custom_id" value="">
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, #046B26 0%, #15432D 100%);">
                    <h5 class="modal-title fw-bold fs-6 d-flex align-items-center gap-2" id="modalSesiCustomLabel">
                        <i class="bi bi-qr-code-scan"></i>
                        <span>Buat Sesi Absensi Kepanitiaan Custom</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-12" id="wrapper_select_kepanitiaan">
                            <label class="form-label fw-bold text-dark small mb-1">Pilih Kepanitiaan <span class="text-danger">*</span></label>
                            <select id="sc_kepanitiaan_id" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Kegiatan Kepanitiaan --</option>
                                @foreach(($allKepanitiaans ?? collect()) as $kp)
                                    <option value="{{ $kp->id }}">{{ $kp->uraian_tugas }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-7">
                            <label class="form-label fw-bold text-dark small mb-1">Nama Sesi Absensi (Custom) <span class="text-danger">*</span></label>
                            <input type="text" name="nama_sesi" id="sc_nama_sesi" class="form-control form-control-sm" placeholder="Contoh: Gladi Bersih Hari 1 / Pelaksanaan Hari H" required>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label fw-bold text-dark small mb-1">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" id="sc_tanggal" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold text-dark small mb-1">Mode Scan Barcode <span class="text-danger">*</span></label>
                            <select name="jenis_absen" id="sc_jenis_absen" class="form-select form-select-sm" required>
                                <option value="datang_pulang">Datang &amp; Pulang (1 QR Pintar — Scan 1 Datang, Scan 2 Pulang)</option>
                                <option value="rapat">Sekali Hadir / Rapat (1x Scan Saja)</option>
                                <option value="datang">Khusus Absen Datang Saja</option>
                                <option value="pulang">Khusus Absen Pulang Saja</option>
                            </select>
                        </div>

                        <!-- Rentang Jam Datang -->
                        <div class="col-md-6" id="wrapper_jam_datang">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="fw-bold text-success small mb-2 d-flex align-items-center gap-1">
                                    <i class="bi bi-box-arrow-in-right"></i>
                                    <span id="label_group_datang">Rentang Jam Datang (24 Jam)</span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1">Mulai</label>
                                        <input type="time" name="waktu_mulai_datang" id="sc_wmd" class="form-control form-control-sm" value="07:00">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1">Batas Selesai</label>
                                        <input type="time" name="waktu_selesai_datang" id="sc_wsd" class="form-control form-control-sm" value="09:00">
                                    </div>
                                </div>
                                <div class="form-text mt-1.5" style="font-size: 0.72rem;">Scan melewati batas selesai otomatis ditandai terlambat.</div>
                            </div>
                        </div>

                        <!-- Rentang Jam Pulang -->
                        <div class="col-md-6" id="wrapper_jam_pulang">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="fw-bold text-primary small mb-2 d-flex align-items-center gap-1">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Rentang Jam Pulang (24 Jam)</span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1">Mulai Dibuka</label>
                                        <input type="time" name="waktu_mulai_pulang" id="sc_wmp" class="form-control form-control-sm" value="15:00">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1">Batas Selesai</label>
                                        <input type="time" name="waktu_selesai_pulang" id="sc_wsp" class="form-control form-control-sm" value="17:00">
                                    </div>
                                </div>
                                <div class="form-text mt-1.5" style="font-size: 0.72rem;">Scan ke-2 pada QR yang sama otomatis tercatat Pulang.</div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="sc_is_active" name="is_active" value="1" checked>
                                <label class="form-check-label fw-semibold small text-dark" for="sc_is_active">
                                    Aktifkan Sesi Sekarang (Tampil di Sidebar &amp; Siap Scan Barcode)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitSesiCustom" class="btn btn-sm btn-success fw-bold px-3.5" style="background-color: #046B26; border-color: #046B26;">
                        <i class="bi bi-save me-1"></i>Simpan &amp; Buat QR
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let currentFilter = 'active'; // Default: Sesuai yang tampil di sidebar!
    let searchQuery = '';

    // Apply Filter & Search Logic
    function applyFiltering() {
        let visibleRowsCount = 0;

        $('.kepanitiaan-card').each(function() {
            const card = $(this);
            let cardVisibleRows = 0;

            card.find('.sesi-row').each(function() {
                const row = $(this);
                const isActive = row.attr('data-active') === '1';
                const searchData = (row.attr('data-search') || '').toLowerCase();

                let matchesFilter = true;
                if (currentFilter === 'active') {
                    matchesFilter = isActive;
                } else if (currentFilter === 'closed') {
                    matchesFilter = !isActive;
                }

                let matchesSearch = true;
                if (searchQuery.length > 0) {
                    matchesSearch = searchData.includes(searchQuery);
                }

                if (matchesFilter && matchesSearch) {
                    row.show();
                    cardVisibleRows++;
                    visibleRowsCount++;
                } else {
                    row.hide();
                }
            });

            // Hide whole card if no sessions match
            if (cardVisibleRows > 0) {
                card.show();
            } else {
                card.hide();
            }
        });

        if (visibleRowsCount === 0) {
            $('#filter-empty-alert').removeClass('d-none');
        } else {
            $('#filter-empty-alert').addClass('d-none');
        }
    }

    // Filter pill button click
    $('.btn-filter-pill').on('click', function() {
        $('.btn-filter-pill').removeClass('active');
        $(this).addClass('active');
        currentFilter = $(this).attr('data-filter');
        applyFiltering();
    });

    // Search input typing
    $('#input-search-sesi').on('keyup', function() {
        searchQuery = $(this).val().toLowerCase().trim();
        applyFiltering();
    });

    // Run initial filter on page load (Default: show active sessions that are on the sidebar)
    applyFiltering();

    // Toggle switch handler
    $('.toggle-status').on('change', function() {
        const checkbox = $(this);
        const sesiId = checkbox.data('id');
        const slug = checkbox.data('slug') || sesiId;
        const nama = checkbox.data('nama');
        const kepanitiaanId = checkbox.data('kepanitiaan-id');
        const isChecked = checkbox.is(':checked');

        // Disable checkbox while processing
        checkbox.prop('disabled', true);

        $.ajax({
            url: "{{ url('pengaturan-absensi') }}/" + sesiId + "/toggle",
            type: 'POST',
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                checkbox.prop('disabled', false);
                if (response.success) {
                    const row = $('#row-sesi-{{ "" }}' + sesiId);
                    const badge = $('#badge-status-' + sesiId);
                    const pulse = $('.status-pulse-' + sesiId);

                    row.attr('data-active', response.is_active ? '1' : '0');

                    if (response.is_active) {
                        badge.removeClass('bg-secondary').addClass('bg-success');
                        badge.find('i').removeClass('bi-x-circle-fill').addClass('bi-check-circle-fill');
                        badge.find('.badge-status-text').text('Aktif (Tampil di Sidebar)');
                        pulse.removeClass('status-dot-closed').addClass('pulse-dot-indicator');
                    } else {
                        badge.removeClass('bg-success').addClass('bg-secondary');
                        badge.find('i').removeClass('bi-check-circle-fill').addClass('bi-x-circle-fill');
                        badge.find('.badge-status-text').text('Tutup (Sembunyi)');
                        pulse.removeClass('pulse-dot-indicator').addClass('status-dot-closed');
                    }

                    // Update counter badges
                    if (response.active_count !== undefined) {
                        $('#stat-active-sessions').text(response.active_count);
                        $('#badge-count-active').text(response.active_count);
                    }
                    if (response.closed_count !== undefined) {
                        $('#stat-closed-sessions').text(response.closed_count);
                        $('#badge-count-closed').text(response.closed_count);
                    }
                    if (response.total_count !== undefined) {
                        $('#stat-total-sessions').text(response.total_count);
                        $('#badge-count-total').text(response.total_count);
                    }

                    // Update kepanitiaan card summary count
                    const kepCard = $('[data-kepanitiaan-id="' + kepanitiaanId + '"]');
                    let currentActiveInKep = kepCard.find('.sesi-row[data-active="1"]').length;
                    kepCard.find('.kep-active-count').text(currentActiveInKep);

                    // Live Real-Time Sidebar update!
                    if (typeof window.updateSidebarActiveSession === 'function') {
                        window.updateSidebarActiveSession({
                            id: response.id || sesiId,
                            nama: response.nama || nama,
                            url: response.url || ("{{ url('presensi/sesi') }}/" + sesiId),
                            is_active: response.is_active,
                            active_count: response.active_count
                        });
                    }

                    // Re-apply filter if user is viewing active-only or closed-only
                    applyFiltering();

                    // Toast SweetAlert notification
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: response.message || 'Status sesi berhasil diubah.',
                        showConfirmButton: false,
                        timer: 2500,
                        timerProgressBar: true
                    });
                }
            },
            error: function(xhr) {
                checkbox.prop('disabled', false);
                // Revert switch state
                checkbox.prop('checked', !isChecked);

                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Mengubah Status',
                    text: xhr.responseJSON?.message || 'Terjadi kesalahan sistem saat mengubah status absensi.',
                });
            }
        });
    });

    // Delete Sesi Presensi with SweetAlert2 Confirmation
    $(document).on('click', '.btn-delete-sesi', function(e) {
        e.preventDefault();
        const btn = $(this);
        const sesiId = btn.data('id');
        const namaSesi = btn.data('nama');
        const deleteUrl = btn.data('url');
        const row = $('#row-sesi-' + sesiId);
        const kepCard = btn.closest('.kepanitiaan-card');

        Swal.fire({
            title: 'Hapus Sesi Presensi?',
            html: `Apakah Anda yakin ingin menghapus sesi <strong>${namaSesi}</strong>?<br><span class="text-danger small mt-1 d-block"><i class="bi bi-exclamation-triangle me-1"></i>Seluruh rekaman data presensi pegawai pada sesi ini juga akan dihapus.</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-trash-fill me-1"></i> Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                btn.prop('disabled', true);
                $.ajax({
                    url: deleteUrl,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Dihapus',
                                text: response.message || 'Sesi presensi berhasil dihapus.',
                                timer: 2000,
                                showConfirmButton: false
                            });

                            // Animate removal of the row
                            row.fadeOut(350, function() {
                                $(this).remove();

                                // Update counters
                                const remainingRows = kepCard.find('.sesi-row').length;
                                const activeInKep = kepCard.find('.sesi-row[data-active="1"]').length;
                                kepCard.find('.kep-active-count').text(activeInKep);
                                kepCard.find('.kep-session-summary').html(`<span class="text-success fw-bold kep-active-count">${activeInKep}</span> dari ${remainingRows} Sesi Aktif`);

                                // If no sessions left in this kepanitiaan card
                                if (remainingRows === 0) {
                                    kepCard.fadeOut(300, function() { $(this).remove(); });
                                }

                                // Update global counter badges
                                let currentTotal = parseInt($('#badge-count-total').text()) || 1;
                                let newTotal = Math.max(0, currentTotal - 1);
                                $('#stat-total-sessions').text(newTotal);
                                $('#badge-count-total').text(newTotal);

                                if (row.attr('data-active') === '1') {
                                    let curActive = parseInt($('#badge-count-active').text()) || 1;
                                    let newActive = Math.max(0, curActive - 1);
                                    $('#stat-active-sessions').text(newActive);
                                    $('#badge-count-active').text(newActive);
                                } else {
                                    let curClosed = parseInt($('#badge-count-closed').text()) || 1;
                                    let newClosed = Math.max(0, curClosed - 1);
                                    $('#stat-closed-sessions').text(newClosed);
                                    $('#badge-count-closed').text(newClosed);
                                }

                                // Remove from sidebar if active
                                if (typeof window.updateSidebarActiveSession === 'function') {
                                    window.updateSidebarActiveSession({
                                        id: sesiId,
                                        is_active: false
                                    });
                                }
                                $('#sidebar-sesi-item-' + sesiId).remove();
                            });
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false);
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menghapus Sesi',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan sistem saat menghapus sesi presensi.',
                        });
                    }
                });
            }
        });
    });

    // ─────────────────────────────────────────────────────────────────────────
    // Modal Buat / Edit Sesi Absensi Custom
    // ─────────────────────────────────────────────────────────────────────────
    function toggleCustomSesiTimeBoxes(mode) {
        if (mode === 'datang_pulang') {
            $('#wrapper_jam_datang').removeClass('d-none').removeClass('col-md-12').addClass('col-md-6');
            $('#wrapper_jam_pulang').removeClass('d-none').removeClass('col-md-12').addClass('col-md-6');
            $('#label_group_datang').text('Rentang Jam Datang (24 Jam)');
        } else if (mode === 'pulang') {
            $('#wrapper_jam_datang').addClass('d-none');
            $('#wrapper_jam_pulang').removeClass('d-none').removeClass('col-md-6').addClass('col-md-12');
        } else {
            $('#wrapper_jam_datang').removeClass('d-none').removeClass('col-md-6').addClass('col-md-12');
            $('#wrapper_jam_pulang').addClass('d-none');
            $('#label_group_datang').text(mode === 'rapat' ? 'Rentang Jam Rapat (24 Jam)' : 'Rentang Jam Datang (24 Jam)');
        }
    }

    $('#sc_jenis_absen').on('change', function() {
        toggleCustomSesiTimeBoxes($(this).val());
    });

    function setTimeFieldVal(selector, val) {
        const el = document.querySelector(selector);
        if (!el) return;
        if (el._flatpickr) {
            el._flatpickr.setDate(val || '', false, 'H:i');
        } else {
            el.value = val || '';
        }
    }

    $('#btnOpenCreateSesiCustom').on('click', function() {
        $('#sesi_custom_id').val('');
        $('#modalSesiCustomLabel span').text('Buat Sesi Absensi Kepanitiaan Custom');
        $('#btnSubmitSesiCustom').html('<i class="bi bi-save me-1"></i>Simpan &amp; Buat QR');
        $('#wrapper_select_kepanitiaan').removeClass('d-none');
        $('#sc_kepanitiaan_id').prop('required', true).val('');
        $('#sc_nama_sesi').val('');
        $('#sc_tanggal').val('{{ date("Y-m-d") }}');
        $('#sc_jenis_absen').val('datang_pulang');
        setTimeFieldVal('#sc_wmd', '07:00');
        setTimeFieldVal('#sc_wsd', '09:00');
        setTimeFieldVal('#sc_wmp', '15:00');
        setTimeFieldVal('#sc_wsp', '17:00');
        $('#sc_is_active').prop('checked', true);
        toggleCustomSesiTimeBoxes('datang_pulang');

        const modalEl = document.getElementById('modalSesiCustom');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });

    $(document).on('click', '.btn-edit-sesi-custom', function() {
        const btn = $(this);
        const mode = btn.data('jenis') || 'datang_pulang';
        $('#sesi_custom_id').val(btn.data('id'));
        $('#modalSesiCustomLabel span').text('Edit Sesi Absensi Custom');
        $('#btnSubmitSesiCustom').html('<i class="bi bi-check2-circle me-1"></i>Perbarui Sesi');
        $('#wrapper_select_kepanitiaan').addClass('d-none');
        $('#sc_kepanitiaan_id').prop('required', false).val(btn.data('kepanitiaan-id'));
        $('#sc_nama_sesi').val(btn.data('nama'));
        $('#sc_tanggal').val(btn.data('tanggal') || '{{ date("Y-m-d") }}');
        $('#sc_jenis_absen').val(mode);
        setTimeFieldVal('#sc_wmd', btn.data('wmd') || '');
        setTimeFieldVal('#sc_wsd', btn.data('wsd') || '');
        setTimeFieldVal('#sc_wmp', btn.data('wmp') || '');
        setTimeFieldVal('#sc_wsp', btn.data('wsp') || '');
        $('#sc_is_active').prop('checked', String(btn.data('active')) === '1');
        toggleCustomSesiTimeBoxes(mode);

        const modalEl = document.getElementById('modalSesiCustom');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });

    $('#formSesiCustom').on('submit', function(e) {
        e.preventDefault();
        const sesiId = $('#sesi_custom_id').val();
        const kepId = $('#sc_kepanitiaan_id').val();

        if (!sesiId && !kepId) {
            Swal.fire({ icon: 'warning', title: 'Pilih Kepanitiaan', text: 'Silakan pilih kegiatan kepanitiaan terlebih dahulu.' });
            return;
        }

        const url = sesiId
            ? `{{ url('presensi/sesi') }}/${sesiId}`
            : `{{ url('kepanitiaan') }}/${kepId}/sesi`;

        const payload = {
            _token: '{{ csrf_token() }}',
            nama_sesi: $('#sc_nama_sesi').val(),
            jenis_absen: $('#sc_jenis_absen').val(),
            tanggal: $('#sc_tanggal').val(),
            waktu_mulai_datang: $('#sc_wmd').val(),
            waktu_selesai_datang: $('#sc_wsd').val(),
            waktu_mulai_pulang: $('#sc_wmp').val(),
            waktu_selesai_pulang: $('#sc_wsp').val(),
            is_active: $('#sc_is_active').is(':checked') ? 1 : 0,
        };
        if (sesiId) {
            payload._method = 'PUT';
        }

        const submitBtn = $('#btnSubmitSesiCustom');
        submitBtn.prop('disabled', true);

        $.ajax({
            url: url,
            type: 'POST',
            data: payload,
            success: function(res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: res.message || 'Sesi absensi berhasil disimpan.',
                    timer: 1600,
                    showConfirmButton: false
                }).then(() => window.location.reload());
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false);
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Menyimpan',
                    text: xhr.responseJSON?.message || 'Periksa kembali isian form sesi absensi.'
                });
            }
        });
    });
});
</script>
@endpush
