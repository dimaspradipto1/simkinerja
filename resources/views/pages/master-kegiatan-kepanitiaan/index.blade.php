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

            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <h5 class="card-title m-0 fw-bold text-dark fs-6">
                        <i class="bi bi-diagram-3-fill me-2 text-primary"></i>Daftar Kegiatan Kepanitiaan
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('pengaturan-absensi.create') }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 fw-semibold rounded-2 px-3 py-1.5">
                            <i class="bi bi-qr-code-scan"></i> Buat Sesi Absensi
                        </a>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm fw-semibold rounded-2 px-3 py-1.5" data-bs-toggle="modal" data-bs-target="#modalTambahKepanitiaan">
                            <i class="bi bi-plus-circle"></i> Tambah Kegiatan
                        </button>
                    </div>
                </div>

                <div class="card-body mt-2">
                    <div class="table-responsive">
                        <table id="masterKepanitiaanTable" class="table table-striped table-bordered align-middle" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th style="width: 50px;" class="text-center">No</th>
                                    <th>Nama Kegiatan Kepanitiaan</th>
                                    <th>Periode Akademik</th>
                                    <th class="text-center">Sesi Absensi</th>
                                    <th class="text-center">Status</th>
                                    <th style="width: 120px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kegiatans as $index => $item)
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $item->uraian_tugas }}</div>
                                            @if($item->estimasi_tanggal_mulai)
                                                <small class="text-muted">
                                                    {{ \Carbon\Carbon::parse($item->estimasi_tanggal_mulai)->translatedFormat('d M Y') }}
                                                    @if($item->estimasi_tanggal_selesai)
                                                        - {{ \Carbon\Carbon::parse($item->estimasi_tanggal_selesai)->translatedFormat('d M Y') }}
                                                    @endif
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $item->periodeAkademik ? ($item->periodeAkademik->nama_periode ?? ($item->periodeAkademik->tahun_akademik . ' ' . $item->periodeAkademik->semester)) : '-' }}
                                        </td>
                                        <td class="text-center">
                                            {{ $item->sesi_absensis_count }} Sesi
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $st = $item->status ?? 'Proses';
                                                $stBadge = $st === 'Selesai' ? 'bg-success' : ($st === 'Proses' ? 'bg-primary' : 'bg-secondary');
                                            @endphp
                                            <span class="badge {{ $stBadge }}">{{ $st }}</span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button"
                                                    class="btn btn-warning btn-sm btn-edit-master-kepanitiaan"
                                                    data-id="{{ $item->id }}"
                                                    data-uraian="{{ $item->uraian_tugas }}"
                                                    data-periode="{{ $item->periode_akademik_id }}"
                                                    data-mulai="{{ $item->estimasi_tanggal_mulai ? \Carbon\Carbon::parse($item->estimasi_tanggal_mulai)->format('Y-m-d') : '' }}"
                                                    data-selesai="{{ $item->estimasi_tanggal_selesai ? \Carbon\Carbon::parse($item->estimasi_tanggal_selesai)->format('Y-m-d') : '' }}"
                                                    data-status="{{ $item->status ?? 'Proses' }}"
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="{{ route('master-kegiatan-kepanitiaan.destroy', $item->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus kegiatan kepanitiaan \'{{ addslashes($item->uraian_tugas) }}\'? {{ $item->sesi_absensis_count > 0 ? $item->sesi_absensis_count . ' sesi absensi terkait juga akan ikut terhapus.' : '' }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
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

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambahKepanitiaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('master-kegiatan-kepanitiaan.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Kegiatan Kepanitiaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Kegiatan Kepanitiaan <span class="text-danger">*</span></label>
                    <input type="text" name="uraian_tugas" class="form-control" placeholder="Contoh: Kepanitiaan Wisuda ke-16 TA 2026/2027" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Periode Akademik</label>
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
                        <label class="form-label fw-semibold">Tanggal Mulai</label>
                        <input type="date" name="estimasi_tanggal_mulai" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Tanggal Selesai</label>
                        <input type="date" name="estimasi_tanggal_selesai" class="form-control" value="{{ now()->addDays(7)->toDateString() }}">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="Proses" selected>Proses</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Belum">Belum</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEditKepanitiaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditKepanitiaan" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Kegiatan Kepanitiaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Kegiatan Kepanitiaan <span class="text-danger">*</span></label>
                    <input type="text" name="uraian_tugas" id="editUraianTugas" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Periode Akademik</label>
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
                        <label class="form-label fw-semibold">Tanggal Mulai</label>
                        <input type="date" name="estimasi_tanggal_mulai" id="editTanggalMulai" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Tanggal Selesai</label>
                        <input type="date" name="estimasi_tanggal_selesai" id="editTanggalSelesai" class="form-control">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" id="editStatus" class="form-select">
                        <option value="Proses">Proses</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Belum">Belum</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && $.fn.DataTable) {
        $('#masterKepanitiaanTable').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            ordering: true,
            columnDefs: [
                { orderable: false, targets: [0, 5] }
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(disaring dari _MAX_ total data)",
                zeroRecords: "Data tidak ditemukan",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                }
            }
        });
    }

    const editModalEl = document.getElementById('modalEditKepanitiaan');
    const editForm = document.getElementById('formEditKepanitiaan');
    const updateUrlTemplate = "{{ route('master-kegiatan-kepanitiaan.update', ['id' => '__ID__']) }}";

    $(document).on('click', '.btn-edit-master-kepanitiaan', function () {
        const btn = this;
        editForm.action = updateUrlTemplate.replace('__ID__', btn.dataset.id);
        document.getElementById('editUraianTugas').value = btn.dataset.uraian || '';
        document.getElementById('editPeriodeAkademik').value = btn.dataset.periode || '';
        document.getElementById('editTanggalMulai').value = btn.dataset.mulai || '';
        document.getElementById('editTanggalSelesai').value = btn.dataset.selesai || '';
        document.getElementById('editStatus').value = btn.dataset.status || 'Proses';
        new bootstrap.Modal(editModalEl).show();
    });
});
</script>
@endpush
