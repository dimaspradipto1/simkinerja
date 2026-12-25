@extends('layouts.dashboard.template')

@section('content')
@php
    $defaultSession = $activeSessions->first();
@endphp
<section class="section">
    <!-- Quick Scan Absensi Barcode (Wajib untuk Semua Personel SK) -->
    <div class="card shadow-sm border-0 mb-3" style="background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border: 1px solid #bbf7d0 !important; border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <div class="row align-items-center g-2">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white fs-5 shadow-sm" style="width: 38px; height: 38px; min-width: 38px; background: linear-gradient(135deg, #046B26 0%, #16a34a 100%);">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold m-0 text-dark" style="font-size: 0.9rem;">Scan Absensi Kehadiran (Wajib SK)</h6>
                                @if($defaultSession)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">{{ $activeSessions->count() }} Sesi Aktif</span>
                                @endif
                            </div>
                            <p class="m-0 text-muted small">
                                @if($defaultSession)
                                    Sesi aktif: <strong>{{ $defaultSession->nama_sesi }}</strong> ({{ optional($defaultSession->kepanitiaan)->uraian_tugas ?? 'Kepanitiaan' }}).
                                @else
                                    Scan QR Code untuk mencatat kehadiran Anda pada sesi rapat atau pelaksanaan kepanitiaan yang sedang aktif.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <button type="button"
                            class="btn btn-success btn-sm rounded-pill shadow-sm btn-scan-barcode-modal d-inline-flex align-items-center justify-content-center px-3 py-1 fw-semibold"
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

    <!-- 4 Kartu Ringkasan Sesuai Role -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-xl-3">
            <a href="{{ route('kepanitiaan.workspace.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 42px; height: 42px; background: #ecfdf5; color: #046B26; font-size: 1.25rem;">
                            <i class="bi bi-folder2-open"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ $isAdmin ? 'Total Kepanitiaan' : 'Kepanitiaan Saya' }}</div>
                            <div class="fw-bold text-dark fs-5 lh-sm">{{ $kepanitiaans->count() }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-6 col-xl-3">
            <a href="{{ $isAdmin ? route('pengaturan-absensi.active') : '#sesiAktifCard' }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 42px; height: 42px; background: #e0f2fe; color: #0284c7; font-size: 1.25rem;">
                            <i class="bi bi-broadcast"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Sesi Absensi Aktif</div>
                            <div class="fw-bold text-dark fs-5 lh-sm">{{ $activeSessions->count() }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-6 col-xl-3">
            <a href="{{ route('rekapitulasi-absensi.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 42px; height: 42px; background: #fef3c7; color: #b45309; font-size: 1.25rem;">
                            <i class="bi bi-person-check-fill"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ $isAdmin ? 'Total Presensi Barcode' : 'Presensi Saya' }}</div>
                            <div class="fw-bold text-dark fs-5 lh-sm">{{ number_format($totalPresensi) }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-6 col-xl-3">
            <a href="{{ $isAdmin ? route('kepanitiaan.master-jenis.index') : route('kepanitiaan.workspace.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                             style="width: 42px; height: 42px; background: #f3e8ff; color: #7e22ce; font-size: 1.25rem;">
                            <i class="bi {{ $isAdmin ? 'bi-list-ul' : 'bi-file-earmark-check' }}"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ $isAdmin ? 'Master Jenis Panitia' : 'Dokumen LPJ' }}</div>
                            <div class="fw-bold text-dark fs-5 lh-sm">{{ $isAdmin ? $totalMasterJenis : $pendingLpjCount }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Sesi Absensi Aktif Hari Ini (Tampil hanya jika ada sesi aktif) -->
    @if($activeSessions->isNotEmpty())
        <div class="card shadow-sm border-0 mb-3" id="sesiAktifCard">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <h5 class="card-title m-0 fw-bold text-dark fs-6">
                    <i class="bi bi-qr-code-scan me-2 text-success"></i>Sesi Absensi Aktif Siap Scan
                </h5>
            </div>
            <div class="card-body p-2">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sesi &amp; Kepanitiaan</th>
                                <th>Tanggal &amp; Jam</th>
                                <th class="text-center">Mode</th>
                                <th class="text-center">Status Anda</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeSessions as $sesi)
                                @php
                                    $myPres = $userPresensiMap->get($sesi->id);
                                    $sudahDatang = $myPres && $myPres->hadir_datang === 'Hadir';
                                    $sudahPulang = $myPres && $myPres->hadir_pulang === 'Hadir';
                                    $isTwoScan = $sesi->jenis_absen === 'datang_pulang';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $sesi->nama_sesi }}</div>
                                        <small class="text-muted">{{ optional($sesi->kepanitiaan)->uraian_tugas ?? 'Kepanitiaan' }}</small>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $sesi->tanggal ? \Carbon\Carbon::parse($sesi->tanggal)->translatedFormat('d M Y') : '-' }}
                                        <small class="text-muted d-block">
                                            {{ $sesi->waktu_mulai_datang ? substr($sesi->waktu_mulai_datang, 0, 5) : '-' }}-{{ $sesi->waktu_selesai_datang ? substr($sesi->waktu_selesai_datang, 0, 5) : '-' }}
                                        </small>
                                    </td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $isTwoScan ? '2x Scan' : '1x Scan' }}</span></td>
                                    <td class="text-center">
                                        @if($sudahDatang && (!$isTwoScan || $sudahPulang))
                                            <span class="badge bg-success">Sudah Absen</span>
                                        @elseif($sudahDatang)
                                            <span class="badge bg-warning text-dark">Belum Pulang</span>
                                        @else
                                            <span class="badge bg-danger">Belum Scan</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button"
                                                class="btn btn-success btn-sm"
                                                data-title="{{ $sesi->nama_sesi }}"
                                                data-slug="{{ $sesi->legacy_slug ?? 'sesi-' . $sesi->id }}"
                                                data-token="{{ $sesi->token }}"
                                                data-active="1"
                                                onclick="window.openScanBarcodeModal(this)">
                                            <i class="bi bi-camera-fill me-1"></i>Scan
                                        </button>
                                        <a href="{{ route('presensi.sesi.show', $sesi->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- Daftar Workspace Kepanitiaan (DataTable 10 Baris) -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <h5 class="card-title m-0 fw-bold text-dark fs-6">
                <i class="bi bi-folder2-open me-2 text-primary"></i>{{ $isAdmin ? 'Daftar Kepanitiaan (SK → Absensi → LPJ)' : 'Kepanitiaan Saya' }}
            </h5>
            <a href="{{ route('kepanitiaan.workspace.index') }}" class="btn btn-primary btn-sm fw-semibold">
                <i class="bi {{ $isAdmin ? 'bi-plus-circle' : 'bi-arrow-right-circle' }} me-1"></i>{{ $isAdmin ? 'Kelola / Buat Kepanitiaan' : 'Lihat Semua Kepanitiaan Saya' }}
            </a>
        </div>
        <div class="card-body mt-2">
            @if($kepanitiaans->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-folder-x fs-2 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada kepanitiaan yang terdaftar untuk akun Anda</div>
                    <small>Setelah Admin mengunggah SK Kepanitiaan yang memuat nama Anda, ruang kerja kepanitiaan akan otomatis tampil di sini.</small>
                </div>
            @else
                <div class="table-responsive">
                    <table id="dashKepanitiaanTable" class="table table-striped table-bordered align-middle" style="width: 100%;">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 45px;">No</th>
                                <th>Nama Kepanitiaan</th>
                                <th>Periode</th>
                                <th>Peran Anda di SK</th>
                                <th class="text-center">Progress</th>
                                <th class="text-center">Tahap</th>
                                <th class="text-center" style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kepanitiaans as $idx => $kp)
                                @php
                                    $myPos = $kp->getUserSkPosition($user) ?: ($isAdmin ? 'Administrator' : 'Peserta');
                                    $hasSk = (bool) $kp->skKepanitiaan;
                                    $sesiCount = $kp->sesiAbsensis->count();
                                    $lpjCount = $kp->lpjs->count();
                                    $tahap = $kp->tahap_label;
                                    $tahapClass = match($tahap) {
                                        'Selesai' => 'bg-success',
                                        'Validasi LPJ' => 'bg-warning text-dark',
                                        'Pelaksanaan' => 'bg-primary',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $kp->uraian_tugas }}</div>
                                        <small class="text-muted">{{ optional($kp->jenisKepanitiaan)->nama ?? 'Kepanitiaan' }}</small>
                                    </td>
                                    <td class="text-nowrap">{{ $kp->periodeAkademik ? ($kp->periodeAkademik->formatted_ta ?? $kp->periodeAkademik->nama_periode) : '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $myPos }}</span></td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge {{ $hasSk ? 'bg-success-subtle text-success border' : 'bg-light text-muted border' }}">SK {{ $hasSk ? '✓' : '—' }}</span>
                                        <span class="badge bg-light text-dark border">{{ $sesiCount }} Sesi</span>
                                        <span class="badge bg-light text-dark border">{{ $lpjCount }} LPJ</span>
                                    </td>
                                    <td class="text-center"><span class="badge {{ $tahapClass }}">{{ $tahap }}</span></td>
                                    <td class="text-center">
                                        <a href="{{ route('kepanitiaan.workspace.show', $kp->id) }}" class="btn btn-primary btn-sm fw-semibold">Buka</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && $.fn.DataTable && document.getElementById('dashKepanitiaanTable')) {
        $('#dashKepanitiaanTable').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50], [10, 25, 50]],
            ordering: true,
            columnDefs: [{ orderable: false, targets: [0, 6] }],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                paginate: { first: "Pertama", last: "Terakhir", next: "Berikutnya", previous: "Sebelumnya" }
            }
        });
    }
});
</script>
@endpush
