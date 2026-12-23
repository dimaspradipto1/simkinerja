@extends('layouts.dashboard.template')

@section('content')
<section class="section">
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; overflow: hidden;">
        <div class="card-header text-white px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: linear-gradient(135deg, #046B26 0%, #15432D 100%);">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-broadcast fs-5 text-warning"></i>
                <div>
                    <h5 class="mb-0 fw-bold text-white fs-6">Daftar Sesi Absensi Aktif (Terbaru &rarr; Lama)</h5>
                    <small class="text-white-50">Menampilkan seluruh sesi presensi kepanitiaan yang berstatus aktif &amp; siap di-scan</small>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-white text-success rounded-pill px-3 py-2 fw-bold" id="active-total-badge" style="font-size: 0.8rem;">
                    <i class="bi bi-check-circle-fill me-1"></i>{{ $activeSessions->count() }} Sesi Aktif
                </span>
                <a href="{{ route('pengaturan-absensi.create') }}" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 py-1.5 shadow-sm">
                    <i class="bi bi-plus-circle-fill me-1"></i>Buat Sesi Absensi
                </a>
            </div>
        </div>

        <div class="card-body p-3 p-md-4">
            <!-- Quick Search -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="position-relative" style="min-width: 280px; max-width: 420px; width: 100%;">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" id="searchActiveSessions" class="form-control form-control-sm rounded-pill ps-5 py-1.5" placeholder="Cari nama sesi, kepanitiaan, atau tanggal...">
                </div>
                <a href="{{ route('pengaturan-absensi.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-sliders2 me-1"></i>Kelola Semua Status Sesi
                </a>
            </div>

            <div class="table-responsive rounded-3 border">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead style="background-color: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <tr class="text-secondary text-uppercase" style="font-size: 0.74rem; letter-spacing: 0.3px;">
                            <th class="text-center py-3" style="width: 50px;">No</th>
                            <th class="py-3" style="min-width: 240px;">Nama Sesi &amp; Kepanitiaan</th>
                            <th class="text-center py-3" style="width: 175px;">Mode Scan</th>
                            <th class="py-3" style="min-width: 170px;">Tanggal &amp; Jam</th>
                            <th class="text-center py-3" style="width: 145px;">Kehadiran</th>
                            <th class="text-center py-3" style="width: 100px;">Aktif</th>
                            <th class="text-center py-3" style="width: 205px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="activeSessionsTbody">
                        @forelse ($activeSessions as $sesi)
                            @php
                                $targetUrl = route('presensi.sesi.show', $sesi->id);
                                $qrProcessUrl = route('presensi.scan-proses', ['token' => $sesi->token]);
                                $hadirDatang = $sesi->presensis->where('hadir_datang', 'Hadir')->count();
                                $hadirPulang = $sesi->presensis->where('hadir_pulang', 'Hadir')->count();
                                $modeBadge = match($sesi->jenis_absen) {
                                    'datang_pulang' => ['2 Kali Scan (Datang & Pulang)', 'bg-success-subtle text-success border-success-subtle'],
                                    'rapat' => ['1 Kali Scan (Sekali Absen)', 'bg-info-subtle text-info border-info-subtle'],
                                    'pulang' => ['Absen Pulang', 'bg-primary-subtle text-primary border-primary-subtle'],
                                    default => ['1 Kali Scan (Sekali Absen)', 'bg-light text-secondary border'],
                                };
                                $tglFormatted = $sesi->tanggal ? \Carbon\Carbon::parse($sesi->tanggal)->translatedFormat('d M Y') : '-';
                            @endphp
                            <tr class="active-sesi-row"
                                id="active-row-{{ $sesi->id }}"
                                data-search="{{ strtolower($sesi->nama_sesi . ' ' . ($sesi->kepanitiaan?->uraian_tugas ?? '') . ' ' . $tglFormatted) }}">
                                <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $sesi->nama_sesi }}</div>
                                    <div class="small text-muted mt-0.5" style="font-size: 0.76rem;">
                                        <i class="bi bi-bookmark-check-fill text-success me-1"></i>{{ $sesi->kepanitiaan?->uraian_tugas ?? 'Kepanitiaan' }}
                                    </div>
                                    @if($sesi->periode_label)
                                        <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.68rem;">
                                            <i class="bi bi-calendar-range me-1"></i>{{ $sesi->periode_label }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge border px-2.5 py-1 fw-semibold {{ $modeBadge[1] }}" style="font-size: 0.74rem;">
                                        {{ $modeBadge[0] }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size: 0.82rem;">
                                        <i class="bi bi-calendar3 text-primary me-1"></i>{{ $tglFormatted }}
                                    </div>
                                    <div class="text-muted font-monospace mt-0.5" style="font-size: 0.73rem;">
                                        @if($sesi->jenis_absen !== 'pulang')
                                            <div>
                                                <span class="text-success fw-semibold">{{ $sesi->jenis_absen === 'rapat' ? 'Hadir:' : 'Datang:' }}</span>
                                                {{ $sesi->waktu_mulai_datang ? substr($sesi->waktu_mulai_datang, 0, 5) : '00:00' }}&ndash;{{ $sesi->waktu_selesai_datang ? substr($sesi->waktu_selesai_datang, 0, 5) : '23:59' }}
                                            </div>
                                        @endif
                                        @if(in_array($sesi->jenis_absen, ['datang_pulang', 'pulang'], true))
                                            <div>
                                                <span class="text-primary fw-semibold">Pulang:</span>
                                                {{ $sesi->waktu_mulai_pulang ? substr($sesi->waktu_mulai_pulang, 0, 5) : '00:00' }}&ndash;{{ $sesi->waktu_selesai_pulang ? substr($sesi->waktu_selesai_pulang, 0, 5) : '23:59' }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center gap-1">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.73rem;">
                                            <i class="bi bi-people-fill me-1"></i>{{ $sesi->jenis_absen === 'datang_pulang' ? 'Datang: ' : 'Hadir: ' }}{{ $hadirDatang }}
                                        </span>
                                        @if(in_array($sesi->jenis_absen, ['datang_pulang', 'pulang'], true))
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.73rem;">
                                                <i class="bi bi-check2-all me-1"></i>Pulang: {{ $hadirPulang }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-block m-0">
                                        <input class="form-check-input toggle-active-session"
                                               type="checkbox"
                                               role="switch"
                                               checked
                                               data-id="{{ $sesi->id }}"
                                               data-slug="{{ $sesi->legacy_slug ?: 'sesi-' . $sesi->id }}"
                                               data-nama="{{ $sesi->nama_sesi }}"
                                               style="width: 2.6em; height: 1.35em; cursor: pointer;"
                                               title="Matikan untuk menutup sesi ini">
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center justify-content-center gap-1.5">
                                        <a href="{{ $targetUrl }}"
                                           class="btn btn-sm btn-primary rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1"
                                           title="Buka Daftar Hadir Sesi Ini">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                            <span>Buka</span>
                                        </a>
                                        <a href="{{ route('presensi.sesi.qr-display', $sesi->id) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="btn btn-sm btn-success text-white rounded-circle d-inline-flex align-items-center justify-content-center"
                                           style="width: 31px; height: 31px; background-color: #046B26; border-color: #046B26;"
                                           title="Layar QR Fullscreen / Cetak Poster">
                                            <i class="bi bi-display"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm btn-dark text-white rounded-circle btn-barcode-absensi d-inline-flex align-items-center justify-content-center"
                                                style="width: 31px; height: 31px;"
                                                data-slug="{{ $sesi->legacy_slug ?? 'sesi-' . $sesi->id }}"
                                                data-token="{{ $sesi->token }}"
                                                data-jenis="{{ $sesi->jenis_absen ?: 'datang_pulang' }}"
                                                data-scan-url="{{ $qrProcessUrl }}"
                                                data-title="{{ $sesi->nama_sesi }}"
                                                data-url="{{ $targetUrl }}"
                                                data-active="1"
                                                onclick="window.openBarcodeModal(this)"
                                                title="Tampilkan Barcode QR">
                                            <i class="bi bi-qr-code text-warning"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold">Tidak ada sesi absensi yang sedang aktif</div>
                                    <small>Klik <strong>Buat Sesi Absensi</strong> atau aktifkan sesi pada menu Status Sesi Absensi.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#searchActiveSessions').on('keyup', function() {
        const kw = $(this).val().toLowerCase().trim();
        $('.active-sesi-row').each(function() {
            const hay = ($(this).attr('data-search') || '').toLowerCase();
            $(this).toggle(kw.length === 0 || hay.includes(kw));
        });
    });

    $('.toggle-active-session').on('change', function() {
        const cb = $(this);
        const id = cb.data('id');
        const slug = cb.data('slug');
        const nama = cb.data('nama');

        cb.prop('disabled', true);
        $.post(`{{ url('pengaturan-absensi') }}/${slug}/toggle`, {
            _token: '{{ csrf_token() }}'
        }).done(function(res) {
            if (res.success && !res.is_active) {
                $('#active-row-' + id).fadeOut(250, function() {
                    $(this).remove();
                    const remaining = $('.active-sesi-row').length;
                    $('#active-total-badge').html('<i class="bi bi-check-circle-fill me-1"></i>' + remaining + ' Sesi Aktif');
                });
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: `Sesi "${nama}" ditutup.`,
                    showConfirmButton: false,
                    timer: 2500
                });
            }
        }).fail(function() {
            cb.prop('checked', true).prop('disabled', false);
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal mengubah status sesi.' });
        });
    });
});
</script>
@endpush
