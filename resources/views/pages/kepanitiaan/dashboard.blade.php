@extends('layouts.dashboard.template')

@section('content')
@php
    $defaultSession = $activeSessions->first();
@endphp
<div class="container-fluid px-0">
    <!-- Quick Scan Absensi Kehadiran Kepanitiaan -->
    <div class="card shadow-sm border-0 mb-3" style="background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border: 1px solid #bbf7d0 !important; border-radius: 12px;">
        <div class="card-body p-3">
            <div class="row align-items-center g-2">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white fs-5 shadow-sm" style="width: 42px; height: 42px; min-width: 42px; background: linear-gradient(135deg, #198754 0%, #20c997 100%);">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold m-0 fs-6 text-dark">Scan Absensi Kehadiran</h6>
                                @if($defaultSession)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 0.68rem;">Sesi Aktif</span>
                                @endif
                            </div>
                            <p class="m-0 text-muted small" style="font-size: 0.78rem;">
                                @if($defaultSession)
                                    Sesi: <strong>{{ $defaultSession->nama_sesi }}</strong> ({{ $defaultSession->kepanitiaan->uraian_tugas ?? 'Kepanitiaan' }}).
                                @else
                                    Scan QR Code untuk mencatat kehadiran Anda pada sesi kepanitiaan yang aktif.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <button type="button"
                            class="btn btn-success btn-sm rounded-pill shadow-sm btn-scan-barcode-modal d-inline-flex align-items-center justify-content-center px-3 py-1.5 fw-semibold"
                            @if($defaultSession)
                                data-title="{{ $defaultSession->nama_sesi }}"
                                data-slug="{{ $defaultSession->legacy_slug ?? 'sesi-' . $defaultSession->id }}"
                                data-token="{{ $defaultSession->token }}"
                            @else
                                data-title="Absensi Kehadiran Kepanitiaan"
                            @endif
                            data-active="1"
                            onclick="window.openScanBarcodeModal(this)">
                        <i class="bi bi-camera-fill me-2"></i>
                        <span>Scan Sekarang</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Ringkasan Statistik Kepanitiaan -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ $isAdmin ? route('pengaturan-absensi.active') : '#daftarSesiAktif' }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 52px; height: 52px; background: #ecfdf5; color: #046B26; font-size: 1.45rem;">
                            <i class="bi bi-broadcast"></i>
                        </div>
                        <div>
                            <div class="text-muted fw-semibold" style="font-size: 0.78rem;">Sesi Absensi Aktif</div>
                            <div class="fw-bold text-dark fs-4 lh-sm">{{ $activeSessions->count() }}</div>
                            <div class="text-success" style="font-size: 0.74rem;">Dari {{ $totalSessions }} total sesi</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('rekapitulasi-absensi.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 52px; height: 52px; background: #e0f2fe; color: #0284c7; font-size: 1.45rem;">
                            <i class="bi bi-person-check-fill"></i>
                        </div>
                        <div>
                            <div class="text-muted fw-semibold" style="font-size: 0.78rem;">{{ $isAdmin ? 'Total Presensi Tercatat' : 'Presensi Saya' }}</div>
                            <div class="fw-bold text-dark fs-4 lh-sm">{{ number_format($totalPresensi) }}</div>
                            <div class="text-primary" style="font-size: 0.74rem;">Lihat rekapitulasi &rarr;</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('lpj.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 52px; height: 52px; background: #fef3c7; color: #b45309; font-size: 1.45rem;">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </div>
                        <div>
                            <div class="text-muted fw-semibold" style="font-size: 0.78rem;">Laporan LPJ</div>
                            <div class="fw-bold text-dark fs-4 lh-sm">{{ number_format($totalLpj) }}</div>
                            <div class="text-warning-emphasis" style="font-size: 0.74rem;">Kelola dokumen LPJ &rarr;</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ $isAdmin ? route('sk-kepanitiaan.index') : route('rekapitulasi-kepanitiaan.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 52px; height: 52px; background: #f3e8ff; color: #7e22ce; font-size: 1.45rem;">
                            <i class="bi bi-award-fill"></i>
                        </div>
                        <div>
                            <div class="text-muted fw-semibold" style="font-size: 0.78rem;">SK Kepanitiaan</div>
                            <div class="fw-bold text-dark fs-4 lh-sm">{{ number_format($totalSk) }}</div>
                            <div style="font-size: 0.74rem; color: #7e22ce;">{{ $isAdmin ? 'Kelola SK & personel →' : 'Rekap kepanitiaan →' }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Sesi Absensi Kepanitiaan Aktif -->
    <div class="card border-0 shadow-sm mb-4" id="daftarSesiAktif" style="border-radius: 14px;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-qr-code-scan text-success me-2"></i>Sesi Absensi Kepanitiaan Aktif
                </h6>
                <small class="text-muted">Urutan dari sesi terbaru ke lama yang siap digunakan untuk presensi barcode</small>
            </div>
            @if($isAdmin)
                <div class="d-flex gap-2">
                    <a href="{{ route('pengaturan-absensi.active') }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">
                        Lihat Semua Aktif
                    </a>
                    <a href="{{ route('pengaturan-absensi.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        Status Sesi
                    </a>
                </div>
            @endif
        </div>
        <div class="card-body p-3 p-md-4">
            @if($activeSessions->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-calendar2-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <div class="fw-semibold text-dark mb-1">Belum ada sesi absensi kepanitiaan yang aktif</div>
                    <p class="small mb-3">Buat sesi baru atau aktifkan sesi yang sudah ada agar muncul di sini.</p>
                    @if($isAdmin)
                        <a href="{{ route('pengaturan-absensi.create') }}" class="btn btn-sm btn-success rounded-pill px-3">
                            <i class="bi bi-plus-circle me-1"></i>Buat Sesi Absensi
                        </a>
                    @endif
                </div>
            @else
                <div class="row g-3">
                    @foreach($activeSessions as $sesi)
                        @php
                            $myPres = $userPresensiMap->get($sesi->id);
                            $sudahDatang = $myPres && $myPres->hadir_datang === 'Hadir';
                            $sudahPulang = $myPres && $myPres->hadir_pulang === 'Hadir';
                            $isTwoScan = $sesi->jenis_absen === 'datang_pulang';
                            $tglIndo = $sesi->tanggal ? \Carbon\Carbon::parse($sesi->tanggal)->translatedFormat('d F Y') : '-';
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between bg-white" style="border-color: #e2e8f0 !important;">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Aktif &bull; {{ $isTwoScan ? '2 Kali Scan' : '1 Kali Scan' }}
                                        </span>
                                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            <i class="bi bi-people-fill text-success me-1"></i>{{ $sesi->presensis_count }} Hadir
                                        </span>
                                    </div>

                                    <h6 class="fw-bold text-dark mb-1">{{ $sesi->nama_sesi }}</h6>
                                    <div class="text-muted small mb-2">
                                        <i class="bi bi-briefcase me-1"></i>{{ optional($sesi->kepanitiaan)->nama_kegiatan ?? 'Kepanitiaan' }}
                                        @if($sesi->periode_label)
                                            <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.68rem;">{{ $sesi->periode_label }}</span>
                                        @endif
                                    </div>

                                    <div class="small text-secondary d-flex flex-column gap-1 mb-3">
                                        <div><i class="bi bi-calendar-event me-1 text-success"></i>{{ $tglIndo }}</div>
                                        <div>
                                            <i class="bi bi-clock me-1 text-success"></i>
                                            Datang: {{ $sesi->jam_datang_mulai ? substr($sesi->jam_datang_mulai, 0, 5) : '-' }} - {{ $sesi->jam_datang_selesai ? substr($sesi->jam_datang_selesai, 0, 5) : '-' }}
                                            @if($isTwoScan)
                                                &bull; Pulang: {{ $sesi->jam_pulang_mulai ? substr($sesi->jam_pulang_mulai, 0, 5) : '-' }} - {{ $sesi->jam_pulang_selesai ? substr($sesi->jam_pulang_selesai, 0, 5) : '-' }}
                                            @endif
                                        </div>
                                        @if($sudahDatang)
                                            <div class="mt-1">
                                                @if(!$isTwoScan || $sudahPulang)
                                                    <span class="badge bg-success text-white rounded-pill"><i class="bi bi-check-circle-fill me-1"></i>Anda Sudah Absen Lengkap</span>
                                                @else
                                                    <span class="badge bg-warning text-dark rounded-pill"><i class="bi bi-clock-history me-1"></i>Sudah Datang, Belum Scan Pulang</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="d-flex gap-2 pt-2 border-top">
                                    <a href="{{ route('presensi.sesi.show', $sesi->id) }}" class="btn btn-sm btn-success flex-grow-1 fw-semibold">
                                        <i class="bi bi-box-arrow-in-right me-1"></i>Buka Absensi
                                    </a>
                                    @if($isAdmin || $user->isKoordinatorPanitia())
                                        <a href="{{ route('presensi.sesi.qr-display', $sesi->id) }}" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold" title="Tampilkan Layar QR Barcode">
                                            <i class="bi bi-qr-code"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Baris Bawah: LPJ Terbaru & Akses Cepat Alur Kepanitiaan -->
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-file-earmark-check text-warning me-2"></i>Laporan Pertanggungjawaban (LPJ) Terbaru
                        </h6>
                        <small class="text-muted">Dokumen LPJ kegiatan kepanitiaan terbaru</small>
                    </div>
                    <a href="{{ route('lpj.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">Semua LPJ</a>
                </div>
                <div class="card-body p-0">
                    @if($recentLpjs->isEmpty())
                        <div class="text-center py-5 text-muted px-3">
                            <i class="bi bi-file-earmark-text fs-2 d-block mb-2 opacity-50"></i>
                            <div class="fw-semibold text-dark mb-1">Belum ada data LPJ</div>
                            <p class="small mb-3">Unggah atau buat laporan pertanggungjawaban kepanitiaan Anda di sini.</p>
                            @if($user->canAccessLpj())
                                <a href="{{ route('lpj.create') }}" class="btn btn-sm btn-success rounded-pill px-3">
                                    <i class="bi bi-plus-circle me-1"></i>Tambah LPJ
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Nama LPJ / Kepanitiaan</th>
                                        <th>Tanggal</th>
                                        <th class="text-end pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentLpjs as $lpj)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-semibold text-dark">{{ $lpj->nama_lpj }}</div>
                                                <div class="text-muted small">{{ $lpj->nama_kepanitiaan ?: (optional($lpj->kepanitiaan)->nama_kegiatan ?? '-') }}</div>
                                            </td>
                                            <td class="text-nowrap text-muted">
                                                {{ $lpj->tanggal_kegiatan ? $lpj->tanggal_kegiatan->translatedFormat('d M Y') : '-' }}
                                            </td>
                                            <td class="text-end pe-4 text-nowrap">
                                                <a href="{{ route('lpj.show', $lpj->id) }}" class="btn btn-sm btn-light border text-success fw-semibold">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-compass text-success me-2"></i>Menu Cepat Kepanitiaan
                    </h6>
                    <small class="text-muted">Alur kerja lengkap dari absensi hingga LPJ</small>
                </div>
                <div class="list-group list-group-flush">
                    @if($isAdmin)
                        <a href="{{ route('pengaturan-absensi.create') }}" class="list-group-item list-group-item-action px-4 py-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-success-subtle text-success rounded-circle p-2"><i class="bi bi-plus-lg"></i></span>
                                <div>
                                    <div class="fw-semibold text-dark small">1. Buat Sesi Absensi Barcode</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">Atur nama sesi, tanggal, jam & mode 1x/2x scan</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </a>
                        <a href="{{ route('pengaturan-absensi.active') }}" class="list-group-item list-group-item-action px-4 py-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-info-subtle text-info rounded-circle p-2"><i class="bi bi-qr-code-scan"></i></span>
                                <div>
                                    <div class="fw-semibold text-dark small">2. Sesi Absensi Aktif</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">Pantau sesi aktif, buka layar QR & status aktif</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </a>
                    @endif

                    <a href="{{ route('rekapitulasi-absensi.index') }}" class="list-group-item list-group-item-action px-4 py-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge bg-primary-subtle text-primary rounded-circle p-2"><i class="bi bi-clipboard2-check"></i></span>
                            <div>
                                <div class="fw-semibold text-dark small">{{ $isAdmin ? '3. Rekapitulasi Absensi' : '1. Riwayat Presensi Saya' }}</div>
                                <div class="text-muted" style="font-size: 0.76rem;">Lihat daftar hadir, izin, sakit & ekspor laporan</div>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>

                    @if($isAdmin)
                        <a href="{{ route('sk-kepanitiaan.index') }}" class="list-group-item list-group-item-action px-4 py-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge rounded-circle p-2" style="background: #f3e8ff; color: #7e22ce;"><i class="bi bi-award"></i></span>
                                <div>
                                    <div class="fw-semibold text-dark small">4. SK Kepanitiaan</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">Unggah SK & kelola daftar personel panitia</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </a>
                    @endif

                    @if($user->canAccessLpj())
                        <a href="{{ route('lpj.index') }}" class="list-group-item list-group-item-action px-4 py-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-circle p-2"><i class="bi bi-file-earmark-text"></i></span>
                                <div>
                                    <div class="fw-semibold text-dark small">{{ $isAdmin ? '5. Laporan Pertanggungjawaban (LPJ)' : '2. Laporan Pertanggungjawaban (LPJ)' }}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">Daftar LPJ, unggah laporan & unduh template</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
