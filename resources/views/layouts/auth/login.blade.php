<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <title>Masuk SIM KINERJA - Universitas Ibnu Sina</title>
    <meta content="Sistem Informasi Manajemen Kinerja Terpadu Universitas Ibnu Sina" name="description">

    <!-- Favicons -->
    <link href="{{ asset('assets/img/logouis.png') }}" rel="icon">
    <link href="{{ asset('assets/img/logouis.png') }}" rel="apple-touch-icon">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Vendor CSS Files -->
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">

    <style>
        :root {
            --uis-green: #046B26;
            --uis-green-dark: #03541e;
            --uis-green-soft: #E8F5EC;
            --uis-gold: #FED802;
            --uis-ink: #0f172a;
            --uis-muted: #64748b;
            --uis-border: #e2e8f0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f3f7f4;
            color: var(--uis-ink);
            overflow-x: hidden;
        }

        /* Architectural UIS Background Canvas (Split Accent Bands) */
        .login-canvas {
            min-height: 100vh;
            width: 100%;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px 28px;
            background:
                linear-gradient(128deg, rgba(4, 107, 38, 0.08) 0%, rgba(4, 107, 38, 0.02) 44%, #f7faf8 44.2%, #ffffff 100%);
            overflow: hidden;
        }

        /* Crisp diagonal brand ribbon on top-left & bottom-right (echoing reference energy without clutter) */
        .login-canvas::before {
            content: '';
            position: fixed;
            top: -110px;
            left: -90px;
            width: 340px;
            height: 220px;
            background: linear-gradient(135deg, #046B26 0%, #0a8a34 100%);
            transform: rotate(-28deg);
            border-bottom: 6px solid var(--uis-gold);
            pointer-events: none;
            z-index: 0;
            opacity: 0.92;
        }

        .login-canvas::after {
            content: '';
            position: fixed;
            bottom: -120px;
            right: -100px;
            width: 340px;
            height: 210px;
            background: linear-gradient(135deg, #046B26 0%, #034a1a 100%);
            transform: rotate(-28deg);
            border-top: 6px solid var(--uis-gold);
            pointer-events: none;
            z-index: 0;
            opacity: 0.92;
        }

        .login-topbar,
        .login-stage,
        .login-footer {
            position: relative;
            z-index: 2;
        }

        /* Main Split Grid */
        .login-stage {
            width: 100%;
            max-width: 1040px;
            margin: auto;
            display: grid;
            grid-template-columns: minmax(320px, 430px) minmax(340px, 450px);
            align-items: center;
            justify-content: center;
            gap: 48px;
            padding: 12px 0;
        }

        /* Left Column: UIS Leadership Portrait Showcase */
        .leader-showcase {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }

        .leader-frame {
            position: relative;
            width: 100%;
            max-width: 380px;
            aspect-ratio: 2 / 3;
            max-height: 73vh;
            border-radius: 24px;
            overflow: hidden;
            background-color: #ffffff;
            border: 3px solid #ffffff;
            box-shadow: 0 22px 48px rgba(4, 107, 38, 0.16), 0 4px 14px rgba(15, 23, 42, 0.08);
        }

        .leader-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            transform: scale(1.02);
            transition: opacity 0.65s ease, transform 0.65s ease;
            pointer-events: none;
        }

        .leader-slide.is-active {
            opacity: 1;
            transform: scale(1);
            pointer-events: auto;
        }

        .leader-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
            display: block;
        }

        /* Subtle Prev / Next arrows on portrait frame */
        .leader-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 5;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.75);
            background: rgba(15, 23, 42, 0.36);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            backdrop-filter: blur(6px);
            transition: all 0.2s ease;
            opacity: 0.75;
        }

        .leader-frame:hover .leader-nav-btn {
            opacity: 1;
        }

        .leader-nav-btn:hover {
            background: var(--uis-green);
            border-color: var(--uis-gold);
            color: #ffffff;
        }

        .leader-nav-prev { left: 10px; }
        .leader-nav-next { right: 10px; }

        /* Interactive Leader Selector Pills underneath portrait */
        .leader-dots {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 14px;
            max-width: 400px;
        }

        .leader-pill-btn {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            font-size: 0.71rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 99px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .leader-pill-btn:hover {
            border-color: var(--uis-green);
            color: var(--uis-green);
        }

        .leader-pill-btn.is-active {
            background-color: var(--uis-green);
            border-color: var(--uis-green);
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(4, 107, 38, 0.24);
        }

        /* Right Column: Clean Elevated Login Card */
        .login-card {
            width: 100%;
            background: #ffffff;
            border: 1px solid var(--uis-border);
            border-radius: 26px;
            padding: 36px 36px 32px 36px;
            box-shadow: 0 22px 54px rgba(15, 23, 42, 0.08), 0 4px 14px rgba(4, 107, 38, 0.05);
            position: relative;
        }

        .login-logo-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 14px;
        }

        .login-logo-img {
            height: 60px;
            width: auto;
            object-fit: contain;
        }

        .login-heading {
            text-align: center;
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--uis-ink);
            letter-spacing: -0.025em;
            margin-bottom: 4px;
        }

        .login-subheading {
            text-align: center;
            font-size: 0.85rem;
            color: var(--uis-muted);
            margin-bottom: 24px;
        }

        /* Pill-style Icon Input Group (Matching Reference) */
        .input-pill-group {
            position: relative;
            margin-bottom: 14px;
        }

        .input-pill-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 1rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .input-pill-control {
            width: 100%;
            height: 48px;
            padding: 0 44px 0 44px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background-color: #f8fafc;
            font-size: 0.89rem;
            font-weight: 500;
            color: var(--uis-ink);
            outline: none;
            transition: all 0.2s ease;
        }

        .input-pill-control::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .input-pill-control:focus {
            background-color: #ffffff;
            border-color: var(--uis-green);
            box-shadow: 0 0 0 4px rgba(4, 107, 38, 0.10);
        }

        .input-pill-group:focus-within .input-pill-icon {
            color: var(--uis-green);
        }

        .input-pill-control.is-invalid {
            border-color: #dc2626;
            background-color: #fef2f2;
        }

        .password-toggle-btn {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            font-size: 1.08rem;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s ease;
        }

        .password-toggle-btn:hover {
            color: var(--uis-green);
        }

        /* Remember & Forgot Row */
        .login-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 6px 2px 20px 2px;
            font-size: 0.82rem;
        }

        .custom-checkbox {
            width: 16px;
            height: 16px;
            accent-color: var(--uis-green);
            cursor: pointer;
            border-radius: 4px;
        }

        .forgot-link {
            color: var(--uis-green);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .forgot-link:hover {
            color: var(--uis-green-dark);
            text-decoration: underline;
        }

        /* Pill Primary CTA Button (UIS Green) */
        .btn-login-uis {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 999px;
            background: linear-gradient(135deg, #046B26 0%, #068430 100%);
            color: #ffffff;
            font-size: 0.94rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 24px rgba(4, 107, 38, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .btn-login-uis:hover {
            background: linear-gradient(135deg, #03581f 0%, #046B26 100%);
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(4, 107, 38, 0.34);
            color: #ffffff;
        }

        .btn-login-uis:active {
            transform: translateY(0);
        }

        .btn-login-uis i {
            transition: transform 0.2s ease;
        }

        .btn-login-uis:hover i {
            transform: translateX(3px);
        }

        .login-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0 16px 0;
            color: #94a3b8;
            font-size: 0.76rem;
        }

        .login-divider::before,
        .login-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background-color: #e2e8f0;
        }

        .register-link {
            color: var(--uis-green);
            font-weight: 700;
            text-decoration: none;
        }

        .register-link:hover {
            color: var(--uis-green-dark);
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 991.98px) {
            .login-canvas {
                padding: 18px 16px;
            }
            .login-stage {
                grid-template-columns: 1fr;
                gap: 24px;
                max-width: 460px;
            }
            .leader-frame {
                max-width: 300px;
                max-height: 460px;
            }
            .login-card {
                padding: 28px 24px;
                border-radius: 22px;
            }
            .login-canvas::before,
            .login-canvas::after {
                width: 220px;
                height: 140px;
            }
        }

        @media (max-width: 575.98px) {
            .leader-frame {
                max-width: 250px;
                max-height: 380px;
            }
            .login-heading {
                font-size: 1.42rem;
            }
            .login-card {
                padding: 24px 18px;
            }
        }
    </style>
</head>

<body>
    @include('sweetalert::alert')

    @php
        $pimpinanSlides = [
            [
                'img' => asset('images/pimpinan/rektor.jpg'),
                'short' => 'Rektor',
                'alt' => 'Rektor Universitas Ibnu Sina - Assoc.Prof. Dr.Ir. Larisang, MT., IPU.',
            ],
            [
                'img' => asset('images/pimpinan/wr1.jpg'),
                'short' => 'WR I',
                'alt' => 'Wakil Rektor I Universitas Ibnu Sina - Dr. Fitri Sari Dewi, SKM., M.KKK.',
            ],
            [
                'img' => asset('images/pimpinan/wr2.jpg'),
                'short' => 'WR II',
                'alt' => 'Wakil Rektor II Universitas Ibnu Sina - Dr. Andi Auliya Ramadhany, SE., M.Ak.',
            ],
            [
                'img' => asset('images/pimpinan/wr3.jpg'),
                'short' => 'WR III',
                'alt' => 'Wakil Rektor III Universitas Ibnu Sina - Dr. Sumardin, SE., M.Si.',
            ],
            [
                'img' => asset('images/pimpinan/dekan-fst.jpg'),
                'short' => 'Dekan FST',
                'alt' => 'Dekan Fakultas Sains dan Teknologi Universitas Ibnu Sina - Ir. Sanusi, ST., M.Eng., Ph.D., IPM.',
            ],
        ];
    @endphp

    <div class="login-canvas">
        <!-- Top Info Bar -->
        <div class="login-topbar d-flex justify-content-between align-items-center">
            <span class="small fw-semibold d-none d-md-inline-flex align-items-center gap-1.5" style="color: #034a1a;">
                <i class="bi bi-shield-check"></i> Portal Resmi Universitas Ibnu Sina Batam
            </span>
            <span class="small text-muted ms-auto d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-calendar3"></i> {{ now()->translatedFormat('d M Y') }}
            </span>
        </div>

        <!-- Main Split Stage -->
        <main class="login-stage">
            <!-- LEFT: Official UIS Leadership Portrait Carousel (Rektor -> WR I -> WR II -> WR III -> Dekan) -->
            <section class="leader-showcase" aria-label="Pimpinan Universitas Ibnu Sina">
                <div class="leader-frame" id="leaderFrame">
                    @foreach($pimpinanSlides as $idx => $slide)
                        <div class="leader-slide {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}">
                            <img src="{{ $slide['img'] }}" alt="{{ $slide['alt'] }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                        </div>
                    @endforeach

                    <button type="button" class="leader-nav-btn leader-nav-prev" id="btnLeaderPrev" aria-label="Pimpinan sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button type="button" class="leader-nav-btn leader-nav-next" id="btnLeaderNext" aria-label="Pimpinan berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>

                <div class="leader-dots" role="tablist" aria-label="Pilih foto pimpinan">
                    @foreach($pimpinanSlides as $idx => $slide)
                        <button type="button"
                                class="leader-pill-btn {{ $idx === 0 ? 'is-active' : '' }}"
                                data-slide-target="{{ $idx }}"
                                aria-selected="{{ $idx === 0 ? 'true' : 'false' }}">
                            {{ $slide['short'] }}
                        </button>
                    @endforeach
                </div>
            </section>

            <!-- RIGHT: Clean Modern Login Card -->
            <section class="login-card" aria-label="Formulir Masuk SIM Kinerja">
                <div class="login-logo-wrap">
                    <img src="{{ asset('assets/img/logouis.png') }}" alt="Logo Universitas Ibnu Sina" class="login-logo-img">
                </div>

                <h1 class="login-heading">Selamat Datang</h1>
                <p class="login-subheading">Masuk ke SIM Kinerja Universitas Ibnu Sina</p>

                <!-- Flash Alerts -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center py-2 px-3 mb-3 border-0 rounded-3"
                         style="background: #E8F5EC; color: #046B26;" role="alert">
                        <i class="bi bi-check-circle-fill me-2 fs-6"></i>
                        <div class="small">{{ session('success') }}</div>
                        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center py-2 px-3 mb-3 border-0 rounded-3"
                         style="background: #fef2f2; color: #991b1b;" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-6"></i>
                        <div class="small">{{ session('error') }}</div>
                        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->has('login_error'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center py-2 px-3 mb-3 border-0 rounded-3"
                         style="background: #fef2f2; color: #991b1b;" role="alert">
                        <i class="bi bi-exclamation-octagon-fill me-2 fs-6"></i>
                        <div class="small">{{ $errors->first('login_error') }}</div>
                        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Login Form -->
                <form action="{{ route('login.proses') }}" method="POST" class="needs-validation" novalidate>
                    @csrf

                    <!-- Username / Email / NUP -->
                    <div class="input-pill-group">
                        <i class="bi bi-envelope input-pill-icon"></i>
                        <input type="text"
                               name="username"
                               id="yourUsername"
                               class="input-pill-control @error('username') is-invalid @enderror"
                               value="{{ old('username') }}"
                               placeholder="Username, Email, atau NUP"
                               required
                               autocomplete="username"
                               autofocus>
                        @error('username')
                            <div class="text-danger small mt-1 ps-2" style="font-size: 0.76rem;">
                                <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div class="input-pill-group">
                        <i class="bi bi-lock input-pill-icon"></i>
                        <input type="password"
                               name="password"
                               id="yourPassword"
                               class="input-pill-control @error('password') is-invalid @enderror"
                               placeholder="Kata Sandi"
                               required
                               autocomplete="current-password">
                        <button class="password-toggle-btn" type="button" id="togglePassword"
                                title="Tampilkan / Sembunyikan Password" tabindex="-1">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                        @error('password')
                            <div class="text-danger small mt-1 ps-2" style="font-size: 0.76rem;">
                                <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="login-options-row">
                        <label for="remember" class="d-inline-flex align-items-center gap-2 text-secondary mb-0" style="cursor: pointer;">
                            <input type="checkbox" name="remember" id="remember" class="custom-checkbox">
                            <span>Ingat saya</span>
                        </label>
                        <a href="#" id="forgotPasswordLink" class="forgot-link">Lupa password?</a>
                    </div>

                    <!-- Submit CTA -->
                    <button class="btn-login-uis" type="submit">
                        <span>Masuk</span>
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <div class="login-divider">Akses Akun</div>

                <div class="text-center" style="font-size: 0.84rem; color: var(--uis-muted);">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="register-link ms-1">Daftar Akun</a>
                </div>
            </section>
        </main>

        <!-- Bottom University Copyright -->
        <footer class="login-footer d-flex justify-content-between align-items-center flex-wrap gap-2 small text-muted" style="font-size: 0.77rem;">
            <span>&copy; {{ date('Y') }} Universitas Ibnu Sina &bull; SIM Kinerja</span>
            <span>Batam, Kepulauan Riau</span>
        </footer>
    </div>

    <!-- Vendor JS Files -->
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Auto-rotating UIS Leadership Showcase (Rektor -> WR I -> WR II -> WR III -> Dekan)
            const slides = Array.from(document.querySelectorAll('.leader-slide'));
            const pills = Array.from(document.querySelectorAll('.leader-pill-btn'));
            const frame = document.getElementById('leaderFrame');
            let currentIdx = 0;
            let slideTimer = null;

            function showSlide(index) {
                if (!slides.length) return;
                currentIdx = (index + slides.length) % slides.length;
                slides.forEach((el, i) => el.classList.toggle('is-active', i === currentIdx));
                pills.forEach((btn, i) => {
                    btn.classList.toggle('is-active', i === currentIdx);
                    btn.setAttribute('aria-selected', i === currentIdx ? 'true' : 'false');
                });
            }

            function startAutoSlide() {
                stopAutoSlide();
                slideTimer = setInterval(() => showSlide(currentIdx + 1), 4500);
            }

            function stopAutoSlide() {
                if (slideTimer) {
                    clearInterval(slideTimer);
                    slideTimer = null;
                }
            }

            document.getElementById('btnLeaderPrev')?.addEventListener('click', () => {
                showSlide(currentIdx - 1);
                startAutoSlide();
            });

            document.getElementById('btnLeaderNext')?.addEventListener('click', () => {
                showSlide(currentIdx + 1);
                startAutoSlide();
            });

            pills.forEach(btn => {
                btn.addEventListener('click', () => {
                    const target = parseInt(btn.getAttribute('data-slide-target') || '0', 10);
                    showSlide(target);
                    startAutoSlide();
                });
            });

            if (frame) {
                frame.addEventListener('mouseenter', stopAutoSlide);
                frame.addEventListener('mouseleave', startAutoSlide);
            }

            startAutoSlide();

            // 2. Password Visibility Toggle
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('yourPassword');
            const icon = document.getElementById('togglePasswordIcon');

            if (toggleBtn && passwordInput && icon) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
                });
            }

            // 3. Forgot Password Info Modal
            document.getElementById('forgotPasswordLink')?.addEventListener('click', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Lupa Password?',
                    html: '<p class="text-muted small mb-3">Untuk reset password akun SIM KINERJA, silakan hubungi tim Administrator BAAK / LPTI Universitas Ibnu Sina.</p>' +
                        '<div class="p-3 bg-light rounded-3 text-start small border">' +
                        '<div class="mb-2"><strong><i class="bi bi-envelope-fill text-success me-2"></i>Email Layanan:</strong><br><span class="text-dark">lpti@uis.ac.id</span></div>' +
                        '<div><strong><i class="bi bi-building-fill text-success me-2"></i>Unit Pengelola:</strong><br><span class="text-dark">LPTI &amp; BAAK Universitas Ibnu Sina</span></div>' +
                        '</div>',
                    icon: 'info',
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#046B26',
                    customClass: {
                        popup: 'rounded-4'
                    }
                });
            });
        });
    </script>
</body>

</html>
