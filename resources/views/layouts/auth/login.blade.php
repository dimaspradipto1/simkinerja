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
            --uis-green-deep: #02491a;
            --uis-green-mid: #088a33;
            --uis-green-soft: #E8F5EC;
            --uis-gold: #FED802;
            --uis-gold-soft: #FEF9C3;
            --uis-ink: #0f172a;
            --uis-muted: #64748b;
            --uis-border: #e2e8f0;
            --orbit-size: 420px;
            --orbit-radius: 196px;
            --hero-size: 296px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f4f8f5;
            color: var(--uis-ink);
            overflow-x: hidden;
        }

        /* Full-Viewport Editorial Split Canvas */
        .login-canvas {
            min-height: 100vh;
            width: 100%;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px 36px;
            background:
                radial-gradient(circle at 24% 50%, rgba(4, 107, 38, 0.14) 0%, rgba(4, 107, 38, 0.04) 36%, transparent 62%),
                linear-gradient(120deg, #eef6f0 0%, #f8fbf9 52%, #ffffff 100%);
            overflow: hidden;
        }

        /* Subtle Architectural Accent Arc on Far Left (Inspired by Reference, Never Clashing with Text) */
        .canvas-arc-bg {
            position: fixed;
            left: -18vw;
            top: 50%;
            transform: translateY(-50%);
            width: 58vw;
            max-width: 780px;
            aspect-ratio: 1 / 1;
            border-radius: 50%;
            background: linear-gradient(145deg, #046B26 0%, #03541e 55%, #023b14 100%);
            box-shadow: inset -10px 0 40px rgba(0, 0, 0, 0.18), 0 0 0 10px rgba(254, 216, 2, 0.18);
            pointer-events: none;
            z-index: 0;
        }

        .login-topbar,
        .login-stage,
        .login-footer {
            position: relative;
            z-index: 2;
        }

        .topbar-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(4, 107, 38, 0.14);
            color: var(--uis-green-deep);
            font-size: 0.78rem;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
            backdrop-filter: blur(8px);
        }

        .topbar-date {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid var(--uis-border);
            color: var(--uis-muted);
            font-size: 0.77rem;
            font-weight: 600;
        }

        /* Main Split Stage */
        .login-stage {
            width: 100%;
            max-width: 1120px;
            margin: auto;
            display: grid;
            grid-template-columns: minmax(360px, 500px) minmax(360px, 440px);
            align-items: center;
            justify-content: space-between;
            gap: 44px;
            padding: 14px 0;
        }

        /* =========================================================
           LEFT: INTERACTIVE ROTATING CIRCULAR LEADERSHIP SHOWCASE
           ========================================================= */
        .orbit-showcase {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            user-select: none;
        }

        .orbit-stage {
            position: relative;
            width: var(--orbit-size);
            height: var(--orbit-size);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Outer Decorative Orbit Track (Rotates Smoothly) */
        .orbit-track {
            position: absolute;
            inset: 14px;
            border-radius: 50%;
            border: 1.5px dashed rgba(255, 255, 255, 0.38);
            pointer-events: none;
            animation: slowSpinTrack 48s linear infinite;
        }

        @keyframes slowSpinTrack {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Rotating Orbit Wheel holding the 5 Leader Thumbnails */
        .orbit-wheel {
            position: absolute;
            inset: 0;
            transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 4;
            pointer-events: none;
        }

        .orbit-node {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 60px;
            height: 60px;
            margin: -30px 0 0 -30px;
            border-radius: 50%;
            padding: 3px;
            background: #ffffff;
            border: 2px solid rgba(4, 107, 38, 0.25);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.22);
            cursor: pointer;
            pointer-events: auto;
            transition: box-shadow 0.3s ease, border-color 0.3s ease, background-color 0.3s ease;
        }

        .orbit-node-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            overflow: hidden;
            transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1);
            background-color: #046B26;
        }

        .orbit-node-inner img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 50% 24%;
            transform: scale(1.22);
            display: block;
        }

        .orbit-node:hover {
            border-color: var(--uis-gold);
            box-shadow: 0 10px 24px rgba(4, 107, 38, 0.35);
        }

        .orbit-node.is-active {
            border: 3px solid var(--uis-gold);
            background: var(--uis-gold);
            box-shadow: 0 0 0 5px rgba(254, 216, 2, 0.28), 0 12px 26px rgba(15, 23, 42, 0.32);
            z-index: 6;
        }

        /* Center Hero Circular Portrait + Animated SVG Progress Ring */
        .hero-circle-wrap {
            position: relative;
            width: var(--hero-size);
            height: var(--hero-size);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3;
            background: #ffffff;
            box-shadow: 0 24px 56px rgba(2, 59, 20, 0.36), 0 0 0 8px rgba(255, 255, 255, 0.16);
        }

        /* SVG Circular Timer Progress Ring */
        .hero-progress-svg {
            position: absolute;
            inset: -7px;
            width: calc(100% + 14px);
            height: calc(100% + 14px);
            transform: rotate(-90deg);
            pointer-events: none;
            z-index: 5;
        }

        .hero-progress-bg {
            fill: none;
            stroke: rgba(255, 255, 255, 0.28);
            stroke-width: 4;
        }

        .hero-progress-bar {
            fill: none;
            stroke: var(--uis-gold);
            stroke-width: 4.5;
            stroke-linecap: round;
            stroke-dasharray: 942;
            stroke-dashoffset: 942;
        }

        .hero-progress-bar.is-running {
            animation: circleProgress 5s linear forwards;
        }

        @keyframes circleProgress {
            from { stroke-dashoffset: 942; }
            to { stroke-dashoffset: 0; }
        }

        .hero-circle-viewport {
            position: relative;
            width: calc(100% - 10px);
            height: calc(100% - 10px);
            border-radius: 50%;
            overflow: hidden;
            background: radial-gradient(circle at 50% 30%, #0b8a36 0%, #034a1a 100%);
        }

        .hero-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            transform: scale(0.88) rotate(-10deg);
            transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1), transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }

        .hero-slide.is-active {
            opacity: 1;
            transform: scale(1) rotate(0deg);
            pointer-events: auto;
        }

        .hero-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 50% 21%;
            transform: scale(1.22);
            display: block;
        }

        /* Executive Nameplate Card Beneath the Rotating Circle */
        .leader-nameplate {
            margin-top: 18px;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(4, 107, 38, 0.14);
            border-radius: 18px;
            padding: 14px 22px;
            width: 100%;
            max-width: 410px;
            text-align: center;
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.10);
            backdrop-filter: blur(10px);
        }

        .leader-role-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 12px;
            border-radius: 999px;
            background-color: var(--uis-green-soft);
            color: var(--uis-green);
            font-size: 0.71rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 6px;
        }

        .leader-name-text {
            font-size: 1.02rem;
            font-weight: 800;
            color: var(--uis-ink);
            line-height: 1.3;
            min-height: 1.35em;
            transition: opacity 0.25s ease;
        }

        .leader-controls {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #eef2f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .leader-ctrl-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .leader-ctrl-btn:hover {
            border-color: var(--uis-green);
            background: var(--uis-green);
            color: #ffffff;
        }

        .leader-pill-list {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 5px;
        }

        .leader-pill-btn {
            border: none;
            background: #f1f5f9;
            color: #475569;
            font-size: 0.69rem;
            font-weight: 700;
            padding: 4px 9px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .leader-pill-btn:hover {
            background: #dcfce7;
            color: var(--uis-green);
        }

        .leader-pill-btn.is-active {
            background: var(--uis-green);
            color: #ffffff;
        }

        /* =========================================================
           RIGHT: ELEVATED MODERN LOGIN CARD (REFERENCE-MATCHED)
           ========================================================= */
        .login-card {
            width: 100%;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 28px;
            padding: 40px 38px 34px 38px;
            box-shadow: 0 26px 60px rgba(4, 107, 38, 0.10), 0 6px 18px rgba(15, 23, 42, 0.05);
            position: relative;
        }

        .login-logo-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 16px;
        }

        .login-logo-img {
            height: 62px;
            width: auto;
            object-fit: contain;
            margin-bottom: 8px;
        }

        .login-eyebrow {
            font-size: 0.70rem;
            font-weight: 800;
            letter-spacing: 0.10em;
            text-transform: uppercase;
            color: var(--uis-green);
        }

        .login-heading {
            text-align: center;
            font-size: 1.72rem;
            font-weight: 800;
            color: var(--uis-ink);
            letter-spacing: -0.025em;
            margin-bottom: 4px;
        }

        .login-subheading {
            text-align: center;
            font-size: 0.85rem;
            color: var(--uis-muted);
            margin-bottom: 26px;
        }

        /* Pill-Style Icon Input Fields */
        .input-pill-group {
            position: relative;
            margin-bottom: 14px;
        }

        .input-pill-icon {
            position: absolute;
            left: 17px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 1rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .input-pill-control {
            width: 100%;
            height: 50px;
            padding: 0 46px 0 46px;
            border-radius: 15px;
            border: 1.5px solid #e2e8f0;
            background-color: #f8fafc;
            font-size: 0.90rem;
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
            box-shadow: 0 0 0 4px rgba(4, 107, 38, 0.11);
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

        .login-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 8px 2px 22px 2px;
            font-size: 0.82rem;
        }

        .custom-checkbox {
            width: 16px;
            height: 16px;
            accent-color: var(--uis-green);
            cursor: pointer;
        }

        .forgot-link {
            color: var(--uis-green);
            font-weight: 700;
            text-decoration: none;
        }

        .forgot-link:hover {
            color: var(--uis-green-deep);
            text-decoration: underline;
        }

        /* Full-Width Pill Primary Button */
        .btn-login-uis {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 999px;
            background: linear-gradient(135deg, #046B26 0%, #078d33 100%);
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 12px 26px rgba(4, 107, 38, 0.30);
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .btn-login-uis:hover {
            background: linear-gradient(135deg, #03571f 0%, #046B26 100%);
            transform: translateY(-1px);
            box-shadow: 0 16px 32px rgba(4, 107, 38, 0.36);
            color: #ffffff;
        }

        .btn-login-uis:active {
            transform: translateY(0);
        }

        .btn-login-uis i {
            transition: transform 0.2s ease;
        }

        .btn-login-uis:hover i {
            transform: translateX(4px);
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
            color: var(--uis-green-deep);
            text-decoration: underline;
        }

        .footer-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid rgba(226, 232, 240, 0.8);
            color: var(--uis-muted);
            font-size: 0.76rem;
            font-weight: 500;
        }

        /* =========================================================
           RESPONSIVE BREAKPOINTS
           ========================================================= */
        @media (max-width: 1024px) {
            :root {
                --orbit-size: 370px;
                --orbit-radius: 170px;
                --hero-size: 256px;
            }
            .login-stage {
                grid-template-columns: minmax(320px, 420px) minmax(330px, 420px);
                gap: 28px;
            }
        }

        @media (max-width: 991.98px) {
            .login-canvas {
                padding: 18px 16px;
            }
            .canvas-arc-bg {
                left: 50%;
                top: -220px;
                transform: translateX(-50%);
                width: 130vw;
                max-width: 640px;
            }
            .login-stage {
                grid-template-columns: 1fr;
                max-width: 460px;
                gap: 24px;
            }
            :root {
                --orbit-size: 320px;
                --orbit-radius: 146px;
                --hero-size: 218px;
            }
            .orbit-node {
                width: 50px;
                height: 50px;
                margin: -25px 0 0 -25px;
            }
            .login-card {
                padding: 30px 24px 26px 24px;
                border-radius: 24px;
            }
        }

        @media (max-width: 575.98px) {
            :root {
                --orbit-size: 286px;
                --orbit-radius: 128px;
                --hero-size: 192px;
            }
            .orbit-node {
                width: 44px;
                height: 44px;
                margin: -22px 0 0 -22px;
            }
            .leader-nameplate {
                padding: 12px 14px;
            }
            .leader-name-text {
                font-size: 0.92rem;
            }
            .login-heading {
                font-size: 1.48rem;
            }
            .login-card {
                padding: 26px 18px 22px 18px;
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
                'role' => 'Rektor Universitas Ibnu Sina',
                'name' => 'Assoc.Prof. Dr.Ir. Larisang, MT., IPU.',
            ],
            [
                'img' => asset('images/pimpinan/wr1.jpg'),
                'short' => 'WR I',
                'role' => 'Wakil Rektor I',
                'name' => 'Dr. Fitri Sari Dewi, SKM., M.KKK.',
            ],
            [
                'img' => asset('images/pimpinan/wr2.jpg'),
                'short' => 'WR II',
                'role' => 'Wakil Rektor II',
                'name' => 'Dr. Andi Auliya Ramadhany, SE., M.Ak.',
            ],
            [
                'img' => asset('images/pimpinan/wr3.jpg'),
                'short' => 'WR III',
                'role' => 'Wakil Rektor III',
                'name' => 'Dr. Sumardin, SE., M.Si.',
            ],
            [
                'img' => asset('images/pimpinan/dekan-feb.jpg'),
                'short' => 'FEB',
                'role' => 'Dekan Fakultas Ekonomi dan Bisnis',
                'name' => 'Dr. Sabri, SE., MM.',
            ],
            [
                'img' => asset('images/pimpinan/dekan-fst.jpg'),
                'short' => 'FST',
                'role' => 'Dekan Fakultas Sains dan Teknologi',
                'name' => 'Ir. Sanusi, ST., M.Eng., Ph.D., IPM.',
            ],
            [
                'img' => asset('images/pimpinan/dekan-fikes.jpg'),
                'short' => 'FIKES',
                'role' => 'Dekan Fakultas Ilmu Kesehatan',
                'name' => 'Dr. Hengky Oktarizal, SKM., MKM.',
            ],
        ];
    @endphp

    <div class="login-canvas">
        <div class="canvas-arc-bg" aria-hidden="true"></div>

        <!-- Top Info Bar (Clean High-Contrast Pills) -->
        <header class="login-topbar d-flex justify-content-between align-items-center gap-2">
            <span class="topbar-badge d-none d-sm-inline-flex">
                <i class="bi bi-shield-check" style="color: #046B26;"></i>
                Portal Resmi Universitas Ibnu Sina Batam
            </span>
            <span class="topbar-date ms-auto">
                <i class="bi bi-calendar3"></i>
                {{ now()->translatedFormat('d M Y') }}
            </span>
        </header>

        <!-- Main Split Stage -->
        <main class="login-stage">
            <!-- LEFT: Interactive Rotating Circular Leadership Showcase -->
            <section class="orbit-showcase" id="orbitShowcase" aria-label="Pimpinan Universitas Ibnu Sina">
                <div class="orbit-stage">
                    <!-- Subtle dashed outer track -->
                    <div class="orbit-track" aria-hidden="true"></div>

                    <!-- Orbiting 5 Circular Leader Avatars -->
                    <div class="orbit-wheel" id="orbitWheel">
                        @foreach($pimpinanSlides as $idx => $slide)
                            <button type="button"
                                    class="orbit-node {{ $idx === 0 ? 'is-active' : '' }}"
                                    data-orbit-index="{{ $idx }}"
                                    title="{{ $slide['role'] }} - {{ $slide['name'] }}"
                                    aria-label="Lihat {{ $slide['role'] }}: {{ $slide['name'] }}">
                                <div class="orbit-node-inner">
                                    <img src="{{ $slide['img'] }}" alt="{{ $slide['name'] }}">
                                </div>
                            </button>
                        @endforeach
                    </div>

                    <!-- Center Circular Hero Portrait with Animated Gold Progress Ring -->
                    <div class="hero-circle-wrap">
                        <svg class="hero-progress-svg" viewBox="0 0 310 310" aria-hidden="true">
                            <circle class="hero-progress-bg" cx="155" cy="155" r="150"></circle>
                            <circle class="hero-progress-bar is-running" id="heroProgressBar" cx="155" cy="155" r="150"></circle>
                        </svg>

                        <div class="hero-circle-viewport">
                            @foreach($pimpinanSlides as $idx => $slide)
                                <div class="hero-slide {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}">
                                    <img src="{{ $slide['img'] }}" alt="{{ $slide['role'] }} - {{ $slide['name'] }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Executive Nameplate & Quick Controls -->
                <div class="leader-nameplate">
                    <div class="leader-role-pill" id="leaderRoleText">{{ $pimpinanSlides[0]['role'] }}</div>
                    <div class="leader-name-text" id="leaderNameText">{{ $pimpinanSlides[0]['name'] }}</div>

                    <div class="leader-controls">
                        <button type="button" class="leader-ctrl-btn" id="btnLeaderPrev" aria-label="Pimpinan sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>

                        <div class="leader-pill-list" role="tablist" aria-label="Pilih pimpinan">
                            @foreach($pimpinanSlides as $idx => $slide)
                                <button type="button"
                                        class="leader-pill-btn {{ $idx === 0 ? 'is-active' : '' }}"
                                        data-slide-target="{{ $idx }}"
                                        aria-selected="{{ $idx === 0 ? 'true' : 'false' }}">
                                    {{ $slide['short'] }}
                                </button>
                            @endforeach
                        </div>

                        <button type="button" class="leader-ctrl-btn" id="btnLeaderNext" aria-label="Pimpinan berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </section>

            <!-- RIGHT: Clean Elevated Login Card -->
            <section class="login-card" aria-label="Formulir Masuk SIM Kinerja">
                <div class="login-logo-wrap">
                    <img src="{{ asset('assets/img/logouis.png') }}" alt="Logo Universitas Ibnu Sina" class="login-logo-img">
                    <span class="login-eyebrow">SIM Kinerja UIS</span>
                </div>

                <h1 class="login-heading">Selamat Datang</h1>
                <p class="login-subheading">Masuk untuk melanjutkan aktivitas kinerja Anda</p>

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

        <!-- Bottom University Copyright (Clean High-Contrast Chips) -->
        <footer class="login-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="footer-chip">&copy; {{ date('Y') }} Universitas Ibnu Sina &bull; SIM Kinerja</span>
            <span class="footer-chip">Batam, Kepulauan Riau</span>
        </footer>
    </div>

    <!-- Vendor JS Files -->
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Interactive Rotating Circular Orbital Showcase
            const leaders = @json($pimpinanSlides);
            const count = leaders.length;
            const stepDeg = 360 / count; // 72deg per leader
            const wheel = document.getElementById('orbitWheel');
            const nodes = Array.from(document.querySelectorAll('.orbit-node'));
            const slides = Array.from(document.querySelectorAll('.hero-slide'));
            const pills = Array.from(document.querySelectorAll('.leader-pill-btn'));
            const roleEl = document.getElementById('leaderRoleText');
            const nameEl = document.getElementById('leaderNameText');
            const progressBar = document.getElementById('heroProgressBar');
            const showcase = document.getElementById('orbitShowcase');

            let currentIdx = 0;
            let wheelRotation = 0; // terus bertambah agar berputar halus satu arah
            let autoTimer = null;

            function getOrbitRadius() {
                const val = getComputedStyle(document.documentElement).getPropertyValue('--orbit-radius').trim();
                return parseFloat(val) || 196;
            }

            function positionOrbitNodes() {
                const r = getOrbitRadius();
                nodes.forEach((node, i) => {
                    // Mulai dari posisi atas (-90deg)
                    const angleDeg = -90 + (i * stepDeg);
                    const rad = angleDeg * (Math.PI / 180);
                    const x = Math.cos(rad) * r;
                    const y = Math.sin(rad) * r;
                    node.style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px)`;
                });
            }

            function restartProgressRing() {
                if (!progressBar) return;
                progressBar.classList.remove('is-running');
                void progressBar.offsetWidth; // trigger reflow
                progressBar.classList.add('is-running');
            }

            function goToLeader(targetIndex, stepDelta = null) {
                const nextIdx = ((targetIndex % count) + count) % count;

                // Hitung jarak sudut terpendek agar roda berputar natural
                let delta = stepDelta;
                if (delta === null) {
                    delta = nextIdx - currentIdx;
                    if (delta > count / 2) delta -= count;
                    if (delta < -count / 2) delta += count;
                }

                wheelRotation -= delta * stepDeg;
                currentIdx = nextIdx;

                if (wheel) {
                    wheel.style.transform = `rotate(${wheelRotation}deg)`;
                }

                // Counter-rotate isi avatar agar foto pimpinan di orbit selalu tegak!
                nodes.forEach((node, i) => {
                    node.classList.toggle('is-active', i === currentIdx);
                    const inner = node.querySelector('.orbit-node-inner');
                    if (inner) {
                        inner.style.transform = `rotate(${-wheelRotation}deg)`;
                    }
                });

                slides.forEach((el, i) => el.classList.toggle('is-active', i === currentIdx));
                pills.forEach((btn, i) => {
                    btn.classList.toggle('is-active', i === currentIdx);
                    btn.setAttribute('aria-selected', i === currentIdx ? 'true' : 'false');
                });

                if (roleEl && nameEl && leaders[currentIdx]) {
                    roleEl.textContent = leaders[currentIdx].role;
                    nameEl.textContent = leaders[currentIdx].name;
                }

                restartProgressRing();
            }

            function startAutoRotate() {
                stopAutoRotate();
                restartProgressRing();
                autoTimer = setInterval(() => {
                    goToLeader(currentIdx + 1, 1);
                }, 5000);
            }

            function stopAutoRotate() {
                if (autoTimer) {
                    clearInterval(autoTimer);
                    autoTimer = null;
                }
                if (progressBar) {
                    progressBar.classList.remove('is-running');
                }
            }

            positionOrbitNodes();
            window.addEventListener('resize', positionOrbitNodes);

            nodes.forEach(node => {
                node.addEventListener('click', () => {
                    const idx = parseInt(node.getAttribute('data-orbit-index') || '0', 10);
                    goToLeader(idx);
                    startAutoRotate();
                });
            });

            pills.forEach(btn => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.getAttribute('data-slide-target') || '0', 10);
                    goToLeader(idx);
                    startAutoRotate();
                });
            });

            document.getElementById('btnLeaderPrev')?.addEventListener('click', () => {
                goToLeader(currentIdx - 1, -1);
                startAutoRotate();
            });

            document.getElementById('btnLeaderNext')?.addEventListener('click', () => {
                goToLeader(currentIdx + 1, 1);
                startAutoRotate();
            });

            if (showcase) {
                showcase.addEventListener('mouseenter', stopAutoRotate);
                showcase.addEventListener('mouseleave', startAutoRotate);
            }

            startAutoRotate();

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
