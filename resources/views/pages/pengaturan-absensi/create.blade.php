@extends('layouts.dashboard.template')

@section('content')
<section class="section">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="card border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
                <div class="card-header text-white px-4 py-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #046B26 0%, #15432D 100%);">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-qr-code-scan fs-5"></i>
                        <h5 class="mb-0 fw-bold text-white fs-6">Form Buat Sesi Absensi Custom (Scan Barcode)</h5>
                    </div>
                    <a href="{{ route('pengaturan-absensi.index') }}" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i>Daftar Sesi
                    </a>
                </div>

                <div class="card-body p-4">
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                            <ul class="mb-0 ps-3 small">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form action="{{ route('pengaturan-absensi.store') }}" method="POST" class="row g-3">
                        @csrf

                        <div class="col-12">
                            <label for="kepanitiaan_id" class="form-label fw-bold text-dark small mb-1">
                                Pilih Kegiatan Kepanitiaan <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex align-items-stretch gap-2">
                                <select name="kepanitiaan_id" id="kepanitiaan_id" class="form-select @error('kepanitiaan_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Kegiatan Kepanitiaan --</option>
                                    @foreach($allKepanitiaans as $kp)
                                        <option value="{{ $kp->id }}" {{ old('kepanitiaan_id') == $kp->id ? 'selected' : '' }}>
                                            {{ $kp->uraian_tugas }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" id="btnQuickAddKepanitiaan" class="btn btn-outline-success fw-semibold text-nowrap px-3 d-inline-flex align-items-center gap-1" title="Tambah pilihan kegiatan kepanitiaan baru secara manual">
                                    <i class="bi bi-plus-circle"></i>
                                    <span>Tambah</span>
                                </button>
                                <button type="button" id="btnQuickDeleteKepanitiaan" class="btn btn-outline-danger fw-semibold text-nowrap px-3 d-inline-flex align-items-center gap-1" title="Hapus pilihan kegiatan kepanitiaan yang sedang dipilih" disabled>
                                    <i class="bi bi-trash"></i>
                                    <span>Hapus</span>
                                </button>
                            </div>
                            <div class="form-text text-muted small mt-1 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span>Jika kegiatan kepanitiaan belum ada di daftar, klik <strong>+ Tambah</strong> untuk menambahkan manual, atau pilih item lalu klik <strong>Hapus</strong> untuk menghapusnya.</span>
                                <a href="{{ route('master-kegiatan-kepanitiaan.index') }}" class="text-success fw-semibold text-decoration-none">
                                    <i class="bi bi-gear me-1"></i>Kelola di Pengaturan Sistem &rarr;
                                </a>
                            </div>
                            @error('kepanitiaan_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-7">
                            <label for="nama_sesi" class="form-label fw-bold text-dark small mb-1">
                                Nama Sesi Absensi (Custom) <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="nama_sesi" id="nama_sesi" class="form-control @error('nama_sesi') is-invalid @enderror"
                                   value="{{ old('nama_sesi') }}" placeholder="Contoh: Gladi Bersih Hari 1 / Pelaksanaan Wisuda" required>
                            @error('nama_sesi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label for="tanggal" class="form-label fw-bold text-dark small mb-1">
                                Tanggal Pelaksanaan <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="tanggal" id="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                                   value="{{ old('tanggal', date('Y-m-d')) }}" required>
                            @error('tanggal')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="jenis_absen" class="form-label fw-bold text-dark small mb-1">
                                Mode Scan Barcode <span class="text-danger">*</span>
                            </label>
                            <select name="jenis_absen" id="jenis_absen" class="form-select @error('jenis_absen') is-invalid @enderror" required>
                                <option value="datang_pulang" {{ old('jenis_absen', 'datang_pulang') === 'datang_pulang' ? 'selected' : '' }}>
                                    2 Kali Scan (Datang &amp; Pulang)
                                </option>
                                <option value="rapat" {{ old('jenis_absen') === 'rapat' ? 'selected' : '' }}>
                                    1 Kali Scan (Sekali Absen)
                                </option>
                            </select>
                        </div>

                        <!-- Periode Otomatis (Opsional: Tahun Akademik Gasal/Genap atau Tahun Biasa) -->
                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-light-subtle">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <label class="form-label fw-bold text-dark small mb-0 d-inline-flex align-items-center gap-1.5">
                                        <i class="bi bi-calendar-range text-success"></i>
                                        <span>Periode Kegiatan</span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.7rem;">Otomatis &bull; Opsional</span>
                                    </label>
                                    <small class="text-muted" style="font-size: 0.74rem;">
                                        Default otomatis mengikuti <strong>{{ $activePeriode ? ($activePeriode->formatted_ta ?? $activePeriode->nama_periode) : ('Tahun ' . date('Y')) }}</strong>
                                    </small>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-5">
                                        <select name="tipe_periode" id="tipe_periode" class="form-select form-select-sm">
                                            <option value="otomatis" {{ old('tipe_periode', 'otomatis') === 'otomatis' ? 'selected' : '' }}>Otomatis (Ikut T.A. Aktif)</option>
                                            <option value="akademik" {{ old('tipe_periode') === 'akademik' ? 'selected' : '' }}>Pilih Tahun Akademik (Gasal / Genap)</option>
                                            <option value="kalender" {{ old('tipe_periode') === 'kalender' ? 'selected' : '' }}>Tahun Biasa (Kalender)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-7 d-none" id="wrap_periode_akademik">
                                        <select name="periode_akademik_id" id="periode_akademik_id" class="form-select form-select-sm">
                                            @foreach(($periodeAkademiks ?? collect()) as $pa)
                                                <option value="{{ $pa->id }}" {{ old('periode_akademik_id', $activePeriode?->id) == $pa->id ? 'selected' : '' }}>
                                                    {{ $pa->formatted_ta ?? $pa->nama_periode }} {{ $pa->is_active ? '★ (Aktif)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-7 d-none" id="wrap_tahun_kalender">
                                        <select name="tahun_kalender" id="tahun_kalender" class="form-select form-select-sm">
                                            @for($y = now()->year - 1; $y <= now()->year + 3; $y++)
                                                <option value="{{ $y }}" {{ old('tahun_kalender', date('Y')) == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Rentang Jam Datang -->
                        <div class="col-md-6" id="create_wrapper_jam_datang">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="fw-bold text-success small mb-2 d-flex align-items-center gap-1.5">
                                    <i class="bi bi-box-arrow-in-right"></i>
                                    <span id="create_label_datang">Rentang Jam Datang (Format 24 Jam)</span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="waktu_mulai_datang" class="form-label small text-muted mb-1">Mulai Dibuka</label>
                                        <input type="time" name="waktu_mulai_datang" id="waktu_mulai_datang" class="form-control form-control-sm" value="{{ old('waktu_mulai_datang', '07:00') }}">
                                    </div>
                                    <div class="col-6">
                                        <label for="waktu_selesai_datang" class="form-label small text-muted mb-1">Batas Selesai</label>
                                        <input type="time" name="waktu_selesai_datang" id="waktu_selesai_datang" class="form-control form-control-sm" value="{{ old('waktu_selesai_datang', '09:00') }}">
                                    </div>
                                </div>
                                <div class="form-text mt-2" style="font-size: 0.75rem;">
                                    Scan melewati batas selesai otomatis dicatat dengan keterangan terlambat.
                                </div>
                            </div>
                        </div>

                        <!-- Rentang Jam Pulang -->
                        <div class="col-md-6" id="create_wrapper_jam_pulang">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="fw-bold text-primary small mb-2 d-flex align-items-center gap-1.5">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Rentang Jam Pulang (Format 24 Jam)</span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="waktu_mulai_pulang" class="form-label small text-muted mb-1">Mulai Dibuka</label>
                                        <input type="time" name="waktu_mulai_pulang" id="waktu_mulai_pulang" class="form-control form-control-sm" value="{{ old('waktu_mulai_pulang', '15:00') }}">
                                    </div>
                                    <div class="col-6">
                                        <label for="waktu_selesai_pulang" class="form-label small text-muted mb-1">Batas Selesai</label>
                                        <input type="time" name="waktu_selesai_pulang" id="waktu_selesai_pulang" class="form-control form-control-sm" value="{{ old('waktu_selesai_pulang', '17:00') }}">
                                    </div>
                                </div>
                                <div class="form-text mt-2" style="font-size: 0.75rem;">
                                    Scan ke-2 pada QR yang sama saat jam pulang otomatis tercatat Hadir Pulang.
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold small text-dark" for="is_active">
                                    Aktifkan Sesi Sekarang (Tampil di Sidebar &amp; Siap Scan Barcode)
                                </label>
                            </div>
                        </div>

                        <div class="col-12 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <a href="{{ route('pengaturan-absensi.index') }}" class="btn btn-outline-secondary px-3 fw-semibold">
                                <i class="bi bi-x-circle me-1"></i>Batal
                            </a>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm" style="background-color: #046B26; border-color: #046B26;">
                                    <i class="bi bi-save me-1"></i>Simpan Sesi Absensi
                                </button>
                                <button type="submit" name="open_qr_after" value="1" class="btn btn-dark px-4 fw-bold shadow-sm">
                                    <i class="bi bi-qr-code me-1 text-warning"></i>Simpan &amp; Tampilkan Layar QR
                                </button>
                            </div>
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
document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('jenis_absen');
    const wrapDatang = document.getElementById('create_wrapper_jam_datang');
    const wrapPulang = document.getElementById('create_wrapper_jam_pulang');
    const labelDatang = document.getElementById('create_label_datang');

    function syncTimeMode() {
        const mode = modeSelect.value;
        if (mode === 'datang_pulang') {
            wrapDatang.classList.remove('d-none', 'col-md-12');
            wrapDatang.classList.add('col-md-6');
            wrapPulang.classList.remove('d-none', 'col-md-12');
            wrapPulang.classList.add('col-md-6');
            labelDatang.textContent = 'Rentang Jam Datang (Format 24 Jam)';
        } else if (mode === 'pulang') {
            wrapDatang.classList.add('d-none');
            wrapPulang.classList.remove('d-none', 'col-md-6');
            wrapPulang.classList.add('col-md-12');
        } else {
            wrapDatang.classList.remove('d-none', 'col-md-6');
            wrapDatang.classList.add('col-md-12');
            wrapPulang.classList.add('d-none');
            labelDatang.textContent = mode === 'rapat' ? 'Rentang Jam Rapat (Format 24 Jam)' : 'Rentang Jam Datang (Format 24 Jam)';
        }
    }

    modeSelect.addEventListener('change', syncTimeMode);
    syncTimeMode();

    // Toggle opsi Periode Otomatis / Tahun Akademik / Tahun Biasa
    const tipePeriodeEl = document.getElementById('tipe_periode');
    const wrapAkademik = document.getElementById('wrap_periode_akademik');
    const wrapKalender = document.getElementById('wrap_tahun_kalender');
    function syncPeriodeUI() {
        const val = tipePeriodeEl.value;
        wrapAkademik.classList.toggle('d-none', val !== 'akademik');
        wrapKalender.classList.toggle('d-none', val !== 'kalender');
    }
    tipePeriodeEl.addEventListener('change', syncPeriodeUI);
    syncPeriodeUI();

    // Tambah & Hapus Manual Pilihan Kegiatan Kepanitiaan
    const kepSelect = document.getElementById('kepanitiaan_id');
    const btnAddKep = document.getElementById('btnQuickAddKepanitiaan');
    const btnDelKep = document.getElementById('btnQuickDeleteKepanitiaan');

    function syncDeleteButtonState() {
        btnDelKep.disabled = !kepSelect.value;
    }
    kepSelect.addEventListener('change', syncDeleteButtonState);
    syncDeleteButtonState();

    btnAddKep.addEventListener('click', function () {
        Swal.fire({
            title: 'Tambah Kegiatan Kepanitiaan',
            input: 'text',
            inputLabel: 'Nama Kegiatan Kepanitiaan Baru',
            inputPlaceholder: 'Contoh: PANITIA WISUDA KE-16 UNIVERSITAS IBNU SINA',
            inputValidator: (value) => {
                if (!value || value.trim().length < 3) {
                    return 'Nama kegiatan kepanitiaan minimal 3 karakter.';
                }
            },
            showCancelButton: true,
            confirmButtonColor: '#046B26',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Simpan & Pilih',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('{{ route("pengaturan-absensi.kepanitiaan.store") }}', {
                    _token: '{{ csrf_token() }}',
                    uraian_tugas: result.value.trim()
                }).done(function (res) {
                    if (res.success && res.data) {
                        const opt = new Option(res.data.uraian_tugas, res.data.id, true, true);
                        kepSelect.insertBefore(opt, kepSelect.options[1] || null);
                        kepSelect.value = String(res.data.id);
                        syncDeleteButtonState();
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: res.message,
                            showConfirmButton: false,
                            timer: 2500
                        });
                    }
                }).fail(function (xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menambahkan',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan saat menambahkan kepanitiaan.'
                    });
                });
            }
        });
    });

    btnDelKep.addEventListener('click', function () {
        const selectedId = kepSelect.value;
        if (!selectedId) return;
        const selectedText = kepSelect.options[kepSelect.selectedIndex]?.text || '';

        Swal.fire({
            title: 'Hapus Kegiatan Kepanitiaan?',
            html: 'Anda yakin ingin menghapus <strong>' + $('<div>').text(selectedText).html() + '</strong> dari daftar pilihan?<br><small class="text-danger">Seluruh sesi presensi di bawah kepanitiaan ini juga akan ikut terhapus.</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ url("pengaturan-absensi/kepanitiaan") }}/' + selectedId,
                    type: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' }
                }).done(function (res) {
                    const optToRemove = kepSelect.querySelector('option[value="' + selectedId + '"]');
                    if (optToRemove) optToRemove.remove();
                    kepSelect.value = '';
                    syncDeleteButtonState();
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message || 'Berhasil dihapus.',
                        showConfirmButton: false,
                        timer: 2500
                    });
                }).fail(function (xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menghapus',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan saat menghapus kepanitiaan.'
                    });
                });
            }
        });
    });
});
</script>
@endpush
