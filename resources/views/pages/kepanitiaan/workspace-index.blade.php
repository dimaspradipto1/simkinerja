@extends('layouts.dashboard.template')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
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

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                    <h5 class="card-title m-0 fw-bold text-dark fs-6">
                        <i class="bi bi-folder2-open me-2 text-primary"></i>{{ $isAdmin ? 'Daftar Kepanitiaan Universitas' : 'Kepanitiaan Saya' }}
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        @if($isAdmin)
                            <a href="{{ route('kepanitiaan.master-jenis.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 fw-semibold">
                                <i class="bi bi-list-ul"></i> 14 Master Jenis
                            </a>
                            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBuatKepanitiaan">
                                <i class="bi bi-plus-circle"></i> Buat Kepanitiaan Baru
                            </button>
                        @endif
                    </div>
                </div>

                <div class="card-body mt-2">
                    <div class="table-responsive">
                        <table id="workspaceKepanitiaanTable" class="table table-striped table-bordered align-middle" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Kepanitiaan</th>
                                    <th>Periode</th>
                                    <th>Peran Anda di SK</th>
                                    <th class="text-center">Progress (SK / Sesi / LPJ)</th>
                                    <th class="text-center">Tahap</th>
                                    <th class="text-center" style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kepanitiaans as $idx => $kp)
                                    @php
                                        $myPos = $kp->getUserSkPosition($user) ?: ($isAdmin ? 'Administrator' : 'Peserta');
                                        $hasSk = (bool) $kp->skKepanitiaan;
                                        $sesiCount = $kp->sesiAbsensis->count();
                                        $activeSesiCount = $kp->sesiAbsensis->where('is_active', true)->count();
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
                                            <small class="text-muted">
                                                {{ optional($kp->jenisKepanitiaan)->nama ?? 'Kepanitiaan' }}
                                                @if($kp->tingkat_kepanitiaan)
                                                    &bull; {{ $kp->tingkat_kepanitiaan }}
                                                @endif
                                                @if($kp->unit_pelaksana && $kp->unit_pelaksana !== $kp->tingkat_kepanitiaan)
                                                    ({{ $kp->unit_pelaksana }})
                                                @endif
                                            </small>
                                        </td>
                                        <td class="text-nowrap">
                                            {{ $kp->periodeAkademik ? ($kp->periodeAkademik->formatted_ta ?? $kp->periodeAkademik->nama_periode) : '-' }}
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $myPos }}</span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <span class="badge {{ $hasSk ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' }}">
                                                SK {{ $hasSk ? '✓' : '—' }}
                                            </span>
                                            <span class="badge {{ $sesiCount > 0 ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-muted border' }}">
                                                {{ $sesiCount }} Sesi{{ $activeSesiCount > 0 ? ' (' . $activeSesiCount . ' Aktif)' : '' }}
                                            </span>
                                            <span class="badge {{ $lpjCount > 0 ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-light text-muted border' }}">
                                                {{ $lpjCount }} LPJ
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $tahapClass }}">{{ $tahap }}</span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <a href="{{ route('kepanitiaan.workspace.show', $kp->id) }}" class="btn btn-primary btn-sm fw-semibold">
                                                <i class="bi bi-box-arrow-in-right me-1"></i>Buka
                                            </a>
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
</section>

@if($isAdmin)
<!-- Modal Buat Kepanitiaan Baru (Dari 14 Master Jenis + Upload SK PDF Opsional) -->
<div class="modal fade" id="modalBuatKepanitiaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('kepanitiaan.workspace.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Buat Kepanitiaan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Jenis Kepanitiaan (Master UIS) <span class="text-danger">*</span></label>
                        <select name="jenis_kepanitiaan_id" id="selectJenisKepanitiaan" class="form-select" required>
                            <option value="">-- Pilih Jenis Kepanitiaan --</option>
                            <optgroup label="Akademik Per Semester (Gasal / Genap)">
                                @foreach($jenisKepanitiaans->where('siklus', 'semester') as $j)
                                    <option value="{{ $j->id }}" data-tingkat="{{ $j->tingkat_default }}">{{ $j->nama }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Tahunan / Seremonial">
                                @foreach($jenisKepanitiaans->where('siklus', 'tahunan') as $j)
                                    <option value="{{ $j->id }}" data-tingkat="{{ $j->tingkat_default }}">{{ $j->nama }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Periode Akademik</label>
                        <select name="periode_akademik_id" class="form-select">
                            @foreach($periodeAkademiks as $pa)
                                <option value="{{ $pa->id }}" {{ ($activePeriode && $activePeriode->id === $pa->id) ? 'selected' : '' }}>
                                    {{ $pa->formatted_ta ?? $pa->nama_periode }} {{ $pa->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Tingkat <span class="text-danger">*</span></label>
                        <select name="tingkat_kepanitiaan" id="selectTingkatKepanitiaan" class="form-select" required>
                            <option value="Universitas">Universitas</option>
                            <option value="Fakultas">Fakultas</option>
                            <option value="Prodi">Program Studi</option>
                            <option value="UPT / Lembaga">UPT / Lembaga</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Unit Pelaksana (Opsional, misal: FST / FEB / FIKes)</label>
                        <input type="text" name="unit_pelaksana" class="form-control" placeholder="Kosongkan jika tingkat Universitas">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Nama Custom (Opsional)</label>
                        <input type="text" name="nama_custom" class="form-control" placeholder="Biarkan kosong agar otomatis digenerate rapi: [Jenis] [Unit] — [Periode]">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tanggal Mulai</label>
                        <input type="date" name="estimasi_tanggal_mulai" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Estimasi Selesai</label>
                        <input type="date" name="estimasi_tanggal_selesai" class="form-control" value="{{ now()->addMonths(2)->toDateString() }}">
                    </div>

                    <div class="col-12"><hr class="my-2"></div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Unggah SK Kepanitiaan Baru (PDF, Opsional)</label>
                        <input type="file" name="file_sk" accept=".pdf" class="form-control">
                        <small class="text-muted">Anggota &amp; jabatan SK otomatis diekstrak dan dihubungkan ke akun pegawai.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Atau Pilih SK yang Sudah Ada</label>
                        <select name="sk_kepanitiaan_id" class="form-select">
                            <option value="">-- Tidak / Menyusul --</option>
                            @foreach($skList as $sk)
                                <option value="{{ $sk->id }}">{{ $sk->nama_kepanitiaan }} ({{ $sk->nomor_sk ?: 'Tanpa No' }} - {{ $sk->total_anggota }} org)</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan &amp; Buka Workspace</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && $.fn.DataTable) {
        $('#workspaceKepanitiaanTable').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            ordering: true,
            columnDefs: [{ orderable: false, targets: [0, 6] }],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Belum ada kepanitiaan",
                zeroRecords: "Kepanitiaan tidak ditemukan",
                paginate: { first: "Pertama", last: "Terakhir", next: "Berikutnya", previous: "Sebelumnya" }
            }
        });
    }

    const jenisSelect = document.getElementById('selectJenisKepanitiaan');
    const tingkatSelect = document.getElementById('selectTingkatKepanitiaan');
    if (jenisSelect && tingkatSelect) {
        jenisSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const def = (opt?.dataset?.tingkat || '').toLowerCase();
            if (def.includes('fakultas') && !def.startsWith('universitas')) {
                tingkatSelect.value = 'Fakultas';
            } else {
                tingkatSelect.value = 'Universitas';
            }
        });
    }
});
</script>
@endpush
