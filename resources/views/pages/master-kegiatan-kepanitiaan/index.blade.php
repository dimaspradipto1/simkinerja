@extends('layouts.dashboard.template')

@section('content')
<div class="container-fluid px-0">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
        <div class="card-header py-3 px-4 text-white d-flex flex-wrap align-items-center justify-content-between gap-2"
             style="background: linear-gradient(135deg, #0b3b1e 0%, #046B26 60%, #15432D 100%);">
            <div>
                <h5 class="mb-0 fw-bold text-white">
                    <i class="bi bi-diagram-3-fill me-2"></i>Master Kegiatan Kepanitiaan
                </h5>
                <small class="text-white-50">
                    Daftar kegiatan kepanitiaan ini otomatis tersinkronisasi dengan pilihan <strong>Pilih Kegiatan Kepanitiaan</strong> pada menu Buat Sesi Absensi.
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('pengaturan-absensi.create') }}" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                    <i class="bi bi-qr-code-scan me-1"></i>Buat Sesi Absensi
                </a>
                <button type="button" class="btn btn-sm btn-light text-success rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambahKepanitiaan">
                    <i class="bi bi-plus-circle-fill me-1"></i>Tambah Kegiatan Kepanitiaan
                </button>
            </div>
        </div>

        <div class="card-body p-3 p-md-4">
            <div class="row g-2 align-items-center mb-3">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" id="searchMasterKepanitiaan" class="form-control border-start-0" placeholder="Cari nama kegiatan kepanitiaan...">
                    </div>
                </div>
                <div class="col-12 col-md-7 text-md-end">
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2">
                        Total: <strong>{{ $kegiatans->count() }}</strong> Kegiatan Kepanitiaan
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableMasterKepanitiaan" style="font-size: 0.86rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 52px;">No</th>
                            <th>Nama Kegiatan Kepanitiaan</th>
                            <th>Periode Akademik</th>
                            <th class="text-center">Sesi Absensi</th>
                            <th class="text-center">Status</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kegiatans as $index => $item)
                            <tr class="master-kepanitiaan-row">
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $item->uraian_tugas }}</div>
                                    @if($item->estimasi_tanggal_mulai)
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::parse($item->estimasi_tanggal_mulai)->translatedFormat('d M Y') }}
                                            @if($item->estimasi_tanggal_selesai)
                                                &ndash; {{ \Carbon\Carbon::parse($item->estimasi_tanggal_selesai)->translatedFormat('d M Y') }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($item->periodeAkademik)
                                        <span class="badge bg-light text-dark border">{{ $item->periodeAkademik->nama_periode ?? ($item->periodeAkademik->tahun_akademik . ' ' . $item->periodeAkademik->semester) }}</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $item->sesi_absensis_count > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' }} rounded-pill px-2">
                                        {{ $item->sesi_absensis_count }} Sesi
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $st = $item->status ?? 'Proses';
                                        $stClass = $st === 'Selesai' ? 'bg-success text-white' : ($st === 'Proses' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary');
                                    @endphp
                                    <span class="badge {{ $stClass }} rounded-pill px-2">{{ $st }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary me-1 btn-edit-master-kepanitiaan"
                                            data-id="{{ $item->id }}"
                                            data-uraian="{{ $item->uraian_tugas }}"
                                            data-periode="{{ $item->periode_akademik_id }}"
                                            data-mulai="{{ $item->estimasi_tanggal_mulai ? \Carbon\Carbon::parse($item->estimasi_tanggal_mulai)->format('Y-m-d') : '' }}"
                                            data-selesai="{{ $item->estimasi_tanggal_selesai ? \Carbon\Carbon::parse($item->estimasi_tanggal_selesai)->format('Y-m-d') : '' }}"
                                            data-status="{{ $item->status ?? 'Proses' }}"
                                            title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form action="{{ route('master-kegiatan-kepanitiaan.destroy', $item->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus kegiatan kepanitiaan \'{{ addslashes($item->uraian_tugas) }}\'? {{ $item->sesi_absensis_count > 0 ? $item->sesi_absensis_count . ' sesi absensi terkait juga akan ikut terhapus.' : '' }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Belum ada data kegiatan kepanitiaan. Klik <strong>Tambah Kegiatan Kepanitiaan</strong> untuk menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambahKepanitiaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('master-kegiatan-kepanitiaan.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header text-white" style="background: #046B26;">
                <h6 class="modal-title fw-bold text-white"><i class="bi bi-plus-circle me-2"></i>Tambah Kegiatan Kepanitiaan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Kegiatan Kepanitiaan <span class="text-danger">*</span></label>
                    <input type="text" name="uraian_tugas" class="form-control" placeholder="Contoh: Kepanitiaan Wisuda ke-16 TA 2026/2027" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Periode Akademik</label>
                    <select name="periode_akademik_id" class="form-select">
                        <option value="">-- Otomatis (Periode Aktif) --</option>
                        @foreach($periodeAkademiks as $p)
                            <option value="{{ $p->id }}" {{ ($activePeriode && $activePeriode->id === $p->id) ? 'selected' : '' }}>
                                {{ $p->nama_periode ?? ($p->tahun_akademik . ' ' . $p->semester) }} {{ $p->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Tanggal Mulai</label>
                        <input type="date" name="estimasi_tanggal_mulai" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Tanggal Selesai</label>
                        <input type="date" name="estimasi_tanggal_selesai" class="form-control" value="{{ now()->addDays(7)->toDateString() }}">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Status</label>
                    <select name="status" class="form-select">
                        <option value="Proses" selected>Proses (Aktif)</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Belum">Belum Dimulai</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">
                    <i class="bi bi-save me-1"></i>Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEditKepanitiaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditKepanitiaan" method="POST" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header text-white" style="background: #046B26;">
                <h6 class="modal-title fw-bold text-white"><i class="bi bi-pencil-square me-2"></i>Edit Kegiatan Kepanitiaan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Kegiatan Kepanitiaan <span class="text-danger">*</span></label>
                    <input type="text" name="uraian_tugas" id="editUraianTugas" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Periode Akademik</label>
                    <select name="periode_akademik_id" id="editPeriodeAkademik" class="form-select">
                        <option value="">-- Pilih Periode --</option>
                        @foreach($periodeAkademiks as $p)
                            <option value="{{ $p->id }}">
                                {{ $p->nama_periode ?? ($p->tahun_akademik . ' ' . $p->semester) }} {{ $p->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Tanggal Mulai</label>
                        <input type="date" name="estimasi_tanggal_mulai" id="editTanggalMulai" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Tanggal Selesai</label>
                        <input type="date" name="estimasi_tanggal_selesai" id="editTanggalSelesai" class="form-control">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Status</label>
                    <select name="status" id="editStatus" class="form-select">
                        <option value="Proses">Proses (Aktif)</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Belum">Belum Dimulai</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">
                    <i class="bi bi-save me-1"></i>Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchMasterKepanitiaan');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.toLowerCase().trim();
            document.querySelectorAll('.master-kepanitiaan-row').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

    const editModalEl = document.getElementById('modalEditKepanitiaan');
    const editForm = document.getElementById('formEditKepanitiaan');
    const updateUrlTemplate = "{{ route('master-kegiatan-kepanitiaan.update', ['id' => '__ID__']) }}";

    document.querySelectorAll('.btn-edit-master-kepanitiaan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            editForm.action = updateUrlTemplate.replace('__ID__', id);
            document.getElementById('editUraianTugas').value = this.dataset.uraian || '';
            document.getElementById('editPeriodeAkademik').value = this.dataset.periode || '';
            document.getElementById('editTanggalMulai').value = this.dataset.mulai || '';
            document.getElementById('editTanggalSelesai').value = this.dataset.selesai || '';
            document.getElementById('editStatus').value = this.dataset.status || 'Proses';
            new bootstrap.Modal(editModalEl).show();
        });
    });
});
</script>
@endsection
