@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Integrasi Sistem (SSO &amp; API)</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Pengaturan Sistem</li>
            <li class="breadcrumb-item active">Integrasi Sistem</li>
        </ol>
    </nav>
</div>

<section class="section">
    @if(!$tableReady)
        <div class="alert alert-warning border-warning d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-5 mt-0.5"></i>
            <div>
                <strong>Tabel <code>external_apps</code> belum dimigrasi.</strong><br>
                Jalankan perintah <code>php artisan migrate --force</code> di terminal cPanel agar pengaturan Integrasi Sistem (MyBAAK, SIHUMAS, dll.) dapat dikelola dari dashboard ini.
            </div>
        </div>
    @else
        <!-- Endpoint Info Bar -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="small fw-bold text-uppercase" style="color: #046B26; letter-spacing: 0.04em;">
                        <i class="bi bi-plug-fill me-1"></i> Endpoint API Auto-Catat Kinerja Harian
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                        <span class="badge fw-semibold" style="background-color: #046B26;">POST</span>
                        <code class="text-dark fw-semibold" id="globalApiEndpoint" style="font-size: 0.86rem;">{{ $apiEndpoint }}</code>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-copy-text" data-copy="{{ $apiEndpoint }}" style="font-size: 0.75rem;">
                            <i class="bi bi-clipboard me-1"></i>Salin
                        </button>
                        <a href="{{ $healthEndpoint }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem; border-color: #046B26; color: #046B26;">
                            <i class="bi bi-activity me-1"></i>Cek Health API
                        </a>
                    </div>
                </div>
                <button type="button" class="btn btn-sm fw-semibold text-white px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalAddApp"
                        style="background-color: #046B26; border-color: #046B26; border-radius: 8px;">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Aplikasi UIS
                </button>
            </div>
        </div>

        <!-- Tabel Daftar Aplikasi Terintegrasi -->
        <div class="card border-0 shadow-sm">
            <div class="card-header py-2.5 px-3 text-white d-flex align-items-center justify-content-between" style="background-color: #046B26;">
                <span class="fw-bold" style="font-size: 0.92rem;">
                    <i class="bi bi-diagram-3-fill me-2"></i>Daftar Aplikasi Ekosistem UIS Batam
                </span>
                <span class="badge bg-white text-dark fw-semibold">{{ $apps->count() }} Aplikasi</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Aplikasi &amp; URL</th>
                                <th>Kode</th>
                                <th>SSO Secret</th>
                                <th>API Key (X-API-Key)</th>
                                <th class="text-center">Status</th>
                                <th class="text-center pe-3" style="width: 220px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($apps as $app)
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0"
                                                 style="width: 36px; height: 36px; background: {{ $app->icon_bg ?: '#e6f6ec' }}; color: {{ $app->icon_color ?: '#046B26' }};">
                                                <i class="bi {{ $app->icon ?: 'bi-box-arrow-up-right' }} fs-5"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">{{ $app->name }}</div>
                                                <div class="small text-muted">{{ $app->url }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><code class="fw-semibold" style="color: #046B26;">{{ $app->code }}</code></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <code class="text-secondary secret-mask" data-full="{{ $app->sso_secret }}">{{ $app->sso_secret ? substr($app->sso_secret, 0, 8) . '••••••••' : '-' }}</code>
                                            @if($app->sso_secret)
                                                <button type="button" class="btn btn-sm btn-link text-secondary p-0 px-1 btn-toggle-secret" title="Tampilkan / Sembunyikan"><i class="bi bi-eye"></i></button>
                                                <button type="button" class="btn btn-sm btn-link text-success p-0 px-1 btn-copy-text" data-copy="{{ $app->sso_secret }}" title="Salin SSO Secret"><i class="bi bi-clipboard"></i></button>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <code class="text-secondary secret-mask" data-full="{{ $app->api_key }}">{{ $app->api_key ? substr($app->api_key, 0, 8) . '••••••••' : '-' }}</code>
                                            @if($app->api_key)
                                                <button type="button" class="btn btn-sm btn-link text-secondary p-0 px-1 btn-toggle-secret" title="Tampilkan / Sembunyikan"><i class="bi bi-eye"></i></button>
                                                <button type="button" class="btn btn-sm btn-link text-success p-0 px-1 btn-copy-text" data-copy="{{ $app->api_key }}" title="Salin API Key"><i class="bi bi-clipboard"></i></button>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <form action="{{ route('integrasi-sistem.toggle', $app->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm rounded-pill px-2.5 py-0.5 fw-semibold border"
                                                    style="font-size: 0.74rem; {{ $app->is_active ? 'background-color: #ecfdf5; color: #046B26; border-color: #a7f3d0;' : 'background-color: #f8fafc; color: #64748b; border-color: #cbd5e1;' }}">
                                                {{ $app->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-center pe-3">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-success py-1 px-2"
                                                    style="border-color: #046B26; color: #046B26; font-size: 0.76rem;"
                                                    data-bs-toggle="modal" data-bs-target="#modalGuide{{ $app->id }}"
                                                    title="Panduan &amp; Kode Siap Pasang">
                                                <i class="bi bi-code-slash me-1"></i>Kode
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditApp{{ $app->id }}"
                                                    title="Edit Aplikasi">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form action="{{ route('integrasi-sistem.regenerate', $app->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Generate ulang SSO Secret & API Key untuk {{ $app->name }}? Kunci lama akan berhenti bekerja.');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning py-1 px-2" title="Generate Ulang Kunci">
                                                    <i class="bi bi-key-fill"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('integrasi-sistem.destroy', $app->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus integrasi {{ $app->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada aplikasi eksternal yang terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Aplikasi -->
        <div class="modal fade" id="modalAddApp" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('integrasi-sistem.store') }}" method="POST" class="modal-content border-0 shadow">
                    @csrf
                    <div class="modal-header text-white" style="background-color: #046B26;">
                        <h6 class="modal-title fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>Tambah Aplikasi Integrasi UIS</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Kode Unik <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control form-control-sm" placeholder="mis: simawa" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nama Aplikasi <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="mis: SIMAWA" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">URL Aplikasi <span class="text-danger">*</span></label>
                            <input type="url" name="url" class="form-control form-control-sm" placeholder="https://simawa.uisbatam.com" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Deskripsi Singkat (tampil di Portal)</label>
                            <input type="text" name="description" class="form-control form-control-sm" placeholder="Layanan Kemahasiswaan &amp; Beasiswa">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Path SSO Callback</label>
                            <input type="text" name="sso_callback_path" class="form-control form-control-sm" value="/sso/callback">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ikon Bootstrap</label>
                            <input type="text" name="icon" class="form-control form-control-sm" value="bi-box-arrow-up-right" placeholder="bi-mortarboard-fill">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Judul Induk Harian Otomatis (untuk API Log)</label>
                            <input type="text" name="default_parent_title" class="form-control form-control-sm" placeholder="Layanan Operasional SIMAWA">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addIsActive" checked>
                                <label class="form-check-label small fw-semibold" for="addIsActive">Aktifkan dan tampilkan di Portal Modul</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm text-white fw-semibold" style="background-color: #046B26;">Simpan &amp; Buat Kunci</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit & Modal Panduan Kode per Aplikasi -->
        @foreach($apps as $app)
            <div class="modal fade" id="modalEditApp{{ $app->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('integrasi-sistem.update', $app->id) }}" method="POST" class="modal-content border-0 shadow">
                        @csrf
                        @method('PUT')
                        <div class="modal-header text-white" style="background-color: #046B26;">
                            <h6 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Edit {{ $app->name }} ({{ $app->code }})</h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Nama Aplikasi <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-sm" value="{{ $app->name }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">URL Aplikasi <span class="text-danger">*</span></label>
                                <input type="url" name="url" class="form-control form-control-sm" value="{{ $app->url }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                                <input type="text" name="description" class="form-control form-control-sm" value="{{ $app->description }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Path SSO Callback</label>
                                <input type="text" name="sso_callback_path" class="form-control form-control-sm" value="{{ $app->sso_callback_path }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ikon Bootstrap</label>
                                <input type="text" name="icon" class="form-control form-control-sm" value="{{ $app->icon }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Judul Induk Harian Otomatis</label>
                                <input type="text" name="default_parent_title" class="form-control form-control-sm" value="{{ $app->default_parent_title }}">
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive{{ $app->id }}" {{ $app->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="editActive{{ $app->id }}">Aktif &amp; tampil di Portal Modul</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm text-white fw-semibold" style="background-color: #046B26;">Perbarui</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="modalGuide{{ $app->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header text-white" style="background-color: #046B26;">
                            <h6 class="modal-title fw-bold mb-0"><i class="bi bi-code-slash me-2"></i>Konfigurasi Siap Pasang di {{ $app->name }}</h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <div class="fw-bold small mb-1" style="color: #046B26;">1. Tambahkan di file <code>.env</code> aplikasi {{ $app->name }}:</div>
                                <pre class="bg-light border rounded p-2.5 small mb-0"><code>SIMKINERJA_URL={{ rtrim(url('/'), '/') }}
UIS_SSO_SECRET={{ $app->sso_secret }}
SIMKINERJA_API_KEY={{ $app->api_key }}</code></pre>
                            </div>
                            <div class="mb-3">
                                <div class="fw-bold small mb-1" style="color: #046B26;">2. Kirim Log Kinerja Harian dari {{ $app->name }} → SIM Kinerja:</div>
                                <pre class="bg-light border rounded p-2.5 small mb-0"><code>Http::timeout(5)
    -&gt;withHeaders([
        'X-API-Key' =&gt; env('SIMKINERJA_API_KEY'),
        'Accept' =&gt; 'application/json',
        'User-Agent' =&gt; 'UIS-{{ strtoupper($app->code) }}-Integration/1.0',
    ])
    -&gt;post('{{ $apiEndpoint }}', [
        'source_app' =&gt; '{{ $app->code }}',
        'user_identifier' =&gt; auth()-&gt;user()-&gt;email,
        'uraian_tugas' =&gt; 'Judul layanan / pekerjaan yang diselesaikan',
        'external_ref' =&gt; '{{ $app->code }}-' . $idItem,
        'kategori' =&gt; 'Rutinitas',
        'tanggal' =&gt; now()-&gt;format('Y-m-d'),
        'waktu_mulai' =&gt; '09:00',
        'waktu_selesai' =&gt; '09:20',
    ]);</code></pre>
                            </div>
                            <div class="small text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Link SSO Launcher dari SIM Kinerja: <code>{{ route('sso.launch', $app->code) }}</code> → mengarah ke <code>{{ $app->url }}{{ $app->sso_callback_path }}</code>.
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.btn-toggle-secret').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var wrap = btn.parentElement;
                var codeEl = wrap ? wrap.querySelector('.secret-mask') : null;
                if (!codeEl) return;

                var full = String(codeEl.getAttribute('data-full') || '');
                var isShown = codeEl.getAttribute('data-shown') === '1';
                var icon = btn.querySelector('i');

                if (isShown) {
                    codeEl.textContent = full.substring(0, 8) + '••••••••';
                    codeEl.setAttribute('data-shown', '0');
                    if (icon) {
                        icon.classList.remove('bi-eye-slash');
                        icon.classList.add('bi-eye');
                    }
                } else {
                    codeEl.textContent = full;
                    codeEl.setAttribute('data-shown', '1');
                    if (icon) {
                        icon.classList.remove('bi-eye');
                        icon.classList.add('bi-eye-slash');
                    }
                }
            });
        });

        function showCopiedToast() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Disalin ke clipboard', showConfirmButton: false, timer: 1800 });
            }
        }

        document.querySelectorAll('.btn-copy-text').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var txt = String(btn.getAttribute('data-copy') || '');
                if (!txt) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(txt).then(showCopiedToast);
                } else {
                    var ta = document.createElement('textarea');
                    ta.value = txt;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    showCopiedToast();
                }
            });
        });
    });
</script>
@endpush
