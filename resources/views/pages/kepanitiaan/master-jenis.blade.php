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

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                    <h5 class="card-title m-0 fw-bold text-dark fs-6">
                        <i class="bi bi-list-ul me-2 text-primary"></i>Master Jenis Kepanitiaan Universitas Ibnu Sina
                    </h5>
                    <div class="d-flex gap-2">
                        <a href="{{ route('lpj.template') }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                            <i class="bi bi-file-earmark-word me-1"></i>Template LPJ
                        </a>
                        <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahJenis">
                            <i class="bi bi-plus-circle me-1"></i>Tambah Jenis
                        </button>
                    </div>
                </div>

                <div class="card-body mt-2">
                    <div class="table-responsive">
                        <table id="masterJenisTable" class="table table-striped table-bordered align-middle" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Jenis Kepanitiaan</th>
                                    <th>Siklus Periode</th>
                                    <th>Tingkat Default</th>
                                    <th class="text-center">Jumlah Workspace</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center" style="width: 110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($jenisList as $idx => $j)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold">{{ $j->nama }}</td>
                                        <td>
                                            <span class="badge {{ $j->siklus === 'tahunan' ? 'bg-info-subtle text-info-emphasis border' : 'bg-success-subtle text-success border' }}">
                                                {{ $j->siklus_label }}
                                            </span>
                                        </td>
                                        <td>{{ $j->tingkat_default }}</td>
                                        <td class="text-center">{{ $j->kepanitiaans_count }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $j->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $j->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button"
                                                    class="btn btn-warning btn-sm btn-edit-jenis"
                                                    data-id="{{ $j->id }}"
                                                    data-nama="{{ $j->nama }}"
                                                    data-siklus="{{ $j->siklus }}"
                                                    data-tingkat="{{ $j->tingkat_default }}"
                                                    data-active="{{ $j->is_active ? '1' : '0' }}"
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="{{ route('kepanitiaan.master-jenis.destroy', $j->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus jenis kepanitiaan \'{{ addslashes($j->nama) }}\'?');">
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
<div class="modal fade" id="modalTambahJenis" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('kepanitiaan.master-jenis.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Jenis Kepanitiaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label fw-semibold">Nama Jenis Kepanitiaan <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: Panitia Akreditasi" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Siklus Periode <span class="text-danger">*</span></label>
                    <select name="siklus" class="form-select" required>
                        <option value="semester">Per Semester (Gasal / Genap)</option>
                        <option value="tahunan">Tahunan / Seremonial</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Tingkat Default <span class="text-danger">*</span></label>
                    <select name="tingkat_default" class="form-select" required>
                        <option value="Universitas">Universitas</option>
                        <option value="Fakultas">Fakultas</option>
                        <option value="Fakultas / Prodi">Fakultas / Prodi</option>
                        <option value="Fakultas / Universitas">Fakultas / Universitas</option>
                        <option value="Universitas / UPT">Universitas / UPT</option>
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
<div class="modal fade" id="modalEditJenis" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditJenis" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Jenis Kepanitiaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label fw-semibold">Nama Jenis Kepanitiaan <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="editJenisNama" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Siklus Periode <span class="text-danger">*</span></label>
                    <select name="siklus" id="editJenisSiklus" class="form-select" required>
                        <option value="semester">Per Semester (Gasal / Genap)</option>
                        <option value="tahunan">Tahunan / Seremonial</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Tingkat Default <span class="text-danger">*</span></label>
                    <input type="text" name="tingkat_default" id="editJenisTingkat" class="form-control" required>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editJenisActive">
                    <label class="form-check-label small" for="editJenisActive">Aktif</label>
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
        $('#masterJenisTable').DataTable({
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

    const editModalEl = document.getElementById('modalEditJenis');
    const editForm = document.getElementById('formEditJenis');
    const updateUrl = "{{ route('kepanitiaan.master-jenis.update', ['id' => '__ID__']) }}";
    $(document).on('click', '.btn-edit-jenis', function () {
        editForm.action = updateUrl.replace('__ID__', this.dataset.id);
        document.getElementById('editJenisNama').value = this.dataset.nama || '';
        document.getElementById('editJenisSiklus').value = this.dataset.siklus || 'semester';
        document.getElementById('editJenisTingkat').value = this.dataset.tingkat || 'Universitas';
        document.getElementById('editJenisActive').checked = this.dataset.active === '1';
        new bootstrap.Modal(editModalEl).show();
    });
});
</script>
@endpush
