<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Modul | SIM KINERJA Universitas Ibnu Sina</title>
    <link href="{{ asset('assets/img/logouis.png') }}" rel="icon">
    <link href="{{ asset('assets/img/logouis.png') }}" rel="apple-touch-icon">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <style>
        :root {
            --uis-green: #046B26;
            --uis-green-dark: #15432D;
            --uis-green-soft: #ecfdf5;
            --uis-border: #e2e8f0;
            --uis-text: #0f172a;
            --uis-muted: #64748b;
        }
        * {
            box-sizing: border-box;
        }
        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 16px;
            color: var(--uis-text);
        }
        .portal-shell {
            width: 100%;
            max-width: 1040px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.12), 0 4px 16px rgba(15, 23, 42, 0.05);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.85);
        }
        .portal-header {
            background:
                repeating-linear-gradient(
                    -45deg,
                    rgba(255, 255, 255, 0.055) 0px,
                    rgba(255, 255, 255, 0.055) 14px,
                    transparent 14px,
                    transparent 28px
                ),
                #046B26;
            color: #ffffff;
            padding: 20px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .portal-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .portal-logo-wrap {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
            flex-shrink: 0;
        }
        .portal-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .portal-brand-title {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.3px;
            line-height: 1.15;
            margin: 0;
        }
        .portal-brand-sub {
            font-size: 0.82rem;
            color: rgba(255, 255, 255, 0.82);
            margin-top: 2px;
        }
        .portal-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-portal-top {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 9px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.18s ease;
            cursor: pointer;
        }
        .btn-portal-top:hover {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .portal-body {
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            min-height: 440px;
        }
        .portal-left {
            padding: 28px;
            background: #ffffff;
            border-right: 1px solid #eef2f6;
        }
        .portal-right {
            padding: 28px;
            background: #f8fafc;
        }
        .section-heading {
            font-size: 1rem;
            font-weight: 700;
            color: var(--uis-text);
            margin-bottom: 4px;
        }
        .section-sub {
            font-size: 0.82rem;
            color: var(--uis-muted);
            margin-bottom: 18px;
        }
        .module-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .module-card {
            position: relative;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 22px 14px 18px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 148px;
            width: 100%;
        }
        .module-card:hover:not(.is-disabled) {
            border-color: #86efac;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(4, 107, 38, 0.08);
        }
        .module-card.is-active {
            background: #f2fbf5;
            border-color: var(--uis-green);
            box-shadow: 0 0 0 3px rgba(4, 107, 38, 0.12);
        }
        .module-card.is-disabled {
            opacity: 0.52;
            cursor: not-allowed;
            background: #f8fafc;
        }
        .module-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            background: var(--uis-green);
            color: #ffffff;
        }
        .module-badge.inactive {
            background: #94a3b8;
        }
        .module-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
            margin-bottom: 12px;
        }
        .module-icon-kinerja {
            background: #e6f6ec;
            color: #046B26;
        }
        .module-icon-kepanitiaan {
            background: #fff4e5;
            color: #d97706;
        }
        .module-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--uis-text);
            margin-bottom: 3px;
        }
        .module-desc {
            font-size: 0.74rem;
            color: var(--uis-muted);
            line-height: 1.35;
        }
        .role-list {
            display: flex;
            flex-direction: column;
            gap: 11px;
            max-height: 390px;
            overflow-y: auto;
            padding-right: 4px;
        }
        .role-item-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: all 0.18s ease;
        }
        .role-item-card:hover {
            border-color: var(--uis-green);
            background: #f5fcf7;
            transform: translateX(3px);
            box-shadow: 0 6px 16px rgba(4, 107, 38, 0.08);
        }
        .role-item-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--uis-green);
            margin-bottom: 2px;
        }
        .role-item-sub {
            font-size: 0.78rem;
            color: var(--uis-muted);
            line-height: 1.35;
        }
        .role-item-chevron {
            color: #94a3b8;
            font-size: 1rem;
            flex-shrink: 0;
            transition: transform 0.18s ease, color 0.18s ease;
        }
        .role-item-card:hover .role-item-chevron {
            color: var(--uis-green);
            transform: translateX(3px);
        }
        .user-greeting-strip {
            margin-top: 20px;
            padding: 12px 14px;
            border-radius: 11px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-avatar-sm {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }
        @media (max-width: 820px) {
            .portal-body {
                grid-template-columns: 1fr;
            }
            .portal-left {
                border-right: none;
                border-bottom: 1px solid #eef2f6;
            }
        }
        @media (max-width: 480px) {
            .module-grid {
                grid-template-columns: 1fr;
            }
            .portal-header {
                padding: 18px 20px;
            }
            .portal-left, .portal-right {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="portal-shell">
        <!-- Header Bar -->
        <div class="portal-header">
            <div class="portal-brand">
                <div class="portal-logo-wrap">
                    <img src="{{ asset('assets/img/logouis.png') }}" alt="Logo Universitas Ibnu Sina">
                </div>
                <div>
                    <h1 class="portal-brand-title">SIM KINERJA</h1>
                    <div class="portal-brand-sub">Universitas Ibnu Sina Batam</div>
                </div>
            </div>

            <div class="portal-header-actions">
                <a href="{{ route('profile') }}" class="btn-portal-top">
                    <i class="bi bi-person-fill"></i>
                    <span>Halaman Profil</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn-portal-top">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Two-Column Body -->
        <div class="portal-body">
            <!-- Sisi Kiri: Daftar Modul -->
            <div class="portal-left d-flex flex-column">
                <div class="section-heading">Daftar Modul</div>
                <div class="section-sub">Pilih modul yang ingin Anda akses hari ini</div>

                <div class="module-grid">
                    <!-- Card 1: SIM Kinerja -->
                    <button type="button"
                            id="cardModulKinerja"
                            class="module-card {{ $defaultModule === 'simkinerja' ? 'is-active' : '' }} {{ !$canAccessKinerja ? 'is-disabled' : '' }}"
                            data-module="simkinerja"
                            {{ !$canAccessKinerja ? 'disabled' : '' }}>
                        <span class="module-badge {{ !$canAccessKinerja ? 'inactive' : '' }}">
                            {{ $canAccessKinerja ? 'Aktif' : 'Terkunci' }}
                        </span>
                        <div class="module-icon-box module-icon-kinerja">
                            <i class="bi bi-bar-chart-line-fill"></i>
                        </div>
                        <div class="module-title">SIM Kinerja</div>
                        <div class="module-desc">Dashboard, Rutinitas, Absensi &amp; Pemantauan</div>
                    </button>

                    <!-- Card 2: Kepanitiaan (Pilih modul untuk menampilkan Daftar Role di sisi kanan) -->
                    <button type="button"
                            id="cardModulKepanitiaan"
                            class="module-card {{ $defaultModule === 'kepanitiaan' ? 'is-active' : '' }} {{ !$canAccessKepanitiaan ? 'is-disabled' : '' }}"
                            data-module="kepanitiaan"
                            {{ !$canAccessKepanitiaan ? 'disabled' : '' }}>
                        <span class="module-badge {{ !$canAccessKepanitiaan ? 'inactive' : '' }}">
                            @if($canAccessKepanitiaan)
                                {{ $activeKepanitiaanSessions->count() > 0 ? $activeKepanitiaanSessions->count() . ' Aktif' : 'Aktif' }}
                            @else
                                Terkunci
                            @endif
                        </span>
                        <div class="module-icon-box module-icon-kepanitiaan">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <div class="module-title">Kepanitiaan</div>
                        <div class="module-desc">Dashboard Kepanitiaan, Absensi Barcode &amp; LPJ</div>
                    </button>

                    @php
                        $portalUser = auth()->user();
                        $externalUisApps = \App\Models\ModuleAccess::getActiveAppsForUser($portalUser);
                    @endphp
                    @foreach($externalUisApps as $extApp)
                        <button type="button"
                                class="module-card"
                                data-module="ext-{{ $extApp['code'] }}">
                            <span class="module-badge">
                                {{ !empty($extApp['sso_secret']) ? 'SSO' : 'Aktif' }}
                            </span>
                            <div class="module-icon-box" style="background: {{ $extApp['icon_bg'] ?? '#e6f6ec' }}; color: {{ $extApp['icon_color'] ?? '#046B26' }};">
                                <i class="bi {{ $extApp['icon'] ?? 'bi-box-arrow-up-right' }}"></i>
                            </div>
                            <div class="module-title">{{ $extApp['name'] }}</div>
                            <div class="module-desc">{{ $extApp['description'] }}</div>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Sisi Kanan: Panel Konten Sesuai Modul Terpilih -->
            <div class="portal-right">
                <!-- Panel 1: Daftar Role SIM Kinerja -->
                <div id="panelSimkinerja" class="portal-role-panel {{ $defaultModule === 'simkinerja' ? '' : 'd-none' }}" data-panel="simkinerja">
                    <div class="section-heading">Daftar Role</div>
                    <div class="section-sub">SIM Kinerja (Manajemen Kinerja Pegawai)</div>

                    <div class="role-list">
                        @foreach($kinerjaRoles as $roleItem)
                            <a href="{{ $roleItem['url'] }}" class="role-item-card">
                                <div>
                                    <div class="role-item-title">{{ $roleItem['title'] }}</div>
                                    <div class="role-item-sub">{{ $roleItem['subtitle'] }}</div>
                                </div>
                                <i class="bi bi-chevron-right role-item-chevron"></i>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Panel 2: Daftar Role Modul Kepanitiaan -->
                <div id="panelKepanitiaan" class="portal-role-panel {{ $defaultModule === 'kepanitiaan' ? '' : 'd-none' }}" data-panel="kepanitiaan">
                    <div class="section-heading">Daftar Role</div>
                    <div class="section-sub">Modul Kepanitiaan (SK, Absensi Barcode &amp; LPJ)</div>

                    <div class="role-list">
                        @foreach($kepanitiaanRoles as $roleItem)
                            <a href="{{ $roleItem['url'] }}" class="role-item-card">
                                <div>
                                    <div class="role-item-title">{{ $roleItem['title'] }}</div>
                                    <div class="role-item-sub">{{ $roleItem['subtitle'] }}</div>
                                </div>
                                <i class="bi bi-chevron-right role-item-chevron"></i>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Panel 3+: Daftar Role Modul Eksternal (MyBAAK, SIHUMAS, dll.) -->
                @foreach($externalUisApps as $extApp)
                    <div class="portal-role-panel d-none" data-panel="ext-{{ $extApp['code'] }}">
                        <div class="section-heading">Daftar Role</div>
                        <div class="section-sub">{{ $extApp['name'] }} ({{ $extApp['description'] }})</div>

                        <div class="role-list">
                            <a href="{{ route('sso.launch', $extApp['code']) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="role-item-card">
                                <div>
                                    <div class="role-item-title">
                                        {{ $portalUser?->jabatan ?: ucfirst((string) ($portalUser?->role ?? 'Pengguna')) }}
                                    </div>
                                    <div class="role-item-sub">
                                        {{ $portalUser?->unit ?: 'Universitas Ibnu Sina Batam' }}
                                        &bull; {{ !empty($extApp['sso_secret']) ? 'Masuk Otomatis (SSO)' : 'Buka Aplikasi' }}
                                    </div>
                                </div>
                                <i class="bi bi-box-arrow-up-right role-item-chevron"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cards = document.querySelectorAll('.module-card:not(.is-disabled)');
            const panels = document.querySelectorAll('.portal-role-panel');

            cards.forEach(function (card) {
                card.addEventListener('click', function () {
                    const mod = card.getAttribute('data-module');
                    cards.forEach(c => c.classList.remove('is-active'));
                    card.classList.add('is-active');

                    panels.forEach(function (panel) {
                        panel.classList.toggle('d-none', panel.getAttribute('data-panel') !== mod);
                    });
                });
            });
        });
    </script>
</body>
</html>
