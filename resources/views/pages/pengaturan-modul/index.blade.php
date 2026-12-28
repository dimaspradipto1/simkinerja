@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="fw-bold mb-1" style="color: #046B26; font-size: 1.55rem; letter-spacing: -0.3px;">
            <i class="bi bi-grid-1x2-fill me-2" style="color: #046B26;"></i>Pengaturan Modul &amp; Akses
        </h1>
        <nav>
            <ol class="breadcrumb mb-0" style="font-size: 0.84rem;">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item">Pengaturan Sistem</li>
                <li class="breadcrumb-item active">Pengaturan Modul &amp; Akses</li>
            </ol>
        </nav>
    </div>

    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('integrasi-sistem.index') }}" class="btn btn-sm btn-outline-secondary bg-white text-dark fw-semibold px-3 py-2 rounded-2 border" style="border-color: #cbd5e1; font-size: 0.83rem;">
            <i class="bi bi-key me-1.5"></i>SSO &amp; API Key
        </a>
        <button type="button" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-2 d-inline-flex align-items-center gap-1.5"
                style="background-color: #046B26; border-color: #046B26; font-size: 0.84rem;"
                data-bs-toggle="modal" data-bs-target="#modalCreateModul">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Modul</span>
        </button>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-xs rounded-3 mb-4" style="font-size: 0.85rem;">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa kembali input Anda:</div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $totalModules = $modules->count();
    $activeModules = $modules->where('is_active', true)->count();
    $restrictedModules = $modules->where('access_mode', 'restricted')->count();
@endphp

<!-- KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border shadow-xs rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background-color: #E8F5EC; color: #046B26;">
                    <i class="bi bi-grid-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-uppercase fw-bold text-muted" style="font-size: 0.70rem; letter-spacing: 0.05em;">Total Modul Portal</div>
                    <div class="fw-bold text-dark fs-4 lh-sm">{{ $totalModules }} <span class="fs-6 fw-normal text-muted">({{ $activeModules }} aktif)</span></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border shadow-xs rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background-color: #FEF9C3; color: #034418;">
                    <i class="bi bi-shield-lock-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-uppercase fw-bold text-muted" style="font-size: 0.70rem; letter-spacing: 0.05em;">Modul Akses Terbatas</div>
                    <div class="fw-bold text-dark fs-4 lh-sm">{{ $restrictedModules }} <span class="fs-6 fw-normal text-muted">modul</span></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border shadow-xs rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background-color: #f1f5f9; color: #334155;">
                    <i class="bi bi-diagram-3-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-uppercase fw-bold text-muted" style="font-size: 0.70rem; letter-spacing: 0.05em;">Sumber Data Staf (OTK)</div>
                    <div class="fw-bold text-dark fs-4 lh-sm">{{ number_format($totalOtkUsers) }} <span class="fs-6 fw-normal text-muted">akun aktif</span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Modul -->
<div class="card border shadow-xs rounded-3 bg-white overflow-hidden" style="border-color: #e2e8f0 !important;">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h5 class="fw-bold mb-0 text-dark" style="font-size: 1rem;">Daftar Modul Portal &amp; Kontrol Akses</h5>
            <small class="text-muted">Hak akses terhubung langsung dengan data <strong>Struktur OTK</strong> (tanpa duplikasi data staf).</small>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
            <thead>
                <tr style="background-color: #046B26; color: #ffffff;">
                    <th class="py-3 px-4 fw-semibold" style="background-color: #046B26 !important; color: #fff !important;">Modul</th>
                    <th class="py-3 px-3 text-center fw-semibold" style="width: 110px; background-color: #046B26 !important; color: #fff !important;">Tipe</th>
                    <th class="py-3 px-3 text-center fw-semibold" style="width: 110px; background-color: #046B26 !important; color: #fff !important;">Status</th>
                    <th class="py-3 px-3 text-center fw-semibold" style="width: 210px; background-color: #046B26 !important; color: #fff !important;">Cakupan Akses</th>
                    <th class="py-3 px-4 text-center fw-semibold" style="width: 240px; background-color: #046B26 !important; color: #fff !important;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($modules as $m)
                    @php
                        $isInternal = $m['type'] === 'internal';
                    @endphp
                    <tr>
                        <td class="py-3 px-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width: 42px; height: 42px; background-color: {{ $m['icon_bg'] }}; color: {{ $m['icon_color'] }}; font-size: 1.15rem;">
                                    <i class="bi {{ $m['icon'] }}"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-dark">{{ $m['name'] }}</span>
                                        <code class="px-1.5 py-0.5 rounded bg-light text-secondary border" style="font-size: 0.72rem;">{{ $m['code'] }}</code>
                                    </div>
                                    <div class="text-muted small">{{ $m['description'] }}</div>
                                    @if(!$isInternal && !empty($m['url']))
                                        <div class="small mt-0.5">
                                            <a href="{{ $m['url'] }}" target="_blank" class="text-decoration-none" style="color: #046B26; font-size: 0.75rem;">
                                                <i class="bi bi-link-45deg"></i>{{ $m['url'] }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="text-center">
                            @if($isInternal)
                                <span class="badge rounded-2 px-2.5 py-1 fw-semibold" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Internal</span>
                            @else
                                <span class="badge rounded-2 px-2.5 py-1 fw-semibold" style="background-color: #E8F5EC; color: #046B26; border: 1px solid #bbf7d0;">SSO</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($m['is_active'])
                                <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background-color: #E8F5EC; color: #046B26;">
                                    <i class="bi bi-check-circle-fill me-1"></i>Aktif
                                </span>
                            @else
                                <span class="badge rounded-pill px-2.5 py-1 fw-semibold bg-secondary-subtle text-secondary">
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($m['access_mode'] === 'restricted')
                                <span class="badge rounded-2 px-2.5 py-1.5 fw-semibold" style="background-color: #FEF9C3; color: #034418; border: 1px solid #fde047;">
                                    <i class="bi bi-people-fill me-1"></i>Terbatas ({{ $m['allowed_count'] }} staf)
                                </span>
                            @else
                                <span class="badge rounded-2 px-2.5 py-1.5 fw-semibold bg-light text-dark border">
                                    <i class="bi bi-globe2 me-1" style="color: #046B26;"></i>Semua Staf OTK
                                </span>
                            @endif
                        </td>
                        <td class="text-center px-3">
                            <div class="d-inline-flex align-items-center gap-1.5">
                                <a href="{{ route('pengaturan-modul.detail', $m['code']) }}"
                                   class="btn btn-sm text-white fw-semibold px-3 rounded-2 d-inline-flex align-items-center justify-content-center gap-1.5 text-nowrap"
                                   style="height: 32px; background-color: #046B26; border-color: #046B26; font-size: 0.78rem;">
                                    <i class="bi bi-person-check-fill"></i>
                                    <span>Atur Akses</span>
                                </a>

                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary bg-white p-0 rounded-2 d-inline-flex align-items-center justify-content-center btn-edit-modul"
                                        style="width: 32px; height: 32px; border-color: #cbd5e1; font-size: 0.82rem;"
                                        title="Edit Pengaturan Modul"
                                        data-code="{{ $m['code'] }}"
                                        data-type="{{ $m['type'] }}"
                                        data-name="{{ $m['name'] }}"
                                        data-description="{{ $m['description'] }}"
                                        data-url="{{ $m['url'] }}"
                                        data-callback="{{ $m['sso_callback_path'] ?? '/sso/callback' }}"
                                        data-icon="{{ $m['icon'] }}"
                                        data-icon-bg="{{ $m['icon_bg'] }}"
                                        data-icon-color="{{ $m['icon_color'] }}"
                                        data-access-mode="{{ $m['access_mode'] }}"
                                        data-is-active="{{ $m['is_active'] ? '1' : '0' }}">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                @if(!$isInternal)
                                    <form action="{{ route('pengaturan-modul.destroy', $m['code']) }}" method="POST" class="m-0 d-inline" onsubmit="return confirm('Hapus modul {{ $m['name'] }} beserta seluruh aturan aksesnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger bg-white p-0 rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.82rem;" title="Hapus Modul">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @else
                                    <span class="d-inline-block" style="width: 32px; height: 32px;" aria-hidden="true"></span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Modul Baru -->
<div class="modal fade" id="modalCreateModul" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('pengaturan-modul.store') }}" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem;">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Modul Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Nama Modul <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Contoh: SIMPEG / E-Office / MyBAAK" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Kode Modul (Unik) <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control form-control-sm font-monospace" placeholder="contoh: simpeg" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Deskripsi Singkat</label>
                        <input type="text" name="description" class="form-control form-control-sm" placeholder="Contoh: Sistem Informasi Kepegawaian & SDM UIS">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">URL Aplikasi <span class="text-danger">*</span></label>
                        <input type="url" name="url" class="form-control form-control-sm" placeholder="https://nama-modul.uisbatam.com" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Path SSO Callback</label>
                        <input type="text" name="sso_callback_path" class="form-control form-control-sm font-monospace" value="/sso/callback">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Ikon Bootstrap</label>
                        <input type="text" name="icon" class="form-control form-control-sm font-monospace" value="bi-grid-fill" placeholder="bi-grid-fill">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Warna Latar Ikon</label>
                        <input type="color" name="icon_bg" class="form-control form-control-sm form-control-color w-100" value="#e8f5ec">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Warna Ikon</label>
                        <input type="color" name="icon_color" class="form-control form-control-sm form-control-color w-100" value="#046B26">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Mode Akses Awal <span class="text-danger">*</span></label>
                        <select name="access_mode" class="form-select form-select-sm">
                            <option value="restricted" selected>Hanya Pengguna / Unit Terpilih (Disarankan)</option>
                            <option value="all">Semua Pengguna Aktif OTK</option>
                        </select>
                    </div>
                    <div class="col-md-5 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createIsActive" checked>
                            <label class="form-check-label small fw-semibold" for="createIsActive">Aktifkan di Portal</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-check2-circle me-1"></i>Simpan &amp; Atur Akses
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Modul -->
<div class="modal fade" id="modalEditModul" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="formEditModul" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            @method('PUT')
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem;">
                    <i class="bi bi-pencil-square me-2"></i>Edit Pengaturan Modul: <span id="editModulTitle"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3" id="editExternalFields">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Nama Modul</label>
                        <input type="text" name="name" id="editModulName" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Ikon Bootstrap</label>
                        <input type="text" name="icon" id="editModulIcon" class="form-control form-control-sm font-monospace">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Deskripsi Singkat</label>
                        <input type="text" name="description" id="editModulDesc" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">URL Aplikasi</label>
                        <input type="url" name="url" id="editModulUrl" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Path SSO Callback</label>
                        <input type="text" name="sso_callback_path" id="editModulCallback" class="form-control form-control-sm font-monospace">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Warna Latar Ikon</label>
                        <input type="color" name="icon_bg" id="editModulIconBg" class="form-control form-control-sm form-control-color w-100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Warna Ikon</label>
                        <input type="color" name="icon_color" id="editModulIconColor" class="form-control form-control-sm form-control-color w-100">
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Mode Akses</label>
                        <select name="access_mode" id="editModulAccessMode" class="form-select form-select-sm">
                            <option value="all">Semua Pengguna Aktif OTK</option>
                            <option value="restricted">Hanya Pengguna / Unit Terpilih</option>
                        </select>
                    </div>
                    <div class="col-md-5 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editModulIsActive">
                            <label class="form-check-label small fw-semibold" for="editModulIsActive">Aktif di Portal</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-save me-1"></i>Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalEditModul');
    const formEdit = document.getElementById('formEditModul');
    const externalFields = document.getElementById('editExternalFields');

    document.querySelectorAll('.btn-edit-modul').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const code = this.getAttribute('data-code');
            const type = this.getAttribute('data-type');
            const isInternal = type === 'internal';

            formEdit.action = '{{ url('pengaturan-modul') }}/' + encodeURIComponent(code);
            document.getElementById('editModulTitle').textContent = this.getAttribute('data-name');
            document.getElementById('editModulName').value = this.getAttribute('data-name') || '';
            document.getElementById('editModulDesc').value = this.getAttribute('data-description') || '';
            document.getElementById('editModulUrl').value = this.getAttribute('data-url') || '';
            document.getElementById('editModulCallback').value = this.getAttribute('data-callback') || '/sso/callback';
            document.getElementById('editModulIcon').value = this.getAttribute('data-icon') || 'bi-grid-fill';
            document.getElementById('editModulIconBg').value = this.getAttribute('data-icon-bg') || '#e8f5ec';
            document.getElementById('editModulIconColor').value = this.getAttribute('data-icon-color') || '#046B26';
            document.getElementById('editModulAccessMode').value = this.getAttribute('data-access-mode') || 'all';
            document.getElementById('editModulIsActive').checked = this.getAttribute('data-is-active') === '1';
            document.getElementById('editModulIsActive').disabled = (code === 'simkinerja');

            if (externalFields) {
                externalFields.classList.toggle('d-none', isInternal);
                externalFields.querySelectorAll('input').forEach(inp => inp.disabled = isInternal);
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
});
</script>
@endpush
