@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Kegiatan</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item active">Kegiatan</li>
        </ol>
    </nav>
</div><!-- End Page Title -->

<section class="section">
    @if(isset($pendingRequests) && $pendingRequests->isNotEmpty())
    <!-- Section: Permohonan Perpanjangan Waktu Masuk -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="p-2.5 p-sm-3 rounded-3 shadow-xs" style="background-color: #fffdf5; border: 1px solid #fde68a; border-left: 5px solid #f59e0b; width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden;">
                <!-- Header Banner -->
                <div class="d-flex align-items-center gap-2 flex-wrap mb-2 pb-2 border-bottom" style="border-color: #fef08a !important;">
                    <span class="badge bg-danger rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.78rem;">
                        <i class="bi bi-bell-fill me-1"></i> {{ $pendingRequests->count() }} Permohonan Masuk
                    </span>
                    <span class="text-dark small fw-semibold">Tugas di bawah ini telah melewati batas estimasi dan menunggu persetujuan batas waktu baru:</span>
                </div>

                <!-- List of Items -->
                <div class="d-flex flex-column gap-2">
                    @foreach($pendingRequests as $pr)
                    @php
                        $rReason = $pr->estimasi_unlock_reason;
                        $tujuanPimpinan = null;
                        if (preg_match('/^\[Tujuan:\s*([^\]]+)\]\s*(.*)$/s', $rReason, $mMatches)) {
                            $tujuanPimpinan = $mMatches[1];
                            $rReason = $mMatches[2];
                        }
                    @endphp
                    <div class="p-2.5 p-sm-3 bg-white rounded-2 border shadow-2xs" style="border-color: #fed7aa !important; width: 100%; max-width: 100%; box-sizing: border-box;">
                        <!-- 1. Header: Pegawai & Timestamp -->
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-1.5">
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <i class="bi bi-person-circle text-primary fs-6"></i>
                                <span class="fw-bold text-dark" style="font-size: 0.88rem;">{{ $pr->user->name ?? '-' }}</span>
                                @if(!empty($pr->user->jabatan))
                                    <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.7rem;">{{ $pr->user->jabatan }}</span>
                                @endif
                            </div>
                            <span class="text-muted small" style="font-size: 0.73rem;">
                                <i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($pr->estimasi_unlock_requested_at)->diffForHumans() }}
                            </span>
                        </div>

                        <!-- 2. Uraian Tugas -->
                        <div class="mb-2" style="word-break: break-word;">
                            <span class="badge bg-primary text-white me-1" style="font-size: 0.68rem; padding: 2px 6px;">Tugas</span>
                            <span class="fw-bold text-dark" style="font-size: 0.86rem;">{{ $pr->uraian_tugas }}</span>
                        </div>

                        <!-- 3. Tujuan & Kendala -->
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2.5" style="font-size: 0.75rem;">
                            @if($tujuanPimpinan)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    <i class="bi bi-person-badge me-1"></i>Tujuan: <strong>{{ $tujuanPimpinan }}</strong>
                                </span>
                            @endif
                            <div class="d-inline-flex align-items-start gap-1 p-1 px-2 rounded bg-danger-subtle text-danger border border-danger-subtle" style="word-break: break-word; max-width: 100%;">
                                <span class="fw-bold flex-shrink-0"><i class="bi bi-exclamation-circle-fill me-1"></i>Kendala:</span>
                                <span class="text-dark fw-medium">{{ strip_tags($rReason) }}</span>
                            </div>
                        </div>

                        <!-- 4. Tombol di Bawah -->
                        <div class="pt-2 border-top" style="border-color: #f1f5f9 !important;">
                            @if(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isPimpinanRektorat() || auth()->user()->isPimpinanUnit()))
                            <button type="button" 
                                    class="btn btn-warning btn-sm w-100 fw-bold d-flex align-items-center justify-content-center gap-1.5 text-dark" 
                                    style="background-color: #ffc107; border-color: #ffc107; padding: 7px 12px; font-size: 0.83rem; border-radius: 6px;"
                                    data-id="{{ $pr->id }}" 
                                    data-uraian="{{ e($pr->uraian_tugas) }}" 
                                    data-pegawai="{{ e($pr->user->name ?? '-') }}" 
                                    data-reason="{{ e($pr->estimasi_unlock_reason) }}" 
                                    data-tgl-selesai="{{ e($pr->estimasi_tanggal_selesai ?? date('Y-m-d')) }}" 
                                    data-jam-selesai="{{ e($pr->estimasi_jam_selesai ? substr($pr->estimasi_jam_selesai, 0, 5) : '23:59') }}" 
                                    data-route="{{ route('kegiatan.approve-extension', $pr->id) }}" 
                                    onclick="window.openApproveExtensionModal(this)">
                                <i class="bi bi-clock-history"></i>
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

    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title fw-bold">
                        {{ !empty($selectedParent) ? 'Form Tambah Detail / Sub-Kegiatan' : 'Form Input Kegiatan' }}
                    </h5>

                    @if(!empty($selectedParent))
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-3 rounded-3 border"
                             style="background-color: #f0fdf4; border-color: #bbf7d0 !important; border-left: 4px solid #046B26 !important;">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-diagram-3-fill mt-1" style="color: #046B26; font-size: 1.05rem;"></i>
                                <div>
                                    <div class="small fw-semibold" style="color: #046B26;">Menambahkan Sub-Kegiatan untuk:</div>
                                    <div class="fw-bold text-dark" style="font-size: 0.94rem;">{{ trim(strip_tags($selectedParent->uraian_tugas)) }}</div>
                                </div>
                            </div>
                            <a href="{{ route('kegiatan.create') }}" class="btn btn-sm btn-outline-secondary" style="font-size: 0.78rem;">
                                <i class="bi bi-x-lg me-1"></i>Batal (Buat Kegiatan Utama)
                            </a>
                        </div>
                    @endif

                    <form action="{{ route('kegiatan.store') }}" method="POST" enctype="multipart/form-data" class="row g-3">
                        @csrf
                        @if(!empty($selectedParent))
                            <input type="hidden" name="parent_id" value="{{ $selectedParent->id }}">
                        @endif

                        @if(auth()->check() && auth()->user()->isSystemAdmin())
                        <div class="col-md-12">
                            <label for="user_id" class="form-label fw-semibold">Jabatan - Nama Pegawai <span class="text-danger">*</span></label>
                            <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id">
                                <option value="" {{ old('user_id') ? '' : 'selected' }}>-- Pilih Jabatan - Nama Pegawai --</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ old('user_id') == $u->id ? 'selected' : '' }}>
                                        {{ $u->jabatan ?? '-' }} - {{ $u->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('user_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @else
                        <input type="hidden" name="user_id" value="{{ auth()->id() }}">
                        @endif

                        <div class="col-md-4 d-none">
                            <label class="form-label fw-semibold text-dark d-flex align-items-center justify-content-between">
                                <span>Periode Akademik <span class="text-danger">*</span></span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle py-0.5 px-2" style="font-size: 0.72rem;">
                                    <i class="bi bi-lock-fill me-1"></i>Otomatis Aktif
                                </span>
                            </label>
                            <input type="hidden" name="periode_akademik_id" value="{{ old('periode_akademik_id', $defaultPeriodeId ?? '') }}">
                            <select class="form-select bg-light text-dark fw-semibold" disabled tabindex="-1" style="cursor: not-allowed; background-color: #f8fafc !important;">
                                @foreach($periodeAkademiks as $pa)
                                    <option value="{{ $pa->id }}" {{ old('periode_akademik_id', $defaultPeriodeId ?? '') == $pa->id ? 'selected' : '' }}>
                                        {{ $pa->formatted_ta ?? $pa->nama_periode }} {{ $pa->is_active ? '★ (Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted small mt-1"><i class="bi bi-info-circle me-1"></i>Otomatis diset sesuai Periode Akademik yang sedang aktif.</div>
                        </div>

                        @php
                            $katOptions = (isset($kategoris) && $kategoris->count() > 0)
                                ? $kategoris->map(fn ($k) => [
                                    'value' => $k->nama_kategori,
                                    'label' => $k->nama_kategori === 'Rencana Kerja' ? 'Rutinitas' : $k->nama_kategori,
                                ])->all()
                                : [
                                    ['value' => 'Rencana Kerja', 'label' => 'Rutinitas'],
                                    ['value' => 'Kepanitiaan', 'label' => 'Kepanitiaan'],
                                    ['value' => 'Insidentil', 'label' => 'Insidentil'],
                                ];
                            $selectedKat = old('kategori', !empty($selectedParent) ? ($selectedParent->kategori ?: 'Rencana Kerja') : 'Rencana Kerja');
                            $oldHariRaw = old('hari', []);
                            $selectedDays = is_array($oldHariRaw)
                                ? $oldHariRaw
                                : array_values(array_filter(array_map('trim', explode(',', (string) $oldHariRaw))));
                        @endphp

                        <div class="col-12 col-lg-5">
                            <label class="form-label fw-semibold d-block">Kategori <span class="text-danger">*</span></label>
                            <div class="uis-choice-group uis-choice-kategori" role="radiogroup" aria-label="Kategori">
                                @foreach($katOptions as $opt)
                                    <label class="uis-choice-pill">
                                        <input type="radio" name="kategori" value="{{ $opt['value'] }}" {{ $selectedKat === $opt['value'] ? 'checked' : '' }} required>
                                        <span>{{ $opt['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('kategori')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-lg-7">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label fw-semibold mb-0">Hari Pelaksanaan <small class="text-muted fw-normal">(bisa pilih lebih dari 1)</small></label>
                            </div>
                            <div class="uis-choice-group" id="hariCheckboxGroup">
                                @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $h)
                                    <label class="uis-choice-pill">
                                        <input type="checkbox" name="hari[]" class="hari-checkbox-item" value="{{ $h }}" {{ in_array($h, $selectedDays, true) ? 'checked' : '' }}>
                                        <span>{{ $h }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('hari')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Input Dinamis: Sesi Presensi Kepanitiaan (Tampil jika Kategori = Kepanitiaan) -->
                        <div class="col-md-12" id="wrapper_jenis_absensi" style="display: none;">
                            <div class="p-3 bg-light rounded-3 border border-primary-subtle shadow-2xs">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                    <div>
                                        <label class="form-label fw-bold text-primary d-flex align-items-center gap-2 mb-0">
                                            <i class="bi bi-qr-code-scan text-primary fs-5"></i> Sesi Presensi Kepanitiaan (Opsional)
                                        </label>
                                        <div class="text-muted small">Tentukan satu jenis absen untuk setiap sesi. Sesi rapat hanya mencatat satu kali kehadiran, bukan datang dan pulang.</div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="btnTambahBarisSesi">
                                        <i class="bi bi-plus-circle me-1"></i> Tambah Sesi
                                    </button>
                                </div>

                                <div id="sesiPresensiContainer" class="d-flex flex-column gap-2 mt-2">
                                    <!-- Baris sesi ditambahkan dinamis -->
                                </div>
                            </div>
                        </div>



                        <div class="col-md-12">
                            <label for="uraian_tugas" class="form-label fw-semibold">Uraian Kegiatan <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('uraian_tugas') is-invalid @enderror" id="uraian_tugas" name="uraian_tugas" rows="4" placeholder="Tuliskan detail rencana kegiatan yang akan dikerjakan" required>{{ old('uraian_tugas') }}</textarea>
                            @error('uraian_tugas')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if(empty($selectedParent))
                        <!-- Inline Sub-Kegiatan Builder (Opsional — Progressive Disclosure) -->
                        <div class="col-12">
                            <div class="p-3 rounded-3 border" style="background-color: #f8fbf9; border-color: #d1e7dd !important;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                        <input class="form-check-input mt-0" type="checkbox" role="switch" id="toggleHasSubKegiatans" name="has_sub_kegiatans" value="1"
                                               style="cursor: pointer; width: 2.35rem; height: 1.2rem;"
                                               {{ old('has_sub_kegiatans') ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold text-dark" for="toggleHasSubKegiatans" style="cursor: pointer;">
                                            Tambahkan Sub-Kegiatan / Rincian Harian
                                            <span class="text-muted fw-normal small d-block d-sm-inline ms-sm-1">(opsional — aktifkan jika kegiatan ini memiliki tahapan harian)</span>
                                        </label>
                                    </div>
                                    <button type="button" class="btn btn-sm fw-semibold d-none" id="btnTambahBarisSub"
                                            style="background-color: #046B26; border-color: #046B26; color: #ffffff; border-radius: 6px; font-size: 0.78rem;">
                                        <i class="bi bi-plus-lg me-1"></i> Tambah Sub-Kegiatan
                                    </button>
                                </div>

                                <div id="subKegiatansPanel" class="mt-3 pt-3 border-top d-none" style="border-color: #d1e7dd !important;">
                                    <div id="subKegiatansContainer" class="d-flex flex-column gap-2">
                                        <!-- Baris sub-kegiatan ditambahkan secara dinamis -->
                                    </div>
                                    <div class="form-text text-muted small mt-2 mb-0">
                                        <i class="bi bi-info-circle me-1" style="color: #046B26;"></i>
                                        Kegiatan di atas otomatis tersimpan sebagai <strong>Induk</strong>, dan seluruh baris di sini tersimpan rapi di dalam dropdown induknya.
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div class="col-md-12">
                            <label for="tagged_users" class="form-label fw-semibold">Tag Rekan Kerja</label>
                            <select class="form-select @error('tagged_users') is-invalid @enderror" id="tagged_users" name="tagged_users[]" multiple="multiple">
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ (is_array(old('tagged_users')) && in_array($u->id, old('tagged_users'))) ? 'selected' : '' }}>
                                        {{ $u->jabatan ?? '-' }} - {{ $u->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted small">Pilih satu atau beberapa rekan kerja yang terlibat dalam kegiatan ini.</div>
                            @error('tagged_users')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="estimasi_tanggal_mulai" class="form-label fw-semibold text-secondary">Estimasi Tgl Mulai</label>
                            <input type="date" class="form-control @error('estimasi_tanggal_mulai') is-invalid @enderror" id="estimasi_tanggal_mulai" name="estimasi_tanggal_mulai" value="{{ old('estimasi_tanggal_mulai') }}">
                            @error('estimasi_tanggal_mulai')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="estimasi_tanggal_selesai" class="form-label fw-semibold text-secondary">Estimasi Tgl Selesai</label>
                            <input type="date" class="form-control @error('estimasi_tanggal_selesai') is-invalid @enderror" id="estimasi_tanggal_selesai" name="estimasi_tanggal_selesai" value="{{ old('estimasi_tanggal_selesai') }}">
                            @error('estimasi_tanggal_selesai')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="estimasi_jam_mulai" class="form-label fw-semibold text-secondary">Estimasi Jam Mulai</label>
                            <input type="time" class="form-control @error('estimasi_jam_mulai') is-invalid @enderror" id="estimasi_jam_mulai" name="estimasi_jam_mulai" value="{{ old('estimasi_jam_mulai') }}">
                            @error('estimasi_jam_mulai')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="estimasi_jam_selesai" class="form-label fw-semibold text-secondary">Estimasi Jam Selesai</label>
                            <input type="time" class="form-control @error('estimasi_jam_selesai') is-invalid @enderror" id="estimasi_jam_selesai" name="estimasi_jam_selesai" value="{{ old('estimasi_jam_selesai') }}">
                            @error('estimasi_jam_selesai')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Durasi Pengerjaan (Hari / Jam - Opsional) --}}
                        <div class="col-12">
                            <div class="card border border-success-subtle bg-light-subtle rounded-3 p-3 shadow-2xs">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <label class="form-label fw-semibold text-dark mb-0 d-inline-flex align-items-center gap-1.5">
                                        <i class="bi bi-stopwatch text-success fs-5"></i>
                                        <span>Estimasi Durasi Pengerjaan</span>
                                        <span class="badge bg-secondary-subtle text-secondary border fw-normal" style="font-size: 0.72rem;">Opsional</span>
                                    </label>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-success border-dashed py-0 px-2 rounded-pill shadow-none" id="btnHitungOtomatisDurasi" style="font-size: 0.75rem;" title="Hitung ulang otomatis berdasarkan rentang tanggal & jam di atas">
                                            <i class="bi bi-calculator me-1"></i>Hitung Otomatis
                                        </button>
                                        <small class="text-muted fst-italic">Jika dikosongkan/0, akan terhitung otomatis dari tanggal & jam.</small>
                                    </div>
                                </div>
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-6 col-12">
                                        <label for="estimasi_durasi_hari" class="form-label small text-secondary mb-1">Durasi (Hari)</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white text-secondary"><i class="bi bi-calendar-event"></i></span>
                                            <input type="number" min="0" step="1" class="form-control @error('estimasi_durasi_hari') is-invalid @enderror" id="estimasi_durasi_hari" name="estimasi_durasi_hari" placeholder="0" value="{{ old('estimasi_durasi_hari') }}">
                                            <span class="input-group-text bg-light text-dark fw-semibold">Hari</span>
                                        </div>
                                        @error('estimasi_durasi_hari')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label for="estimasi_durasi_jam" class="form-label small text-secondary mb-1">Durasi (Jam)</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white text-secondary"><i class="bi bi-clock"></i></span>
                                            <input type="number" min="0" step="1" class="form-control @error('estimasi_durasi_jam') is-invalid @enderror" id="estimasi_durasi_jam" name="estimasi_durasi_jam" placeholder="0" value="{{ old('estimasi_durasi_jam') }}">
                                            <span class="input-group-text bg-light text-dark fw-semibold">Jam</span>
                                        </div>
                                        @error('estimasi_durasi_jam')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-12 pt-1 d-none" id="preview-durasi-wrapper">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="small text-muted">Total target waktu:</span>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1" id="preview-durasi-badge" style="font-size: 0.8rem;"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 d-none">
                            <label for="file" class="form-label fw-semibold text-secondary">Berkas / Lampiran (Opsional)</label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file">
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 d-none">
                            <label for="url_external" class="form-label fw-semibold text-secondary">Tautan Eksternal / Link Luar</label>
                            <input type="text" class="form-control @error('url_external') is-invalid @enderror" id="url_external" name="url_external" placeholder="https://drive.google.com/..." value="{{ old('url_external') }}">
                            @error('url_external')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 mt-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="start_now" name="start_now" value="1" {{ old('start_now') ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="start_now">Mulai Kegiatan Sekarang (Otomatis Catat Waktu Mulai)</label>
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                            {{-- <a href="{{ route('kegiatan.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a> --}}
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        if ($('#user_id').length) {
            $('#user_id').select2({
                theme: 'bootstrap-5',
                placeholder: "-- Pilih Jabatan - Nama --",
                allowClear: true,
                width: '100%'
            });
        }
        if ($('#tagged_users').length) {
            $('#tagged_users').select2({
                theme: 'bootstrap-5',
                placeholder: "-- Pilih Rekan Kerja --",
                allowClear: true,
                width: '100%'
            });
        }



        function toggleJenisAbsensi() {
            var selectedKategori = $('input[name="kategori"]:checked').val();
            if (selectedKategori && selectedKategori.trim().toLowerCase() === 'kepanitiaan') {
                $('#wrapper_jenis_absensi').slideDown(250);
            } else {
                $('#wrapper_jenis_absensi').slideUp(200);
            }
        }

        $('input[name="kategori"]').on('change', toggleJenisAbsensi);
        toggleJenisAbsensi();

        // Tombol Pilih Semua / Batal Semua Hari Pelaksanaan
        function syncAllHariBtn() {
            var total = $('.hari-checkbox-item').length;
            var checked = $('.hari-checkbox-item:checked').length;
            var isAll = total > 0 && checked === total;
            $('#btnToggleAllHari').toggleClass('is-all-selected', isAll).text(isAll ? 'Batal Semua' : 'Semua');
        }
        $('#btnToggleAllHari').on('click', function () {
            var total = $('.hari-checkbox-item').length;
            var checked = $('.hari-checkbox-item:checked').length;
            $('.hari-checkbox-item').prop('checked', checked !== total);
            syncAllHariBtn();
        });
        $('.hari-checkbox-item').on('change', syncAllHariBtn);
        syncAllHariBtn();

        // Inline Sub-Kegiatan Builder (Progressive Disclosure)
        let subRowIdx = 0;
        function renderSubKegiatanRow(prefill = {}) {
            const idx = subRowIdx++;
            const defaultTgl = prefill.tgl_mulai || $('#estimasi_tanggal_mulai').val() || new Date().toISOString().split('T')[0];
            const defaultTglEnd = prefill.tgl_selesai || defaultTgl;
            const defaultJamMulai = prefill.jam_mulai || $('#estimasi_jam_mulai').val() || '08:00';
            const defaultJamSelesai = prefill.jam_selesai || $('#estimasi_jam_selesai').val() || '16:00';
            const hariVal = prefill.hari || '';
            const uraianVal = (prefill.uraian || '').replace(/"/g, '&quot;');

            const hariOptions = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'].map(function(h) {
                const label = h === '' ? '-- Hari --' : h;
                const sel = hariVal === h ? 'selected' : '';
                return '<option value="' + h + '" ' + sel + '>' + label + '</option>';
            }).join('');

            const html = `
                <div class="p-2.5 bg-white rounded-3 border sub-kegiatan-row" style="border-color: #cbd5e1 !important; border-left: 3px solid #046B26 !important;">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-xl-4">
                            <label class="form-label small fw-semibold text-secondary mb-1">Uraian Sub-Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" name="sub_kegiatans[${idx}][uraian_tugas]" class="form-control form-control-sm sub-uraian-input" value="${uraianVal}" placeholder="Contoh: Membuat ERD Database">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold text-secondary mb-1">Hari</label>
                            <select name="sub_kegiatans[${idx}][hari]" class="form-select form-select-sm">${hariOptions}</select>
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold text-secondary mb-1">Tgl Mulai</label>
                            <input type="date" name="sub_kegiatans[${idx}][estimasi_tanggal_mulai]" class="form-control form-control-sm" value="${defaultTgl}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold text-secondary mb-1">Tgl Selesai</label>
                            <input type="date" name="sub_kegiatans[${idx}][estimasi_tanggal_selesai]" class="form-control form-control-sm" value="${defaultTglEnd}">
                        </div>
                        <div class="col-6 col-md-3 col-xl-2">
                            <label class="form-label small fw-semibold text-secondary mb-1">Jam (24j)</label>
                            <div class="d-flex align-items-center gap-1">
                                <input type="time" name="sub_kegiatans[${idx}][estimasi_jam_mulai]" class="form-control form-control-sm px-1" value="${defaultJamMulai}" title="Jam Mulai">
                                <input type="time" name="sub_kegiatans[${idx}][estimasi_jam_selesai]" class="form-control form-control-sm px-1" value="${defaultJamSelesai}" title="Jam Selesai">
                                <button type="button" class="btn btn-sm btn-outline-danger px-2 btn-remove-sub-row flex-shrink-0" title="Hapus baris sub-kegiatan">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            $('#subKegiatansContainer').append(html);
            syncSubRequiredState();
        }

        function syncSubRequiredState() {
            const isOn = $('#toggleHasSubKegiatans').is(':checked');
            $('#subKegiatansContainer .sub-uraian-input').prop('required', isOn);
        }

        function syncSubPanelVisibility() {
            const isOn = $('#toggleHasSubKegiatans').is(':checked');
            $('#subKegiatansPanel').toggleClass('d-none', !isOn);
            $('#btnTambahBarisSub').toggleClass('d-none', !isOn);
            if (isOn && $('#subKegiatansContainer .sub-kegiatan-row').length === 0) {
                renderSubKegiatanRow();
            }
            syncSubRequiredState();
        }

        $('#toggleHasSubKegiatans').on('change', syncSubPanelVisibility);
        $('#btnTambahBarisSub').on('click', function() {
            renderSubKegiatanRow();
        });
        $(document).on('click', '.btn-remove-sub-row', function() {
            $(this).closest('.sub-kegiatan-row').remove();
            if ($('#subKegiatansContainer .sub-kegiatan-row').length === 0 && $('#toggleHasSubKegiatans').is(':checked')) {
                $('#toggleHasSubKegiatans').prop('checked', false);
                syncSubPanelVisibility();
            }
        });
        syncSubPanelVisibility();

        // Dynamic Sesi Presensi Repeater
        let sesiCount = 0;
        function tambahBarisSesi(nama = '', tgl = '', jenisAbsen = 'datang') {
            sesiCount++;
            const tglVal = tgl || ($('#tanggal_mulai').val() || new Date().toISOString().split('T')[0]);
            const html = `
            <div class="row g-2 align-items-center bg-white p-2 rounded border shadow-2xs baris-sesi-item" id="baris-sesi-${sesiCount}">
                <div class="col-12 col-md-7">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-tag-fill"></i></span>
                        <input type="text" name="nama_sesi_presensi[${sesiCount - 1}]" class="form-control" placeholder="Nama Sesi Presensi (misal: Absensi Hari Ke-${sesiCount})" value="${nama}" required>
                    </div>
                </div>
                <div class="col-9 col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" name="tanggal_sesi_presensi[${sesiCount - 1}]" class="form-control" value="${tglVal}">
                    </div>
                </div>
                <div class="col-3 col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="$('#baris-sesi-${sesiCount}').remove()" title="Hapus Baris Sesi">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <div class="col-12">
                    <div class="d-flex flex-wrap align-items-center gap-3 small">
                        <span class="fw-semibold text-secondary">Jenis absen:</span>
                        <label class="form-check form-check-inline mb-0"><input class="form-check-input" type="radio" name="jenis_absen_presensi[${sesiCount - 1}]" value="datang" ${jenisAbsen === 'datang' ? 'checked' : ''}> Datang</label>
                        <label class="form-check form-check-inline mb-0"><input class="form-check-input" type="radio" name="jenis_absen_presensi[${sesiCount - 1}]" value="pulang" ${jenisAbsen === 'pulang' ? 'checked' : ''}> Pulang</label>
                        <label class="form-check form-check-inline mb-0"><input class="form-check-input" type="radio" name="jenis_absen_presensi[${sesiCount - 1}]" value="rapat" ${jenisAbsen === 'rapat' ? 'checked' : ''}> Rapat (1 kali absen)</label>
                    </div>
                </div>
            </div>`;
            $('#sesiPresensiContainer').append(html);
        }

        $('#btnTambahBarisSesi').on('click', function() {
            tambahBarisSesi();
        });

        let manualDurasiTouched = false;

        $('#estimasi_durasi_hari, #estimasi_durasi_jam').on('input', function() {
            manualDurasiTouched = true;
        });

        function autoCalculateDurasi(force = false) {
            let tglMulai = $('#estimasi_tanggal_mulai').val();
            let tglSelesai = $('#estimasi_tanggal_selesai').val();
            let jamMulai = $('#estimasi_jam_mulai').val();
            let jamSelesai = $('#estimasi_jam_selesai').val();

            if (!tglMulai || !tglSelesai) return;

            let curHari = $('#estimasi_durasi_hari').val();
            let curJam = $('#estimasi_durasi_jam').val();
            let isDurasiEmpty = (!curHari || parseInt(curHari) === 0) && (!curJam || parseInt(curJam) === 0);

            // Jika durasi sudah diisi manual oleh user dan tidak kosong, jangan timpa kecuali force
            if (!force && manualDurasiTouched && !isDurasiEmpty) {
                return;
            }

            let hari = 0;
            let jam = 0;

            if (!jamMulai && !jamSelesai) {
                let d1 = new Date(tglMulai + 'T00:00:00');
                let d2 = new Date(tglSelesai + 'T00:00:00');
                let diffMs = d2.getTime() - d1.getTime();
                if (diffMs < 0) return;
                let diffDays = Math.round(diffMs / (1000 * 60 * 60 * 24));
                hari = (diffDays === 0) ? 1 : diffDays;
                jam = 0;
            } else {
                let jM = jamMulai || '08:00';
                let jS = jamSelesai || jM;
                let d1 = new Date(tglMulai + 'T' + jM);
                let d2 = new Date(tglSelesai + 'T' + jS);
                let diffMs = d2.getTime() - d1.getTime();
                if (diffMs < 0) return;

                let totalMinutes = Math.round(diffMs / 60000);
                hari = Math.floor(totalMinutes / 1440);
                jam = Math.round((totalMinutes % 1440) / 60);
                if (jam >= 24) {
                    hari += 1;
                    jam = 0;
                }
            }

            $('#estimasi_durasi_hari').val(hari);
            $('#estimasi_durasi_jam').val(jam);
            manualDurasiTouched = false;
            updateDurasiPreview();
        }

        $('#estimasi_tanggal_mulai, #estimasi_jam_mulai, #estimasi_tanggal_selesai, #estimasi_jam_selesai').on('change input', function() {
            autoCalculateDurasi();
        });

        $('#btnHitungOtomatisDurasi').on('click', function(e) {
            e.preventDefault();
            autoCalculateDurasi(true);
        });

        // Jika user mengisi durasi secara manual namun tanggal selesai belum diisi
        $('#estimasi_durasi_hari, #estimasi_durasi_jam').on('change', function() {
            let tglMulai = $('#estimasi_tanggal_mulai').val();
            let tglSelesai = $('#estimasi_tanggal_selesai').val();
            let h = parseInt($('#estimasi_durasi_hari').val()) || 0;
            let j = parseInt($('#estimasi_durasi_jam').val()) || 0;

            if (tglMulai && !tglSelesai && (h > 0 || j > 0)) {
                let jamMulai = $('#estimasi_jam_mulai').val() || '08:00';
                let d = new Date(tglMulai + 'T' + jamMulai);
                d.setDate(d.getDate() + h);
                d.setHours(d.getHours() + j);
                let yyyy = d.getFullYear();
                let mm = String(d.getMonth() + 1).padStart(2, '0');
                let dd = String(d.getDate()).padStart(2, '0');
                let hh = String(d.getHours()).padStart(2, '0');
                let min = String(d.getMinutes()).padStart(2, '0');
                $('#estimasi_tanggal_selesai').val(`${yyyy}-${mm}-${dd}`);
                if (!$('#estimasi_jam_selesai').val()) {
                    $('#estimasi_jam_selesai').val(`${hh}:${min}`);
                }
            }
        });

        function updateDurasiPreview() {
            let h = parseInt($('#estimasi_durasi_hari').val()) || 0;
            let j = parseInt($('#estimasi_durasi_jam').val()) || 0;
            let parts = [];
            if (h > 0) parts.push(h + ' hari');
            if (j > 0) parts.push(j + ' jam');

            let $badge = $('#preview-durasi-badge');
            let $wrap = $('#preview-durasi-wrapper');
            if (parts.length > 0) {
                $badge.html('<i class="bi bi-check2-circle me-1"></i>Target Durasi: ' + parts.join(' '));
                if ($wrap.length) $wrap.removeClass('d-none');
                $badge.removeClass('d-none');
            } else {
                if ($wrap.length) $wrap.addClass('d-none');
                $badge.addClass('d-none');
            }
        }

        $('#estimasi_durasi_hari, #estimasi_durasi_jam').on('input change', updateDurasiPreview);
        
        // Cek kalkulasi otomatis saat inisialisasi awal (jika tanggal terisi tapi durasi kosong/0)
        autoCalculateDurasi();
        updateDurasiPreview();
    });
</script>
@endpush
