<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Presensi — {{ $sesi->nama_sesi }}</title>
    <link href="{{ asset('assets/img/logouis.png') }}" rel="icon">
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0b2e1a 0%, #15432D 55%, #046B26 100%);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .qr-poster-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
            max-width: 780px;
            width: 100%;
            overflow: hidden;
        }
        .qr-poster-header {
            background: linear-gradient(135deg, #0f172a 0%, #15432D 100%);
            color: #ffffff;
            padding: 24px 32px;
        }
        .qr-box-wrapper {
            background: #ffffff;
            border: 3px solid #046B26;
            border-radius: 20px;
            padding: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 28px rgba(4, 107, 38, 0.14);
        }
        .clock-pill {
            font-variant-numeric: tabular-nums;
            letter-spacing: 1px;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .qr-poster-card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1;
            }
        }
    </style>
</head>
<body>
    @php
        $modeLabel = match($sesi->jenis_absen) {
            'datang_pulang' => '2 Kali Scan (Datang & Pulang)',
            'rapat' => '1 Kali Scan (Sekali Absen)',
            'pulang' => 'Absen Pulang',
            default => '1 Kali Scan (Sekali Absen)',
        };
    @endphp

    <div class="qr-poster-card">
        <div class="qr-poster-header d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('assets/img/logouis.png') }}" alt="Logo UIS" style="height: 52px; width: auto; background: #fff; padding: 4px; border-radius: 12px;">
                <div>
                    <div class="text-uppercase small fw-semibold" style="color: #86efac; letter-spacing: 0.8px; font-size: 0.74rem;">
                        Universitas Ibnu Sina &bull; SIM Kinerja
                    </div>
                    <h4 class="fw-bold mb-0 text-white">{{ $sesi->nama_sesi }}</h4>
                    <div class="small text-white-50 mt-0.5">
                        {{ $sesi->kepanitiaan?->uraian_tugas ?? 'Kepanitiaan' }}
                        @if($sesi->periode_label)
                            &bull; {{ $sesi->periode_label }}
                        @endif
                    </div>
                </div>
            </div>
            <div class="text-end">
                <div class="badge bg-white text-dark px-3 py-2 rounded-pill fw-bold fs-6 clock-pill" id="liveClockDisplay">--:--:-- WIB</div>
                <div class="small text-white-50 mt-1">
                    <i class="bi bi-calendar3 me-1"></i>{{ $sesi->tanggal ? \Carbon\Carbon::parse($sesi->tanggal)->translatedFormat('l, d F Y') : now()->translatedFormat('l, d F Y') }}
                </div>
            </div>
        </div>

        <div class="p-4 p-md-5 text-center">
            <div class="mb-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold" style="font-size: 0.86rem;">
                    <i class="bi bi-qr-code-scan me-1.5"></i>{{ $modeLabel }}
                </span>
                @if(!$sesi->is_active)
                    <span class="badge bg-danger text-white px-3 py-2 rounded-pill fw-bold ms-1" style="font-size: 0.86rem;">
                        <i class="bi bi-lock-fill me-1"></i>SESI DITUTUP
                    </span>
                @endif
            </div>

            <div class="qr-box-wrapper my-3">
                <div id="qrCodeCanvas"></div>
            </div>

            <p class="text-muted small mb-4">
                Arahkan kamera HP / pemindai QR di aplikasi <strong>SIM Kinerja</strong> ke barcode di atas.<br>
                @if($sesi->jenis_absen === 'datang_pulang')
                    Scan ke-1 otomatis mencatat <strong>Hadir Datang</strong>, Scan ke-2 pada jam pulang otomatis mencatat <strong>Hadir Pulang</strong>.
                @endif
            </p>

            <!-- Info Rentang Jam -->
            <div class="row g-3 justify-content-center mb-4">
                @if($sesi->jenis_absen !== 'pulang')
                    <div class="col-sm-5">
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="small text-uppercase fw-bold text-success mb-1" style="font-size: 0.74rem;">
                                <i class="bi bi-box-arrow-in-right me-1"></i>{{ $sesi->jenis_absen === 'rapat' ? 'Jam Kehadiran' : 'Jam Datang' }}
                            </div>
                            <div class="fw-bold text-dark fs-5 font-monospace">
                                {{ $sesi->waktu_mulai_datang ? substr($sesi->waktu_mulai_datang, 0, 5) : '00:00' }}
                                &ndash;
                                {{ $sesi->waktu_selesai_datang ? substr($sesi->waktu_selesai_datang, 0, 5) : '23:59' }} WIB
                            </div>
                        </div>
                    </div>
                @endif
                @if(in_array($sesi->jenis_absen, ['datang_pulang', 'pulang'], true))
                    <div class="col-sm-5">
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="small text-uppercase fw-bold text-primary mb-1" style="font-size: 0.74rem;">
                                <i class="bi bi-box-arrow-right me-1"></i>Jam Pulang
                            </div>
                            <div class="fw-bold text-dark fs-5 font-monospace">
                                {{ $sesi->waktu_mulai_pulang ? substr($sesi->waktu_mulai_pulang, 0, 5) : '00:00' }}
                                &ndash;
                                {{ $sesi->waktu_selesai_pulang ? substr($sesi->waktu_selesai_pulang, 0, 5) : '23:59' }} WIB
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Live Counter & Controls -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top no-print">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success text-white px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-people-fill me-1"></i>Datang: {{ $hadirDatangCount }} Pegawai
                    </span>
                    @if(in_array($sesi->jenis_absen, ['datang_pulang', 'pulang'], true))
                        <span class="badge bg-primary text-white px-3 py-2 rounded-pill fw-semibold">
                            <i class="bi bi-check2-all me-1"></i>Pulang: {{ $hadirPulangCount }} Pegawai
                        </span>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-success fw-semibold px-3 rounded-pill">
                        <i class="bi bi-printer me-1"></i>Cetak Poster QR
                    </button>
                    <a href="{{ route('presensi.sesi.show', $sesi->id) }}" class="btn btn-sm btn-outline-secondary fw-semibold px-3 rounded-pill">
                        <i class="bi bi-table me-1"></i>Daftar Hadir
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        new QRCode(document.getElementById('qrCodeCanvas'), {
            text: @json($scanUrl),
            width: 260,
            height: 260,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });

        function updateClock() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('liveClockDisplay').textContent = `${hh}:${mm}:${ss} WIB`;
        }
        updateClock();
        setInterval(updateClock, 1000);
    </script>
</body>
</html>
