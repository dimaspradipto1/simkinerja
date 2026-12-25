@extends('layouts.dashboard.template')

@section('content')
<section class="section">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Header Ringkas Workspace Kepanitiaan -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <a href="{{ route('kepanitiaan.workspace.index') }}" class="btn btn-light border btn-sm py-0 px-2" title="Kembali ke Daftar Kepanitiaan">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <h5 class="m-0 fw-bold text-dark fs-6">{{ $kepanitiaan->uraian_tugas }}</h5>
                    <span class="badge bg-primary">{{ $kepanitiaan->tahap_label }}</span>
                </div>
                <div class="text-muted small">
                    {{ optional($kepanitiaan->jenisKepanitiaan)->nama ?? 'Kepanitiaan' }}
                    &bull; {{ $kepanitiaan->periodeAkademik ? ($kepanitiaan->periodeAkademik->formatted_ta ?? $kepanitiaan->periodeAkademik->nama_periode) : '-' }}
                    &bull; Tingkat: <strong>{{ $kepanitiaan->tingkat_kepanitiaan ?? 'Universitas' }}</strong>
                    &bull; Peran Anda: <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $userPosition }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($canManageSessions)
                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBuatSesiWorkspace">
                        <i class="bi bi-qr-code-scan me-1"></i>Buat Sesi Rapat / Absensi
                    </button>
                @endif
                @if($canUploadLpj)
                    <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalUploadLpjWorkspace">
                        <i class="bi bi-upload me-1"></i>Unggah LPJ
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- 4-Tab Workspace: 1. SK & Anggota | 2. Rapat & Absensi | 3. Rekap Wajib SK | 4. LPJ -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white pb-0 border-bottom-0">
            <ul class="nav nav-tabs nav-tabs-bordered" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeTab === 'sk' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-sk" type="button" role="tab">
                        <i class="bi bi-file-earmark-person"></i> 1. SK &amp; Anggota ({{ $skMembers->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeTab === 'absensi' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-absensi" type="button" role="tab">
                        <i class="bi bi-qr-code-scan"></i> 2. Rapat &amp; Absensi ({{ $totalSessions }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeTab === 'rekap' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-rekap" type="button" role="tab">
                        <i class="bi bi-clipboard2-check"></i> 3. Rekap Kehadiran
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeTab === 'lpj' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-lpj" type="button" role="tab">
                        <i class="bi bi-file-earmark-check"></i> 4. Pengumpulan &amp; Validasi LPJ ({{ $kepanitiaan->lpjs->count() }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body tab-content pt-3">
            <!-- TAB 1: SK & ANGGOTA PANITIA -->
            <div class="tab-pane fade {{ $activeTab === 'sk' ? 'show active' : '' }}" id="tab-sk" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        @if($kepanitiaan->skKepanitiaan)
                            <div class="fw-bold text-dark">
                                Nomor SK: {{ $kepanitiaan->skKepanitiaan->nomor_sk ?: '-' }}
                                @if($kepanitiaan->skKepanitiaan->file_sk)
                                    <a href="{{ asset('storage/' . $kepanitiaan->skKepanitiaan->file_sk) }}" target="_blank" class="btn btn-outline-danger btn-sm ms-2 py-0 px-2">
                                        <i class="bi bi-file-pdf me-1"></i>Lihat PDF SK
                                    </a>
                                @endif
                            </div>
                            <small class="text-muted">Seluruh personel terdaftar pada SK ini <strong>wajib melakukan absensi barcode</strong> di setiap sesi rapat &amp; pelaksanaan.</small>
                        @else
                            <div class="text-muted">Belum ada SK Kepanitiaan yang dihubungkan ke workspace ini.</div>
                        @endif
                    </div>
                    @if($isAdmin)
                        <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalAttachSk">
                            <i class="bi bi-link-45deg me-1"></i>{{ $kepanitiaan->skKepanitiaan ? 'Ganti / Unggah Ulang SK' : 'Hubungkan / Unggah SK PDF' }}
                        </button>
                    @endif
                </div>

                @if($skMembers->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Personel (SK)</th>
                                    <th>Jabatan / Posisi di SK</th>
                                    <th class="text-center">Status Akun</th>
                                    <th class="text-center">Kewajiban Absen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($skMembers as $i => $m)
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td class="fw-semibold">{{ $m['nama'] ?? '-' }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $m['posisi'] ?? 'Anggota' }}</span></td>
                                        <td class="text-center">
                                            @if(!empty($m['user_id']))
                                                <span class="badge bg-success">Terhubung</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Belum Link Akun</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Wajib Barcode</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- TAB 2: RAPAT & ABSENSI BARCODE -->
            <div class="tab-pane fade {{ $activeTab === 'absensi' ? 'show active' : '' }}" id="tab-absensi" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="small text-muted">
                        Daftar seluruh sesi rapat, gladi bersih, dan pelaksanaan kepanitiaan ini.
                    </div>
                    @if($canManageSessions)
                        <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBuatSesiWorkspace">
                            <i class="bi bi-plus-circle me-1"></i>Buat Sesi Rapat / Absensi
                        </button>
                    @endif
                </div>

                @if($kepanitiaan->sesiAbsensis->isEmpty())
                    <div class="text-center py-4 text-muted border rounded">
                        Belum ada sesi rapat atau absensi pada kepanitiaan ini.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Sesi Rapat / Kegiatan</th>
                                    <th>Tanggal &amp; Jam (24 Jam)</th>
                                    <th class="text-center">Mode Scan</th>
                                    <th class="text-center">Kehadiran</th>
                                    <th class="text-center">Status Sesi</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kepanitiaan->sesiAbsensis as $idx => $sesi)
                                    @php
                                        $myPres = $userPresensiMap->get($sesi->id);
                                        $sudahDatang = $myPres && $myPres->hadir_datang === 'Hadir';
                                        $sudahPulang = $myPres && $myPres->hadir_pulang === 'Hadir';
                                        $isTwoScan = $sesi->jenis_absen === 'datang_pulang';
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $sesi->nama_sesi }}</div>
                                            @if($sudahDatang)
                                                <span class="badge bg-success mt-1">
                                                    {{ (!$isTwoScan || $sudahPulang) ? 'Anda Sudah Absen' : 'Sudah Datang (Belum Pulang)' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            <div>{{ $sesi->tanggal ? \Carbon\Carbon::parse($sesi->tanggal)->translatedFormat('d M Y') : '-' }}</div>
                                            <small class="text-muted">
                                                Datang: {{ $sesi->waktu_mulai_datang ? substr($sesi->waktu_mulai_datang, 0, 5) : '-' }}-{{ $sesi->waktu_selesai_datang ? substr($sesi->waktu_selesai_datang, 0, 5) : '-' }}
                                                @if($isTwoScan)
                                                    | Pulang: {{ $sesi->waktu_mulai_pulang ? substr($sesi->waktu_mulai_pulang, 0, 5) : '-' }}-{{ $sesi->waktu_selesai_pulang ? substr($sesi->waktu_selesai_pulang, 0, 5) : '-' }}
                                                @endif
                                            </small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border">{{ $isTwoScan ? '2 Kali Scan' : '1 Kali Scan' }}</span>
                                        </td>
                                        <td class="text-center">
                                            <strong>{{ $sesi->presensis_count }}</strong>
                                            @if($skMembers->count() > 0)
                                                / {{ $skMembers->count() }} SK
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $sesi->is_active ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $sesi->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if($sesi->is_active)
                                                <button type="button"
                                                        class="btn btn-success btn-sm"
                                                        data-title="{{ $sesi->nama_sesi }}"
                                                        data-slug="{{ $sesi->legacy_slug ?? 'sesi-' . $sesi->id }}"
                                                        data-token="{{ $sesi->token }}"
                                                        data-active="1"
                                                        onclick="window.openScanBarcodeModal(this)"
                                                        title="Scan Barcode">
                                                    <i class="bi bi-camera-fill"></i> Scan
                                                </button>
                                            @endif
                                            <a href="{{ route('presensi.sesi.show', $sesi->id) }}" class="btn btn-outline-primary btn-sm" title="Detail Kehadiran">
                                                Detail
                                            </a>
                                            @if($canManageSessions)
                                                <a href="{{ route('presensi.sesi.qr-display', $sesi->id) }}" target="_blank" class="btn btn-dark btn-sm" title="Tampilkan Layar QR">
                                                    <i class="bi bi-qr-code"></i>
                                                </a>
                                                <form action="{{ route('kepanitiaan.workspace.toggle-session', [$kepanitiaan->id, $sesi->id]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="{{ $sesi->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                        <i class="bi {{ $sesi->is_active ? 'bi-pause-fill' : 'bi-play-fill' }}"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- TAB 3: REKAP KEHADIRAN WAJIB SK -->
            <div class="tab-pane fade {{ $activeTab === 'rekap' ? 'show active' : '' }}" id="tab-rekap" role="tabpanel">
                <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-3">
                    <div class="small">
                        <i class="bi bi-info-circle text-primary me-1"></i>
                        <strong>Aturan Wajib SK:</strong> Seluruh {{ $skMembers->count() }} personel di SK wajib melakukan absensi barcode pada {{ $totalSessions }} sesi kepanitiaan ini.
                    </div>
                    <a href="{{ route('rekapitulasi-absensi.index') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Buka Rekap Lengkap / Export
                    </a>
                </div>

                @php
                    $rowsToShow = $canViewFullRecap
                        ? $rekapAnggota
                        : $rekapAnggota->where('user_id', $user->id)->values();
                @endphp

                @if($rowsToShow->isEmpty())
                    <div class="text-center py-4 text-muted border rounded">
                        Belum ada data personel SK yang terhubung untuk direkap.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Personel</th>
                                    <th>Jabatan di SK</th>
                                    <th class="text-center">Hadir Barcode</th>
                                    <th class="text-center">Izin / Sakit</th>
                                    <th class="text-center">Belum Absen</th>
                                    <th class="text-center">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rowsToShow as $idx => $r)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold">{{ $r['nama'] }}</td>
                                        <td>{{ $r['posisi'] }}</td>
                                        <td class="text-center"><span class="badge bg-success">{{ $r['hadir'] }}</span></td>
                                        <td class="text-center"><span class="badge bg-warning text-dark">{{ $r['izin_sakit'] }}</span></td>
                                        <td class="text-center"><span class="badge {{ $r['belum_absen'] > 0 ? 'bg-danger' : 'bg-secondary' }}">{{ $r['belum_absen'] }}</span></td>
                                        <td class="text-center fw-bold">{{ $r['persen'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- TAB 4: PENGUMPULAN & VALIDASI LPJ -->
            <div class="tab-pane fade {{ $activeTab === 'lpj' ? 'show active' : '' }}" id="tab-lpj" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="small text-muted">
                        Pengumpulan dokumen LPJ kepanitiaan. Setelah LPJ disetujui, status kepanitiaan otomatis menjadi <strong>Selesai</strong>.
                    </div>
                    <div class="d-flex gap-2">
                        @if($lpjTemplate)
                            <a href="{{ route('lpj.template.download') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-download me-1"></i>Unduh Template LPJ
                            </a>
                        @endif
                        @if($canUploadLpj)
                            <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalUploadLpjWorkspace">
                                <i class="bi bi-upload me-1"></i>Unggah LPJ
                            </button>
                        @endif
                    </div>
                </div>

                @if($kepanitiaan->lpjs->isEmpty())
                    <div class="text-center py-4 text-muted border rounded">
                        Belum ada dokumen LPJ yang dikumpulkan untuk kepanitiaan ini.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Dokumen LPJ</th>
                                    <th>Pengunggah &amp; Tanggal</th>
                                    <th class="text-center">Berkas / Link</th>
                                    <th class="text-center">Status Validasi</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kepanitiaan->lpjs as $idx => $lpj)
                                    @php
                                        $stVal = $lpj->status_validasi ?? 'Menunggu Validasi';
                                        $stValClass = $stVal === 'Disetujui' ? 'bg-success' : ($stVal === 'Revisi' ? 'bg-danger' : 'bg-warning text-dark');
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $lpj->nama_lpj }}</div>
                                            @if($lpj->keterangan)
                                                <small class="text-muted">{{ $lpj->keterangan }}</small>
                                            @endif
                                            @if($lpj->catatan_validasi)
                                                <div class="small text-danger mt-1"><strong>Catatan Validasi:</strong> {{ $lpj->catatan_validasi }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ optional($lpj->user)->name ?? '-' }}</div>
                                            <small class="text-muted">{{ $lpj->tanggal_kegiatan ? $lpj->tanggal_kegiatan->translatedFormat('d M Y') : '-' }}</small>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if($lpj->file_lpj)
                                                <a href="{{ route('lpj.download', $lpj->id) }}" class="btn btn-outline-danger btn-sm">
                                                    <i class="bi bi-file-earmark-arrow-down me-1"></i>File
                                                </a>
                                            @endif
                                            @if($lpj->link_lpj)
                                                <a href="{{ $lpj->link_lpj }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                                    <i class="bi bi-link-45deg me-1"></i>Link
                                                </a>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $stValClass }}">{{ $stVal }}</span>
                                            @if($lpj->validator)
                                                <div class="small text-muted mt-1">{{ $lpj->validator->name }}</div>
                                            @endif
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if($canValidateLpj)
                                                <button type="button"
                                                        class="btn btn-primary btn-sm btn-validasi-lpj"
                                                        data-lpj-id="{{ $lpj->id }}"
                                                        data-lpj-nama="{{ $lpj->nama_lpj }}"
                                                        data-status="{{ $stVal }}"
                                                        data-catatan="{{ $lpj->catatan_validasi }}">
                                                    Validasi
                                                </button>
                                            @else
                                                <a href="{{ route('lpj.show', $lpj->id) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                                            @endif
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
</section>

@if($isAdmin)
<!-- Modal Hubungkan / Unggah SK -->
<div class="modal fade" id="modalAttachSk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('kepanitiaan.workspace.attach-sk', $kepanitiaan->id) }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Hubungkan / Unggah SK Kepanitiaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Unggah File SK Baru (PDF)</label>
                    <input type="file" name="file_sk" accept=".pdf" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nomor SK (Opsional)</label>
                    <input type="text" name="nomor_sk" class="form-control" placeholder="Otomatis dibaca dari PDF jika dikosongkan">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Atau Pilih dari Daftar SK yang Sudah Diunggah</label>
                    <select name="sk_kepanitiaan_id" class="form-select">
                        <option value="">-- Pilih SK Tersedia --</option>
                        @foreach($skList as $sk)
                            <option value="{{ $sk->id }}" {{ $kepanitiaan->sk_kepanitiaan_id == $sk->id ? 'selected' : '' }}>
                                {{ $sk->nama_kepanitiaan }} ({{ $sk->nomor_sk ?: 'Tanpa No' }} - {{ $sk->total_anggota }} org)
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan SK</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($canManageSessions)
<!-- Modal Buat Sesi Rapat / Absensi Langsung di Workspace -->
<div class="modal fade" id="modalBuatSesiWorkspace" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('kepanitiaan.workspace.store-session', $kepanitiaan->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Buat Sesi Rapat / Absensi Barcode</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label fw-semibold">Nama Sesi Rapat / Pelaksanaan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_sesi" class="form-control" placeholder="Contoh: Rapat Koordinasi 1 / Gladi Bersih / Hari-H" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Mode Scan <span class="text-danger">*</span></label>
                        <select name="jenis_absen" id="wsJenisAbsen" class="form-select" required>
                            <option value="rapat">1 Kali Scan (Rapat)</option>
                            <option value="datang_pulang">2 Kali Scan (Datang &amp; Pulang)</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Jam Datang Mulai (24 Jam)</label>
                        <input type="time" name="waktu_mulai_datang" class="form-control" value="08:00">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Jam Datang Selesai</label>
                        <input type="time" name="waktu_selesai_datang" class="form-control" value="10:00">
                    </div>
                </div>
                <div class="row g-2 mb-2 d-none" id="wsWrapPulang">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Jam Pulang Mulai</label>
                        <input type="time" name="waktu_mulai_pulang" class="form-control" value="15:00">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Jam Pulang Selesai</label>
                        <input type="time" name="waktu_selesai_pulang" class="form-control" value="17:00">
                    </div>
                </div>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="wsIsActive" checked>
                    <label class="form-check-label small fw-semibold" for="wsIsActive">Langsung aktifkan sesi (siap scan barcode)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="redirect_action" value="list" class="btn btn-primary btn-sm">Simpan Sesi</button>
                <button type="submit" name="redirect_action" value="qr" class="btn btn-dark btn-sm"><i class="bi bi-qr-code me-1"></i>Simpan &amp; Layar QR</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($canUploadLpj)
<!-- Modal Unggah LPJ -->
<div class="modal fade" id="modalUploadLpjWorkspace" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('kepanitiaan.workspace.store-lpj', $kepanitiaan->id) }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Unggah Laporan Pertanggungjawaban (LPJ)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label fw-semibold">Judul Dokumen LPJ <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lpj" class="form-control" value="LPJ {{ $kepanitiaan->uraian_tugas }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kegiatan" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Upload File LPJ (PDF / DOCX / ZIP, maks 20 MB)</label>
                    <input type="file" name="file_lpj" accept=".pdf,.doc,.docx,.zip" class="form-control">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Atau Link Google Drive (Opsional)</label>
                    <input type="url" name="link_lpj" class="form-control" placeholder="https://drive.google.com/...">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Keterangan Tambahan</label>
                    <textarea name="keterangan" rows="2" class="form-control" placeholder="Catatan singkat mengenai LPJ..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Kumpulkan LPJ</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($canValidateLpj)
<!-- Modal Validasi LPJ -->
<div class="modal fade" id="modalValidasiLpj" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formValidasiLpj" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Validasi Dokumen LPJ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2 small text-muted" id="validasiLpjTitle"></div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Keputusan Validasi <span class="text-danger">*</span></label>
                    <select name="status_validasi" id="validasiLpjStatus" class="form-select" required>
                        <option value="Disetujui">Disetujui (Tandai Kepanitiaan Selesai)</option>
                        <option value="Revisi">Minta Revisi</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Catatan Validasi (Opsional)</label>
                    <textarea name="catatan_validasi" id="validasiLpjCatatan" rows="3" class="form-control" placeholder="Tulis catatan bila perlu revisi atau apresiasi..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Validasi</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const wsJenis = document.getElementById('wsJenisAbsen');
    const wsPulang = document.getElementById('wsWrapPulang');
    if (wsJenis && wsPulang) {
        const syncPulang = () => {
            wsPulang.classList.toggle('d-none', wsJenis.value !== 'datang_pulang');
        };
        wsJenis.addEventListener('change', syncPulang);
        syncPulang();
    }

    const valModalEl = document.getElementById('modalValidasiLpj');
    const valForm = document.getElementById('formValidasiLpj');
    const valUrlTemplate = "{{ route('kepanitiaan.workspace.validate-lpj', ['id' => $kepanitiaan->id, 'lpjId' => '__LPJ__']) }}";
    document.querySelectorAll('.btn-validasi-lpj').forEach(function (btn) {
        btn.addEventListener('click', function () {
            valForm.action = valUrlTemplate.replace('__LPJ__', this.dataset.lpjId);
            document.getElementById('validasiLpjTitle').textContent = 'Dokumen: ' + (this.dataset.lpjNama || '');
            document.getElementById('validasiLpjStatus').value = this.dataset.status === 'Revisi' ? 'Revisi' : 'Disetujui';
            document.getElementById('validasiLpjCatatan').value = this.dataset.catatan || '';
            new bootstrap.Modal(valModalEl).show();
        });
    });
});
</script>
@endpush
