@extends('layouts.dashboard.template')

@section('content')
<section class="section">
    <!-- 4 Kartu Ringkasan Riwayat Presensi Pribadi -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                         style="width: 40px; height: 40px; background: #ecfdf5; color: #046B26; font-size: 1.2rem;">
                        <i class="bi bi-clipboard2-check"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Presensi</div>
                        <div class="fw-bold text-dark fs-5 lh-sm">{{ $totalPresensi }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                         style="width: 40px; height: 40px; background: #d1fae5; color: #059669; font-size: 1.2rem;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Hadir Barcode</div>
                        <div class="fw-bold text-success fs-5 lh-sm">{{ $totalHadir }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                         style="width: 40px; height: 40px; background: #fef3c7; color: #b45309; font-size: 1.2rem;">
                        <i class="bi bi-envelope-paper-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Izin / Sakit</div>
                        <div class="fw-bold text-warning-emphasis fs-5 lh-sm">{{ $totalIzinSakit }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                         style="width: 40px; height: 40px; background: #fee2e2; color: #dc2626; font-size: 1.2rem;">
                        <i class="bi bi-qr-code-scan"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Sesi Aktif Belum Scan</div>
                        <div class="fw-bold text-danger fs-5 lh-sm">{{ $belumScanCount }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Presensi Saya (DataTable 10 Baris) -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <h5 class="card-title m-0 fw-bold text-dark fs-6">
                <i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Presensi Kepanitiaan Saya
            </h5>
            <a href="{{ route('dashboard.kepanitiaan') }}" class="btn btn-outline-primary btn-sm fw-semibold">
                <i class="bi bi-qr-code-scan me-1"></i>Ke Dashboard Kepanitiaan
            </a>
        </div>

        <div class="card-body mt-2">
            @if($myPresensis->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-calendar2-check fs-2 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada riwayat presensi kepanitiaan</div>
                    <small>Riwayat kehadiran barcode Anda akan otomatis muncul di sini setelah Anda melakukan scan pada sesi kepanitiaan.</small>
                </div>
            @else
                <div class="table-responsive">
                    <table id="personalPresensiTable" class="table table-striped table-bordered align-middle" style="width: 100%;">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 45px;">No</th>
                                <th>Kepanitiaan</th>
                                <th>Sesi Rapat / Kegiatan</th>
                                <th>Tanggal</th>
                                <th class="text-center">Mode</th>
                                <th class="text-center">Absen Datang</th>
                                <th class="text-center">Absen Pulang</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($myPresensis as $idx => $p)
                                @php
                                    $sesi = $p->sesi;
                                    $isTwoScan = $sesi && $sesi->jenis_absen === 'datang_pulang';
                                    $statusAkhir = $p->hadir_datang ?: ($p->hadir_pulang ?: 'Tercatat');
                                    $badgeClass = match($statusAkhir) {
                                        'Hadir' => 'bg-success',
                                        'Izin' => 'bg-warning text-dark',
                                        'Sakit' => 'bg-info text-dark',
                                        'Alpa' => 'bg-danger',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="fw-semibold">{{ optional(optional($sesi)->kepanitiaan)->uraian_tugas ?? '-' }}</td>
                                    <td>{{ optional($sesi)->nama_sesi ?? '-' }}</td>
                                    <td class="text-nowrap">{{ ($sesi && $sesi->tanggal) ? $sesi->tanggal->translatedFormat('d M Y') : ($p->created_at ? $p->created_at->translatedFormat('d M Y') : '-') }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $isTwoScan ? '2x Scan' : '1x Scan' }}</span></td>
                                    <td class="text-center text-nowrap">
                                        @if($p->hadir_datang)
                                            <span class="badge bg-success-subtle text-success border">{{ $p->hadir_datang }}</span>
                                            @if($p->waktu_datang)
                                                <small class="text-muted d-block">{{ \Carbon\Carbon::parse($p->waktu_datang)->format('H:i') }}</small>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-nowrap">
                                        @if(!$isTwoScan)
                                            <span class="text-muted small">1x Scan</span>
                                        @elseif($p->hadir_pulang)
                                            <span class="badge bg-success-subtle text-success border">{{ $p->hadir_pulang }}</span>
                                            @if($p->waktu_pulang)
                                                <small class="text-muted d-block">{{ \Carbon\Carbon::parse($p->waktu_pulang)->format('H:i') }}</small>
                                            @endif
                                        @else
                                            <span class="badge bg-light text-muted border">Belum</span>
                                        @endif
                                    </td>
                                    <td class="text-center"><span class="badge {{ $badgeClass }}">{{ $statusAkhir }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && $.fn.DataTable && document.getElementById('personalPresensiTable')) {
        $('#personalPresensiTable').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50], [10, 25, 50]],
            ordering: true,
            columnDefs: [{ orderable: false, targets: [0] }],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                paginate: { first: "Pertama", last: "Terakhir", next: "Berikutnya", previous: "Sebelumnya" }
            }
        });
    }
});
</script>
@endpush
