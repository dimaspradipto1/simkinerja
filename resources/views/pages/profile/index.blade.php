@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Profil Saya</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item active">Profil</li>
        </ol>
    </nav>
</div><!-- End Page Title -->

<section class="section profile">
    <div class="row">
        <!-- Left Side: Profile Card Summary -->
        <div class="col-xl-4">
            <div class="card shadow-sm border-0">
                <div class="card-body profile-card pt-4 d-flex flex-column align-items-center text-center">
                    <form action="{{ route('profile.photo.update') }}" method="POST" enctype="multipart/form-data" id="formQuickAvatarUpload" class="position-relative mb-3">
                        @csrf
                        <input type="file" name="foto" id="quickAvatarInput" class="d-none" accept="image/jpeg,image/png,image/jpg,image/webp,image/gif">
                        <label for="quickAvatarInput" class="d-inline-block position-relative mb-0" style="cursor: pointer;" title="Klik untuk ganti foto profil">
                            <img id="cardAvatarPreview" src="{{ $user->avatar_url }}" alt="Profile" class="rounded-circle shadow-sm" style="width: 112px; height: 112px; object-fit: cover; border: 3px solid #046B26;">
                            <span class="position-absolute bottom-0 end-0 rounded-circle d-flex align-items-center justify-content-center shadow-sm text-white"
                                  style="width: 34px; height: 34px; background-color: #046B26; border: 2px solid #ffffff;">
                                <i class="bi bi-camera-fill" style="font-size: 0.9rem;"></i>
                            </span>
                        </label>
                    </form>
                    <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-success py-0.5 px-2.5 rounded-pill fw-semibold" style="font-size: 0.74rem; border-color: #046B26; color: #046B26;" onclick="document.getElementById('quickAvatarInput').click();">
                            <i class="bi bi-camera me-1"></i>Ubah Foto
                        </button>
                        @if($user->foto)
                            <form action="{{ route('profile.photo.update') }}" method="POST" class="m-0">
                                @csrf
                                <input type="hidden" name="hapus_foto" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0.5 px-2.5 rounded-pill fw-semibold" style="font-size: 0.74rem;" onclick="return confirm('Hapus foto profil ini?')">
                                    <i class="bi bi-trash me-1"></i>Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                    <h5 class="fw-bold text-dark mb-1">{{ $user->name }}</h5>
                    <div class="d-flex flex-wrap justify-content-center gap-1 mb-2">
                        @php
                            $pRoles = array_filter(array_map('trim', explode(',', $user->roles ?? 'Staff')));
                        @endphp
                        @foreach($pRoles as $r)
                            <span class="badge bg-primary px-2 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">{{ $r }}</span>
                        @endforeach
                    </div>
                    <p class="text-muted small mb-1"><i class="bi bi-at me-1"></i> {{ $user->username ?: '-' }}</p>
                    <p class="text-muted small mb-3"><i class="bi bi-envelope me-1"></i> {{ $user->email }}</p>

                    <div class="w-100 border-top pt-3 text-start small">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Unit / Bagian:</span>
                            <span class="fw-semibold text-dark">{{ $user->unit ?: '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Jabatan Pokok:</span>
                            <span class="fw-semibold text-dark">{{ $user->jabatan ?: '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Nomor WhatsApp:</span>
                            <span class="fw-semibold text-dark">{{ $user->nomor_wa ?: '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">NIDN:</span>
                            <span class="fw-semibold text-dark">{{ $user->nidn ?: '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Status Akun:</span>
                            <span>
                                {!! $user->is_active ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Nonaktif</span>' !!}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Details & Edit Tabs -->
        <div class="col-xl-8">
            <div class="card shadow-sm border-0">
                <div class="card-body pt-3">
                    @php
                        $activeTab = session('active_profile_tab');
                        if (!$activeTab) {
                            if ($errors->has('password')) {
                                $activeTab = 'password';
                            } elseif ($errors->any()) {
                                $activeTab = 'edit';
                            } else {
                                $activeTab = request('tab', 'overview');
                            }
                        }
                    @endphp
                    <!-- Bordered Tabs -->
                    <ul class="nav nav-tabs nav-tabs-bordered" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $activeTab === 'overview' ? 'active' : '' }} fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="tab" data-bs-target="#profile-overview" role="tab">
                                <i class="bi bi-person-lines-fill"></i><span>Ringkasan Profil</span>
                            </button>
                        </li>

                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $activeTab === 'edit' ? 'active' : '' }} fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="tab" data-bs-target="#profile-edit" role="tab">
                                <i class="bi bi-pencil-square"></i><span>Edit Profil</span>
                            </button>
                        </li>

                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $activeTab === 'password' ? 'active' : '' }} fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="tab" data-bs-target="#profile-password" role="tab">
                                <i class="bi bi-shield-lock"></i><span>Keamanan &amp; Password</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content pt-4">

                        <!-- Tab 1: Ringkasan Profil -->
                        <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }} profile-overview" id="profile-overview" role="tabpanel">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="card-title fw-bold text-success mb-0 p-0" style="color: #046B26 !important;">Informasi Kepegawaian</h6>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold px-3 py-1 rounded-2" style="border-color: #046B26; color: #046B26; font-size: 0.78rem;" onclick="document.querySelector('[data-bs-target=\'#profile-edit\']').click();">
                                    <i class="bi bi-pencil-square me-1"></i>Edit Profil
                                </button>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">Nama Lengkap</div>
                                <div class="col-lg-8 col-md-8 fw-bold text-dark">{{ $user->name }}</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">Username Login</div>
                                <div class="col-lg-8 col-md-8 font-monospace text-dark">{{ $user->username ?: '-' }}</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">Email Resmi</div>
                                <div class="col-lg-8 col-md-8 text-dark">{{ $user->email }}</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">Nomor WhatsApp</div>
                                <div class="col-lg-8 col-md-8 text-dark">{{ $user->nomor_wa ?: '-' }}</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">Role Sistem</div>
                                <div class="col-lg-8 col-md-8 d-flex flex-wrap gap-1">
                                    @foreach($pRoles as $r)
                                        <span class="badge bg-secondary text-uppercase">{{ $r }}</span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">NUP</div>
                                <div class="col-lg-8 col-md-8 text-dark">{{ $user->nidn ?: '-' }}</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">Unit / Divisi</div>
                                <div class="col-lg-8 col-md-8 text-dark">{{ $user->unit ?: '-' }}</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-lg-4 col-md-4 text-muted fw-semibold">Jabatan Pokok</div>
                                <div class="col-lg-8 col-md-8 text-dark">{{ $user->jabatan ?: '-' }}</div>
                            </div>

                            <hr class="my-4">

                            <h6 class="card-title fw-bold text-success mb-3" style="color: #046B26 !important;">Jabatan Kepanitiaan</h6>

                            @php
                                $daftarKepanitiaan = $user->daftar_jabatan_kepanitiaan;
                            @endphp

                            @if(!empty($daftarKepanitiaan) && count($daftarKepanitiaan) > 0)
                                <div class="d-flex flex-column gap-2 mb-3">
                                    @foreach($daftarKepanitiaan as $kp)
                                        <div class="d-flex align-items-center justify-content-between p-2.5 px-3 rounded-3 border bg-light">
                                            <span class="fw-semibold text-dark"><i class="bi bi-bookmark-fill text-success me-2"></i>{{ $kp['nama'] }}</span>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5" style="font-size: 0.82rem;">{{ $kp['jabatan'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-muted small py-2"><i class="bi bi-dash-circle me-1"></i>Tidak ada jabatan kepanitiaan yang terdaftar.</div>
                            @endif
                        </div>

                        <!-- Tab 2: Edit Profil Form -->
                        <div class="tab-pane fade {{ $activeTab === 'edit' ? 'show active' : '' }} profile-edit pt-2" id="profile-edit" role="tabpanel">
                            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')

                                <!-- Foto Profil Section -->
                                <div class="row mb-4 align-items-center">
                                    <label class="col-md-4 col-lg-3 col-form-label fw-semibold">Foto Profil</label>
                                    <div class="col-md-8 col-lg-9">
                                        <div class="d-flex align-items-center gap-3 flex-wrap">
                                            <div class="position-relative">
                                                <img id="avatarPreview" src="{{ $user->avatar_url }}" alt="Preview Foto" class="rounded-circle shadow-sm" style="width: 85px; height: 85px; object-fit: cover; border: 2px solid #046B26;">
                                            </div>
                                            <div class="d-flex flex-column gap-1 flex-grow-1">
                                                <div class="input-group input-group-sm">
                                                    <input type="file" name="foto" id="fotoInput" class="form-control @error('foto') is-invalid @enderror" accept="image/jpeg,image/png,image/jpg,image/webp,image/gif">
                                                </div>
                                                <small class="text-muted" style="font-size: 0.78rem;">
                                                    <i class="bi bi-info-circle me-1"></i>Format: JPG, PNG, WEBP, GIF. Maksimal 2MB.
                                                </small>
                                                @if($user->foto)
                                                    <div class="form-check mt-1">
                                                        <input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="hapusFotoCheck">
                                                        <label class="form-check-label text-danger small fw-semibold" for="hapusFotoCheck" style="cursor: pointer;">
                                                            <i class="bi bi-trash me-1"></i> Hapus foto kustom (kembali ke avatar inisial)
                                                        </label>
                                                    </div>
                                                @endif
                                                @error('foto')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="name" class="col-md-4 col-lg-3 col-form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                    <div class="col-md-8 col-lg-9">
                                        <input name="name" type="text" class="form-control @error('name') is-invalid @enderror" id="name" value="{{ old('name', $user->name) }}" required>
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="username" class="col-md-4 col-lg-3 col-form-label fw-semibold">Username <span class="text-danger">*</span></label>
                                    <div class="col-md-8 col-lg-9">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light text-muted">@</span>
                                            <input name="username" type="text" class="form-control font-monospace @error('username') is-invalid @enderror" id="username" value="{{ old('username', $user->username) }}" placeholder="contoh: andiakbar" required>
                                            @error('username')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <small class="text-muted" style="font-size: 0.76rem;">Dipakai untuk login (huruf kecil, angka, titik, garis bawah, tanpa spasi).</small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="email" class="col-md-4 col-lg-3 col-form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                    <div class="col-md-8 col-lg-9">
                                        <input name="email" type="email" class="form-control @error('email') is-invalid @enderror" id="email" value="{{ old('email', $user->email) }}" required>
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="nomor_wa" class="col-md-4 col-lg-3 col-form-label fw-semibold">Nomor WhatsApp</label>
                                    <div class="col-md-8 col-lg-9">
                                        <input name="nomor_wa" type="tel" class="form-control @error('nomor_wa') is-invalid @enderror" id="nomor_wa" value="{{ old('nomor_wa', $user->nomor_wa) }}" placeholder="Contoh: +6281234567890">
                                        @error('nomor_wa')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="nidn" class="col-md-4 col-lg-3 col-form-label fw-semibold">NUP</label>
                                    <div class="col-md-8 col-lg-9">
                                        <input name="nidn" type="text" class="form-control @error('nidn') is-invalid @enderror" id="nidn" value="{{ old('nidn', $user->nidn) }}" placeholder="Nomor Urut Pegawai / Pendidik">
                                        @error('nidn')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="unit" class="col-md-4 col-lg-3 col-form-label fw-semibold">Unit / Divisi</label>
                                    <div class="col-md-8 col-lg-9">
                                        <input name="unit" type="text" class="form-control @error('unit') is-invalid @enderror" id="unit" value="{{ old('unit', $user->unit) }}" placeholder="Contoh: BAAK, REKTORAT, LPTI">
                                        @error('unit')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="jabatan" class="col-md-4 col-lg-3 col-form-label fw-semibold">Jabatan Pokok</label>
                                    <div class="col-md-8 col-lg-9">
                                        <input name="jabatan" type="text" class="form-control @error('jabatan') is-invalid @enderror" id="jabatan" value="{{ old('jabatan', $user->jabatan) }}" placeholder="Contoh: Staff Programmer, Dosen, Kepala Biro">
                                        @error('jabatan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <hr class="my-4">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="fw-bold text-success mb-0" style="color: #046B26 !important;">Jabatan Kepanitiaan (Dinamis / Nullable)</h6>
                                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="btn-add-profile-kepanitiaan">
                                        <i class="bi bi-plus-circle me-1"></i> Tambah Kepanitiaan
                                    </button>
                                </div>

                                <div id="profile-kepanitiaan-container" class="d-flex flex-column gap-2 mb-3">
                                    @php
                                        $profileItems = old('jabatan_kepanitiaan', $user->daftar_jabatan_kepanitiaan ?? []);
                                    @endphp
                                    @if(!empty($profileItems) && is_array($profileItems))
                                        @foreach($profileItems as $idx => $item)
                                            <div class="profile-kepanitiaan-row row g-2 align-items-center bg-light p-2 rounded-3 border">
                                                <div class="col-md-6">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white"><i class="bi bi-bookmark"></i></span>
                                                        <input type="text" name="jabatan_kepanitiaan[{{ $idx }}][nama]" class="form-control" value="{{ $item['nama'] ?? '' }}" placeholder="Nama Kepanitiaan">
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white"><i class="bi bi-person-badge"></i></span>
                                                        <input type="text" name="jabatan_kepanitiaan[{{ $idx }}][jabatan]" class="form-control" value="{{ $item['jabatan'] ?? '' }}" placeholder="Jabatan">
                                                    </div>
                                                </div>
                                                <div class="col-md-1 text-center">
                                                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-profile-kepanitiaan rounded-pill px-2 py-1" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                                <div id="empty-profile-kepanitiaan-notice" class="text-center py-2 text-muted small border border-dashed rounded-3 bg-light mb-3 {{ !empty($profileItems) ? 'd-none' : '' }}">
                                    Belum ada jabatan kepanitiaan. Klik <strong>Tambah Kepanitiaan</strong> jika ada.
                                </div>

                                @if($user->isAdmin() || $user->isSuperAdmin())
                                <div class="row mb-3">
                                    <label for="roles" class="col-md-4 col-lg-3 col-form-label fw-semibold">Role Akses</label>
                                    <div class="col-md-8 col-lg-9">
                                        <input name="roles" type="text" class="form-control" id="roles" value="{{ old('roles', $user->roles) }}">
                                    </div>
                                </div>
                                @endif

                                <div class="text-end mt-4">
                                    <button type="submit" class="btn btn-success px-4 text-white fw-bold" style="background-color: #046B26; border-color: #046B26;">
                                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Tab 3: Keamanan & Password -->
                        <div class="tab-pane fade {{ $activeTab === 'password' ? 'show active' : '' }} pt-2" id="profile-password" role="tabpanel">
                            <h6 class="card-title fw-bold mb-3" style="color: #046B26 !important;">Ganti Password Akun</h6>

                            <form action="{{ route('profile.password.update') }}" method="POST" class="mb-4">
                                @csrf
                                @method('PUT')

                                <div class="row mb-3">
                                    <label for="new_password" class="col-md-4 col-lg-3 col-form-label fw-semibold">Password Baru <span class="text-danger">*</span></label>
                                    <div class="col-md-8 col-lg-9">
                                        <div class="input-group">
                                            <input name="password" type="password" class="form-control @error('password') is-invalid @enderror" id="new_password" minlength="6" placeholder="Minimal 6 karakter" required>
                                            <button type="button" class="btn btn-outline-secondary btn-toggle-pw" data-target="new_password" title="Tampilkan / Sembunyikan">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            @error('password')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="new_password_confirmation" class="col-md-4 col-lg-3 col-form-label fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                                    <div class="col-md-8 col-lg-9">
                                        <div class="input-group">
                                            <input name="password_confirmation" type="password" class="form-control" id="new_password_confirmation" minlength="6" placeholder="Ulangi password baru" required>
                                            <button type="button" class="btn btn-outline-secondary btn-toggle-pw" data-target="new_password_confirmation" title="Tampilkan / Sembunyikan">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end mt-3">
                                    <button type="submit" class="btn btn-success px-4 text-white fw-bold" style="background-color: #046B26; border-color: #046B26;">
                                        <i class="bi bi-key me-1"></i> Simpan Password Baru
                                    </button>
                                </div>
                            </form>

                            <hr class="my-4">

                            <div class="p-3 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background-color: #FEF9C3; border: 1px solid #fde047;">
                                <div>
                                    <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                                        <i class="bi bi-arrow-counterclockwise me-1" style="color: #b45309;"></i>Reset Password ke Default
                                    </div>
                                    <div class="small text-dark opacity-75">
                                        Mengembalikan password akun Anda ke password standar sistem (<code>password123</code>). Segera ganti kembali setelah selesai.
                                    </div>
                                </div>
                                <form action="{{ route('profile.password.reset') }}" method="POST" id="formResetProfilePassword" class="m-0">
                                    @csrf
                                    <button type="button" id="btnResetProfilePassword" class="btn btn-sm btn-warning fw-semibold px-3 py-2 text-dark border" style="background-color: #FED802; border-color: #e5c100 !important;">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Password
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div><!-- End Bordered Tabs -->
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        let pKepanitiaanIdx = $('#profile-kepanitiaan-container .profile-kepanitiaan-row').length;

        $('#btn-add-profile-kepanitiaan').on('click', function() {
            $('#empty-profile-kepanitiaan-notice').addClass('d-none');
            const rowHtml = `
                <div class="profile-kepanitiaan-row row g-2 align-items-center bg-light p-2 rounded-3 border">
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-bookmark"></i></span>
                            <input type="text" name="jabatan_kepanitiaan[${pKepanitiaanIdx}][nama]" class="form-control" placeholder="Nama Kepanitiaan">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-person-badge"></i></span>
                            <input type="text" name="jabatan_kepanitiaan[${pKepanitiaanIdx}][jabatan]" class="form-control" placeholder="Jabatan">
                        </div>
                    </div>
                    <div class="col-md-1 text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-profile-kepanitiaan rounded-pill px-2 py-1" title="Hapus">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            $('#profile-kepanitiaan-container').append(rowHtml);
            pKepanitiaanIdx++;
        });

        $(document).on('click', '.btn-remove-profile-kepanitiaan', function() {
            $(this).closest('.profile-kepanitiaan-row').remove();
            if ($('#profile-kepanitiaan-container .profile-kepanitiaan-row').length === 0) {
                $('#empty-profile-kepanitiaan-notice').removeClass('d-none');
            }
        });

        // Live preview foto profil baru
        $('#fotoInput').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    $('#avatarPreview').attr('src', evt.target.result);
                };
                reader.readAsDataURL(file);
            }
        });

        // Quick upload foto profil langsung dari avatar kartu kiri
        $('#quickAvatarInput').on('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran foto maksimal 2MB.');
                this.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function(evt) {
                $('#cardAvatarPreview').attr('src', evt.target.result);
            };
            reader.readAsDataURL(file);
            document.getElementById('formQuickAvatarUpload').submit();
        });

        // Show / Hide password toggle
        $(document).on('click', '.btn-toggle-pw', function() {
            const targetId = $(this).data('target');
            const input = document.getElementById(targetId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            $(this).find('i').toggleClass('bi-eye bi-eye-slash');
        });

        // Konfirmasi Reset Password ke Default
        $('#btnResetProfilePassword').on('click', function() {
            const form = document.getElementById('formResetProfilePassword');
            if (!form) return;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Reset Password ke Default?',
                    text: 'Password akun Anda akan dikembalikan ke "password123". Lanjutkan?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#046B26',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Reset Password',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else if (confirm('Reset password akun Anda ke "password123"?')) {
                form.submit();
            }
        });
    });
</script>
@endpush
