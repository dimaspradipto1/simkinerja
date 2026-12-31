@extends('layouts.dashboard.template')

@section('content')
<style>
    .pl-shell {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .pl-title {
        font-size: 1.45rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0;
    }
    .pl-tabs .nav-link {
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 12px 16px;
        background: transparent;
        white-space: nowrap;
    }
    .pl-tabs .nav-link.active {
        color: #046B26;
        border-bottom-color: #046B26;
    }
    .pl-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .pl-status-wait   { background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; }
    .pl-status-active { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .pl-status-done   { background-color: #E8F5EC; color: #046B26; border: 1px solid #bbf7d0; }
    .pl-status-cancel { background-color: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
    .pl-urgent-tag {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 0.68rem;
        font-weight: 700;
        background-color: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .pl-table { font-size: 0.83rem; margin-bottom: 0; }
    .pl-table tbody td { padding: 13px 14px; border-bottom: 1px solid #eef2f6; vertical-align: middle; }
    .pl-table tbody tr:hover td { background-color: #f8fbf9; }

    @media (max-width: 575.98px) {
        .pl-title { font-size: 1.22rem; }
        .pl-header-btn { width: 100%; justify-content: center; }
    }
</style>

<!-- Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="pl-title">Permintaan Layanan</h1>
        <div class="text-muted mt-0.5" style="font-size: 0.82rem;">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Dashboard</a>
            <span class="mx-1">/</span>
            <span class="text-dark fw-medium">Layanan Troubleshooting, Jaringan &amp; Support</span>
        </div>
    </div>

    <button type="button"
            class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-2 d-inline-flex align-items-center gap-1.5 pl-header-btn"
            style="background-color: #046B26; border-color: #046B26; font-size: 0.84rem;"
            data-bs-toggle="modal" data-bs-target="#modalCreateLayanan">
        <i class="bi bi-plus-lg"></i>
        <span>Buat Permintaan Layanan</span>
    </button>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-3 mb-3" style="font-size: 0.84rem;">
        <div class="fw-bold mb-1">Periksa kembali data yang dikirim:</div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Main Card -->
<div class="pl-shell overflow-hidden mb-4">
    <div class="px-3 px-md-4 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav pl-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $defaultTab === 'masuk' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabMasuk" type="button" role="tab">
                    Panggilan Masuk
                    @if($pendingIncomingCount > 0)
                        <span class="badge rounded-pill ms-1" style="background-color: #FED802; color: #034418; font-size: 0.70rem;">{{ $pendingIncomingCount }}</span>
                    @else
                        <span class="text-muted fw-normal">({{ $incomingTickets->count() }})</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $defaultTab === 'saya' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSaya" type="button" role="tab">
                    Permintaan Saya <span class="text-muted fw-normal">({{ $myRequests->count() }})</span>
                </button>
            </li>
            @if($isAdmin)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'semua' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSemua" type="button" role="tab">
                        Semua Tiket <span class="text-muted fw-normal">({{ $allTickets->count() }})</span>
                    </button>
                </li>
            @endif
        </ul>

        <div class="small text-muted py-2" style="font-size: 0.76rem;">
            <i class="bi bi-info-circle me-1" style="color: #046B26;"></i>Tiket otomatis masuk ke kinerja <strong>Rutinitas</strong> staf support tujuan
        </div>
    </div>

    <div class="tab-content">
        <!-- TAB 1: PANGGILAN MASUK (UNTUK STAF SUPPORT) -->
        <div class="tab-pane fade {{ $defaultTab === 'masuk' ? 'show active' : '' }}" id="tabMasuk" role="tabpanel">
            <div class="table-responsive">
                <table class="table pl-table align-middle">
                    <thead>
                        <tr>
                            <th class="py-2.5 px-3" style="width: 135px; background-color: #046B26 !important; color: #fff !important;">Tiket &amp; Waktu</th>
                            <th class="py-2.5 px-3" style="min-width: 260px; background-color: #046B26 !important; color: #fff !important;">Keluhan &amp; Lokasi</th>
                            <th class="py-2.5 px-3" style="min-width: 185px; background-color: #046B26 !important; color: #fff !important;">Pemohon</th>
                            <th class="py-2.5 text-center" style="width: 145px; background-color: #046B26 !important; color: #fff !important;">Status</th>
                            <th class="py-2.5 text-center px-3" style="width: 165px; background-color: #046B26 !important; color: #fff !important;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomingTickets as $tk)
                            <tr>
                                <td class="px-3 text-nowrap">
                                    <div class="fw-bold font-monospace text-dark" style="font-size: 0.80rem;">{{ $tk->kode_tiket }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $tk->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                </td>
                                <td class="px-3">
                                    <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                        <span class="badge rounded-2 fw-semibold" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.70rem;">{{ $tk->jenis_layanan }}</span>
                                        @if($tk->prioritas === 'Mendesak')
                                            <span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Mendesak</span>
                                        @endif
                                    </div>
                                    <div class="fw-bold text-dark">{{ $tk->judul }}</div>
                                    @if($tk->lokasi)
                                        <div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ $tk->lokasi }}</div>
                                    @endif
                                    @if($tk->deskripsi)
                                        <div class="text-muted mt-0.5" style="font-size: 0.76rem;">{{ $tk->deskripsi }}</div>
                                    @endif
                                    @if($tk->lampiran)
                                        <a href="{{ route('permintaan-layanan.lampiran', $tk->id) }}" target="_blank" class="d-inline-flex align-items-center gap-1 mt-1 text-decoration-none small fw-semibold" style="color: #046B26;">
                                            <i class="bi bi-paperclip"></i>Lihat Lampiran
                                        </a>
                                    @endif
                                    @if($tk->catatan_penyelesaian)
                                        <div class="mt-1.5 p-2 rounded-2 small" style="background-color: #E8F5EC; color: #034418; font-size: 0.76rem;">
                                            <strong>Hasil:</strong> {{ $tk->catatan_penyelesaian }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3">
                                    <div class="fw-semibold text-dark">{{ $tk->requester->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->requester->unit ?: ($tk->requester->jabatan ?: '-') }}</div>
                                </td>
                                <td class="text-center">
                                    @if($tk->status === 'Menunggu')
                                        <span class="pl-status pl-status-wait"><i class="bi bi-clock"></i>Menunggu</span>
                                    @elseif($tk->status === 'Sedang Ditangani')
                                        <span class="pl-status pl-status-active"><i class="bi bi-play-circle-fill"></i>Ditangani</span>
                                    @elseif($tk->status === 'Selesai')
                                        <span class="pl-status pl-status-done"><i class="bi bi-check2-circle"></i>Selesai</span>
                                    @else
                                        <span class="pl-status pl-status-cancel">Dibatalkan</span>
                                    @endif
                                </td>
                                <td class="text-center px-3">
                                    @if($tk->status === 'Menunggu')
                                        <div class="d-inline-flex flex-wrap justify-content-center gap-1.5">
                                            <form action="{{ route('permintaan-layanan.start', $tk->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-sm text-white fw-semibold px-2.5 py-1 rounded-2" style="background-color: #046B26; border-color: #046B26; font-size: 0.76rem;">
                                                    <i class="bi bi-play-fill me-1"></i>Mulai
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-success fw-semibold px-2.5 py-1 rounded-2 btn-complete-ticket"
                                                    style="border-color: #046B26; color: #046B26; font-size: 0.76rem;"
                                                    data-id="{{ $tk->id }}" data-kode="{{ $tk->kode_tiket }}" data-judul="{{ $tk->judul }}">
                                                <i class="bi bi-check-lg me-1"></i>Selesai
                                            </button>
                                        </div>
                                    @elseif($tk->status === 'Sedang Ditangani')
                                        <button type="button" class="btn btn-sm text-white fw-semibold px-3 py-1.5 rounded-2 btn-complete-ticket"
                                                style="background-color: #046B26; border-color: #046B26; font-size: 0.78rem;"
                                                data-id="{{ $tk->id }}" data-kode="{{ $tk->kode_tiket }}" data-judul="{{ $tk->judul }}">
                                            <i class="bi bi-check2-circle me-1"></i>Selesaikan
                                        </button>
                                    @elseif($tk->status === 'Selesai')
                                        <span class="small text-muted">{{ $tk->completed_at?->translatedFormat('d M, H:i') }}</span>
                                    @else
                                        <span class="small text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold">Belum ada panggilan layanan masuk</div>
                                    <div class="small">Permintaan bantuan yang ditujukan kepada Anda akan muncul di sini beserta notifikasi.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: PERMINTAAN SAYA (RIWAYAT PEMOHON) -->
        <div class="tab-pane fade {{ $defaultTab === 'saya' ? 'show active' : '' }}" id="tabSaya" role="tabpanel">
            <div class="table-responsive">
                <table class="table pl-table align-middle">
                    <thead>
                        <tr>
                            <th class="py-2.5 px-3" style="width: 135px; background-color: #046B26 !important; color: #fff !important;">Tiket &amp; Waktu</th>
                            <th class="py-2.5 px-3" style="min-width: 260px; background-color: #046B26 !important; color: #fff !important;">Kebutuhan Layanan</th>
                            <th class="py-2.5 px-3" style="min-width: 195px; background-color: #046B26 !important; color: #fff !important;">Staf Support Tujuan</th>
                            <th class="py-2.5 text-center" style="width: 145px; background-color: #046B26 !important; color: #fff !important;">Status</th>
                            <th class="py-2.5 text-center px-3" style="width: 115px; background-color: #046B26 !important; color: #fff !important;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($myRequests as $tk)
                            <tr>
                                <td class="px-3 text-nowrap">
                                    <div class="fw-bold font-monospace text-dark" style="font-size: 0.80rem;">{{ $tk->kode_tiket }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $tk->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                </td>
                                <td class="px-3">
                                    <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                        <span class="badge rounded-2 fw-semibold" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.70rem;">{{ $tk->jenis_layanan }}</span>
                                        @if($tk->prioritas === 'Mendesak')
                                            <span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Mendesak</span>
                                        @endif
                                    </div>
                                    <div class="fw-bold text-dark">{{ $tk->judul }}</div>
                                    @if($tk->lokasi)
                                        <div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ $tk->lokasi }}</div>
                                    @endif
                                    @if($tk->catatan_penyelesaian)
                                        <div class="mt-1.5 p-2 rounded-2 small" style="background-color: #E8F5EC; color: #034418; font-size: 0.76rem;">
                                            <strong>Hasil Penanganan:</strong> {{ $tk->catatan_penyelesaian }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3">
                                    <div class="fw-semibold text-dark">{{ $tk->assignee->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->assignee->jabatan ?: ($tk->assignee->unit ?: '-') }}</div>
                                </td>
                                <td class="text-center">
                                    @if($tk->status === 'Menunggu')
                                        <span class="pl-status pl-status-wait"><i class="bi bi-clock"></i>Menunggu</span>
                                    @elseif($tk->status === 'Sedang Ditangani')
                                        <span class="pl-status pl-status-active"><i class="bi bi-play-circle-fill"></i>Ditangani</span>
                                    @elseif($tk->status === 'Selesai')
                                        <span class="pl-status pl-status-done"><i class="bi bi-check2-circle"></i>Selesai</span>
                                    @else
                                        <span class="pl-status pl-status-cancel">Dibatalkan</span>
                                    @endif
                                </td>
                                <td class="text-center px-3">
                                    @if($tk->status === 'Menunggu')
                                        <form action="{{ route('permintaan-layanan.cancel', $tk->id) }}" method="POST" class="m-0" onsubmit="return confirm('Batalkan permintaan {{ $tk->kode_tiket }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger px-2.5 py-1 rounded-2" style="font-size: 0.75rem;">
                                                Batalkan
                                            </button>
                                        </form>
                                    @else
                                        <span class="small text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-headset fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold">Belum ada permintaan layanan</div>
                                    <div class="small">Klik <strong>Buat Permintaan Layanan</strong> di kanan atas untuk memanggil tim Troubleshooting atau Jaringan.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: SEMUA TIKET (ADMIN) -->
        @if($isAdmin)
        <div class="tab-pane fade {{ $defaultTab === 'semua' ? 'show active' : '' }}" id="tabSemua" role="tabpanel">
            <div class="table-responsive">
                <table class="table pl-table align-middle">
                    <thead>
                        <tr>
                            <th class="py-2.5 px-3" style="width: 135px; background-color: #046B26 !important; color: #fff !important;">Tiket &amp; Waktu</th>
                            <th class="py-2.5 px-3" style="min-width: 240px; background-color: #046B26 !important; color: #fff !important;">Keluhan &amp; Lokasi</th>
                            <th class="py-2.5 px-3" style="min-width: 170px; background-color: #046B26 !important; color: #fff !important;">Pemohon</th>
                            <th class="py-2.5 px-3" style="min-width: 170px; background-color: #046B26 !important; color: #fff !important;">Staf Support</th>
                            <th class="py-2.5 text-center" style="width: 135px; background-color: #046B26 !important; color: #fff !important;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allTickets as $tk)
                            <tr>
                                <td class="px-3 text-nowrap">
                                    <div class="fw-bold font-monospace text-dark" style="font-size: 0.80rem;">{{ $tk->kode_tiket }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $tk->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                </td>
                                <td class="px-3">
                                    <span class="badge rounded-2 fw-semibold mb-1" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.70rem;">{{ $tk->jenis_layanan }}</span>
                                    <div class="fw-bold text-dark">{{ $tk->judul }}</div>
                                    @if($tk->lokasi)<div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ $tk->lokasi }}</div>@endif
                                </td>
                                <td class="px-3">
                                    <div class="fw-semibold text-dark">{{ $tk->requester->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->requester->unit ?: '-' }}</div>
                                </td>
                                <td class="px-3">
                                    <div class="fw-semibold text-dark">{{ $tk->assignee->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->assignee->jabatan ?: '-' }}</div>
                                </td>
                                <td class="text-center">
                                    @if($tk->status === 'Menunggu')
                                        <span class="pl-status pl-status-wait">Menunggu</span>
                                    @elseif($tk->status === 'Sedang Ditangani')
                                        <span class="pl-status pl-status-active">Ditangani</span>
                                    @elseif($tk->status === 'Selesai')
                                        <span class="pl-status pl-status-done">Selesai</span>
                                    @else
                                        <span class="pl-status pl-status-cancel">Dibatalkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada data tiket layanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal Buat Permintaan Layanan -->
<div class="modal fade" id="modalCreateLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('permintaan-layanan.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem;">
                        <i class="bi bi-headset me-2"></i>Buat Permintaan Layanan
                    </h5>
                    <div style="font-size: 0.76rem; color: #dcfce7;">
                        Otomatis mengirim notifikasi dan mencatat kinerja Rutinitas untuk staf support tujuan
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Jenis Layanan <span class="text-danger">*</span></label>
                        <select name="jenis_layanan" class="form-select form-select-sm" required>
                            @foreach(\App\Models\PermintaanLayanan::JENIS_OPTIONS as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Staf Support Tujuan <span class="text-danger">*</span></label>
                        <select name="assignee_id" class="form-select form-select-sm" required>
                            <option value="">Pilih staf support...</option>
                            @if($supportStaff->isNotEmpty())
                                <optgroup label="Tim Troubleshooting, Jaringan &amp; LPTI">
                                    @foreach($supportStaff as $st)
                                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->jabatan ?: $st->unit }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($otherStaff->isNotEmpty())
                                <optgroup label="Staf Unit Lainnya">
                                    @foreach($otherStaff as $st)
                                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->jabatan ?: $st->unit }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Kendala / Kebutuhan <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control form-control-sm" placeholder="Contoh: Printer ruang Humas macet / WiFi ruang rapat FST tidak konek" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Lokasi / Ruangan</label>
                        <input type="text" name="lokasi" class="form-control form-control-sm" placeholder="Contoh: Gedung B Lt. 2 Ruang BKAK">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Prioritas</label>
                        <select name="prioritas" class="form-select form-select-sm">
                            <option value="Normal" selected>Normal</option>
                            <option value="Mendesak">Mendesak</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Keterangan Tambahan (Opsional)</label>
                        <textarea name="deskripsi" class="form-control form-control-sm" rows="3" placeholder="Jelaskan detail kendala agar teknisi bisa menyiapkan peralatan..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Lampiran Foto / Dokumen (Opsional, Maks. 2MB)</label>
                        <input type="file" name="lampiran" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf">
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-send me-1"></i>Kirim Permintaan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Selesaikan Layanan -->
<div class="modal fade" id="modalCompleteLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formCompleteLayanan" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-check2-circle me-2"></i>Selesaikan Layanan: <span id="completeKodeLabel"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="fw-bold text-dark mb-3 small" id="completeJudulLabel"></div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Catatan Hasil Penanganan <span class="text-danger">*</span></label>
                    <textarea name="catatan_penyelesaian" class="form-control form-control-sm" rows="3" placeholder="Contoh: Head printer dibersihkan dan cartridge diganti, sudah tes cetak normal." required></textarea>
                </div>

                <div>
                    <label class="form-label small fw-bold">Durasi Penanganan (Menit, Opsional)</label>
                    <div class="d-flex flex-wrap gap-1.5 mb-2">
                        @foreach([15 => '15 mnt', 30 => '30 mnt', 45 => '45 mnt', 60 => '1 jam', 90 => '1,5 jam', 120 => '2 jam'] as $m => $lbl)
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 px-2 py-0.5 btn-pl-preset" data-menit="{{ $m }}" style="font-size: 0.74rem;">{{ $lbl }}</button>
                        @endforeach
                    </div>
                    <input type="number" name="durasi_menit" id="inputCompleteDurasi" class="form-control form-control-sm" min="5" max="720" placeholder="Kosongkan untuk pakai durasi timer otomatis (min. 15 menit)">
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-check2-circle me-1"></i>Simpan &amp; Selesaikan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const completeModalEl = document.getElementById('modalCompleteLayanan');
    const completeForm = document.getElementById('formCompleteLayanan');
    const completeKode = document.getElementById('completeKodeLabel');
    const completeJudul = document.getElementById('completeJudulLabel');
    const inputDurasi = document.getElementById('inputCompleteDurasi');

    document.querySelectorAll('.btn-complete-ticket').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            if (completeForm) completeForm.action = '{{ url('permintaan-layanan') }}/' + id + '/complete';
            if (completeKode) completeKode.textContent = this.getAttribute('data-kode') || '';
            if (completeJudul) completeJudul.textContent = this.getAttribute('data-judul') || '';
            if (inputDurasi) inputDurasi.value = '';
            bootstrap.Modal.getOrCreateInstance(completeModalEl).show();
        });
    });

    document.querySelectorAll('.btn-pl-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (inputDurasi) inputDurasi.value = this.getAttribute('data-menit');
        });
    });
});
</script>
@endpush
