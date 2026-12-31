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
    .pl-subtitle {
        font-size: 0.82rem;
        color: #64748b;
        margin-top: 3px;
    }
    .pl-tabs {
        border-bottom: none;
        gap: 4px;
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
    .pl-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .pl-badge-wait   { background-color: #FEF9C3; color: #854d0e; border: 1px solid #fde047; }
    .pl-badge-proc   { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .pl-badge-done   { background-color: #E8F5EC; color: #046B26; border: 1px solid #bbf7d0; }
    .pl-badge-cancel { background-color: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
    .pl-badge-urgent { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .pl-table {
        font-size: 0.83rem;
        margin-bottom: 0;
    }
    .pl-table thead th {
        background-color: #046B26 !important;
        color: #ffffff !important;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 11px 12px;
        border: none;
    }
    .pl-table tbody td {
        padding: 12px;
        border-bottom: 1px solid #eef2f6;
        vertical-align: middle;
    }
    .pl-table tbody tr:hover td {
        background-color: #f8fbf9;
    }
</style>

<!-- Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="pl-title">Permintaan Layanan</h1>
        <div class="pl-subtitle">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Dashboard</a>
            <span class="mx-1">/</span>
            <span class="text-dark fw-medium">Layanan Troubleshooting, Jaringan &amp; Support Internal</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        @if($isAdmin)
            <a href="{{ route('permintaan-layanan.index', ['tab' => 'masuk', 'scope' => request('scope') === 'all' ? 'mine' : 'all']) }}"
               class="btn btn-sm btn-outline-secondary bg-white text-dark fw-semibold px-3 py-2 rounded-2 border" style="border-color: #cbd5e1; font-size: 0.82rem;">
                <i class="bi bi-funnel me-1"></i>{{ request('scope') === 'all' ? 'Tampilkan Untuk Saya' : 'Lihat Semua Tiket' }}
            </a>
        @endif
        <button type="button" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-2 d-inline-flex align-items-center gap-1.5"
                style="background-color: #046B26; border-color: #046B26; font-size: 0.84rem;"
                data-bs-toggle="modal" data-bs-target="#modalBuatPermintaan">
            <i class="bi bi-plus-lg"></i>
            <span>Buat Permintaan</span>
        </button>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-3 mb-3 small">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Main Shell -->
<div class="pl-shell overflow-hidden mb-4">
    <div class="px-3 px-md-4 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav pl-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $defaultTab === 'masuk' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                        data-bs-toggle="tab" data-bs-target="#tabMasuk" type="button" role="tab">
                    <span>Permintaan Masuk</span>
                    @if($pendingIncomingCount > 0)
                        <span class="badge rounded-pill px-2 py-0.5" style="background-color: #FED802; color: #034418; font-size: 0.72rem;">{{ $pendingIncomingCount }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $defaultTab === 'saya' ? 'active' : '' }}"
                        data-bs-toggle="tab" data-bs-target="#tabSaya" type="button" role="tab">
                    Permintaan Saya ({{ $myRequests->count() }})
                </button>
            </li>
        </ul>

        <div class="small text-muted py-2" style="font-size: 0.77rem;">
            <i class="bi bi-info-circle me-1" style="color: #046B26;"></i>Permintaan masuk otomatis tercatat sebagai kinerja <strong>Rutinitas</strong> staf support terkait.
        </div>
    </div>

    <div class="tab-content">
        <!-- TAB 1: PERMINTAAN MASUK (UNTUK STAF SUPPORT) -->
        <div class="tab-pane fade {{ $defaultTab === 'masuk' ? 'show active' : '' }}" id="tabMasuk" role="tabpanel">
            <div class="table-responsive">
                <table class="table pl-table align-middle">
                    <thead>
                        <tr>
                            <th style="width: 130px;">Tiket &amp; Waktu</th>
                            <th style="min-width: 180px;">Pemohon</th>
                            <th style="min-width: 240px;">Kendala / Keperluan</th>
                            <th class="text-center" style="width: 110px;">Prioritas</th>
                            <th class="text-center" style="width: 115px;">Status</th>
                            <th class="text-center" style="width: 165px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomingRequests as $item)
                            @php
                                $stClass = match($item->status) {
                                    'Menunggu' => 'pl-badge-wait',
                                    'Diproses' => 'pl-badge-proc',
                                    'Selesai' => 'pl-badge-done',
                                    default => 'pl-badge-cancel',
                                };
                            @endphp
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-bold font-monospace text-dark" style="font-size: 0.78rem;">{{ $item->kode_tiket }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark lh-sm">{{ $item->requester?->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $item->requester_unit ?: ($item->requester?->unit ?? '-') }}</div>
                                    @if($isAdmin && request('scope') === 'all')
                                        <div style="font-size: 0.71rem; color: #046B26;">Tujuan: {{ $item->targetUser?->name ?? '-' }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="small fw-semibold mb-0.5" style="color: #046B26; font-size: 0.74rem;">{{ $item->kategori_layanan }}</div>
                                    <div class="fw-bold text-dark">{{ $item->judul }}</div>
                                    @if(!empty($item->lokasi))
                                        <div class="text-muted" style="font-size: 0.74rem;"><i class="bi bi-geo-alt me-1"></i>{{ $item->lokasi }}</div>
                                    @endif
                                    @if(!empty($item->deskripsi))
                                        <div class="text-muted mt-0.5" style="font-size: 0.75rem;">{{ $item->deskripsi }}</div>
                                    @endif
                                    @if(!empty($item->catatan_penyelesaian))
                                        <div class="mt-1 px-2 py-1 rounded-2" style="background-color: #E8F5EC; color: #034418; font-size: 0.74rem;">
                                            <strong>Hasil:</strong> {{ $item->catatan_penyelesaian }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($item->prioritas === 'Mendesak')
                                        <span class="pl-badge pl-badge-urgent">Mendesak</span>
                                    @elseif($item->prioritas === 'Tinggi')
                                        <span class="pl-badge pl-badge-wait">Tinggi</span>
                                    @else
                                        <span class="pl-badge pl-badge-cancel">Normal</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="pl-badge {{ $stClass }}">{{ $item->status }}</span>
                                </td>
                                <td class="text-center">
                                    @if($item->status === 'Menunggu')
                                        <div class="d-inline-flex gap-1">
                                            <form action="{{ route('permintaan-layanan.start', $item->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-sm text-white fw-semibold px-2.5 py-1 rounded-2" style="background-color: #046B26; border-color: #046B26; font-size: 0.75rem;">
                                                    <i class="bi bi-play-fill"></i> Mulai
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-success fw-semibold px-2 py-1 rounded-2 btn-open-complete"
                                                    style="border-color: #046B26; color: #046B26; font-size: 0.75rem;"
                                                    data-id="{{ $item->id }}"
                                                    data-kode="{{ $item->kode_tiket }}"
                                                    data-judul="{{ $item->judul }}"
                                                    title="Langsung selesaikan">
                                                <i class="bi bi-check2"></i>
                                            </button>
                                        </div>
                                    @elseif($item->status === 'Diproses')
                                        <button type="button" class="btn btn-sm text-white fw-semibold px-3 py-1 rounded-2 btn-open-complete"
                                                style="background-color: #046B26; border-color: #046B26; font-size: 0.76rem;"
                                                data-id="{{ $item->id }}"
                                                data-kode="{{ $item->kode_tiket }}"
                                                data-judul="{{ $item->judul }}">
                                            <i class="bi bi-check2-circle me-1"></i>Selesaikan
                                        </button>
                                    @else
                                        <span class="text-muted small">{{ $item->completed_at?->translatedFormat('d M H:i') ?: '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold">Belum ada permintaan layanan yang masuk</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: PERMINTAAN SAYA (YANG DIAJUKAN KE UNIT SUPPORT) -->
        <div class="tab-pane fade {{ $defaultTab === 'saya' ? 'show active' : '' }}" id="tabSaya" role="tabpanel">
            <div class="table-responsive">
                <table class="table pl-table align-middle">
                    <thead>
                        <tr>
                            <th style="width: 130px;">Tiket &amp; Waktu</th>
                            <th style="min-width: 190px;">Petugas Tujuan</th>
                            <th style="min-width: 240px;">Kendala / Keperluan</th>
                            <th class="text-center" style="width: 110px;">Prioritas</th>
                            <th class="text-center" style="width: 115px;">Status</th>
                            <th class="text-center" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($myRequests as $item)
                            @php
                                $stClass = match($item->status) {
                                    'Menunggu' => 'pl-badge-wait',
                                    'Diproses' => 'pl-badge-proc',
                                    'Selesai' => 'pl-badge-done',
                                    default => 'pl-badge-cancel',
                                };
                            @endphp
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-bold font-monospace text-dark" style="font-size: 0.78rem;">{{ $item->kode_tiket }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark lh-sm">{{ $item->targetUser?->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $item->targetUser?->jabatan ?: ($item->targetUser?->unit ?? '-') }}</div>
                                </td>
                                <td>
                                    <div class="small fw-semibold mb-0.5" style="color: #046B26; font-size: 0.74rem;">{{ $item->kategori_layanan }}</div>
                                    <div class="fw-bold text-dark">{{ $item->judul }}</div>
                                    @if(!empty($item->lokasi))
                                        <div class="text-muted" style="font-size: 0.74rem;"><i class="bi bi-geo-alt me-1"></i>{{ $item->lokasi }}</div>
                                    @endif
                                    @if(!empty($item->catatan_penyelesaian))
                                        <div class="mt-1 px-2 py-1 rounded-2" style="background-color: #E8F5EC; color: #034418; font-size: 0.74rem;">
                                            <strong>Catatan Petugas:</strong> {{ $item->catatan_penyelesaian }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($item->prioritas === 'Mendesak')
                                        <span class="pl-badge pl-badge-urgent">Mendesak</span>
                                    @elseif($item->prioritas === 'Tinggi')
                                        <span class="pl-badge pl-badge-wait">Tinggi</span>
                                    @else
                                        <span class="pl-badge pl-badge-cancel">Normal</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="pl-badge {{ $stClass }}">{{ $item->status }}</span>
                                </td>
                                <td class="text-center">
                                    @if($item->status === 'Menunggu')
                                        <form action="{{ route('permintaan-layanan.cancel', $item->id) }}" method="POST" class="m-0" onsubmit="return confirm('Batalkan permintaan layanan ini?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger px-2.5 py-1 rounded-2" style="font-size: 0.75rem;">
                                                Batalkan
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">{{ $item->completed_at?->translatedFormat('d M H:i') ?: '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-send fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold">Belum ada permintaan layanan yang Anda kirim</div>
                                    <div class="small">Klik <strong>Buat Permintaan</strong> untuk memanggil tim Troubleshooting atau Jaringan.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Buat Permintaan Layanan -->
<div class="modal fade" id="modalBuatPermintaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('permintaan-layanan.store') }}" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem;">
                        <i class="bi bi-tools me-2"></i>Buat Permintaan Layanan
                    </h5>
                    <div style="font-size: 0.76rem; color: #dcfce7;">
                        Permintaan otomatis masuk notifikasi &amp; daftar Rutinitas petugas tujuan
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Kategori Layanan <span class="text-danger">*</span></label>
                        <select name="kategori_layanan" id="selectKategoriLayanan" class="form-select form-select-sm" required>
                            @foreach(\App\Models\PermintaanLayanan::KATEGORI_LIST as $kat => $desc)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Petugas Support Tujuan <span class="text-danger">*</span></label>
                        <select name="target_user_id" id="selectTargetUser" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Petugas --</option>
                            @if($supportUsers->isNotEmpty())
                                <optgroup label="Tim Support, Jaringan &amp; LPTI">
                                    @foreach($supportUsers as $su)
                                        <option value="{{ $su->id }}">{{ $su->name }} ({{ $su->jabatan ?: $su->unit }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <optgroup label="Staf Unit Lainnya">
                                @foreach($otherUsers as $ou)
                                    <option value="{{ $ou->id }}">{{ $ou->name }} ({{ $ou->jabatan ?: $ou->unit }})</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Kendala / Keperluan <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control form-control-sm" placeholder="Contoh: Perbaikan printer ruang Humas macet / WiFi ruang 204 putus" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Prioritas <span class="text-danger">*</span></label>
                        <select name="prioritas" class="form-select form-select-sm" required>
                            <option value="Normal" selected>Normal</option>
                            <option value="Tinggi">Tinggi</option>
                            <option value="Mendesak">Mendesak</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Lokasi / Ruangan</label>
                        <input type="text" name="lokasi" class="form-control form-control-sm" placeholder="Contoh: Gedung A Lt. 2 Ruang BKAK / Lab Komputer 1">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Detail Tambahan (Opsional)</label>
                        <textarea name="deskripsi" rows="3" class="form-control form-control-sm" placeholder="Jelaskan detail kendala agar petugas bisa membawa peralatan yang sesuai..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-send-fill me-1"></i>Kirim Permintaan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Selesaikan Layanan -->
<div class="modal fade" id="modalSelesaiLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formSelesaiLayanan" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            @csrf
            <div class="modal-header py-3 px-4" style="background-color: #046B26; color: #ffffff;">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-check2-circle me-2"></i>Selesaikan Permintaan Layanan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="small text-muted mb-1" id="completeTiketKode"></div>
                <div class="fw-bold text-dark mb-3" id="completeTiketJudul"></div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Hasil / Tindakan Penanganan <span class="text-danger">*</span></label>
                    <textarea name="catatan_penyelesaian" rows="3" class="form-control form-control-sm" placeholder="Contoh: Sudah dilakukan pembersihan head printer dan test print berhasil." required></textarea>
                </div>

                <div>
                    <label class="form-label small fw-bold">Durasi Aktual (Menit) <span class="text-muted fw-normal">(opsional)</span></label>
                    <div class="d-flex flex-wrap gap-1.5 mb-2">
                        @foreach([15 => '15 mnt', 30 => '30 mnt', 45 => '45 mnt', 60 => '1 jam', 90 => '1,5 jam', 120 => '2 jam'] as $m => $lbl)
                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 rounded-2 btn-layanan-preset" data-menit="{{ $m }}" style="font-size: 0.74rem;">{{ $lbl }}</button>
                        @endforeach
                    </div>
                    <input type="number" name="durasi_menit" id="inputLayananDurasi" min="5" max="720" step="5" class="form-control form-control-sm" placeholder="Kosongkan untuk hitung otomatis dari tombol Mulai">
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background-color: #046B26; border-color: #046B26;">
                    <i class="bi bi-check2-all me-1"></i>Tandai Selesai
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultMap = @json($defaultTargetByKategori);
    const selectKat = document.getElementById('selectKategoriLayanan');
    const selectTarget = document.getElementById('selectTargetUser');

    function applyDefaultTarget() {
        if (!selectKat || !selectTarget) return;
        const suggestedId = defaultMap[selectKat.value];
        if (suggestedId) {
            selectTarget.value = String(suggestedId);
        }
    }

    if (selectKat) {
        selectKat.addEventListener('change', applyDefaultTarget);
        applyDefaultTarget();
    }

    const modalCompleteEl = document.getElementById('modalSelesaiLayanan');
    const formComplete = document.getElementById('formSelesaiLayanan');
    const inputDurasi = document.getElementById('inputLayananDurasi');

    document.querySelectorAll('.btn-open-complete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            formComplete.action = '{{ url('permintaan-layanan') }}/' + encodeURIComponent(id) + '/complete';
            document.getElementById('completeTiketKode').textContent = this.getAttribute('data-kode') || '';
            document.getElementById('completeTiketJudul').textContent = this.getAttribute('data-judul') || '';
            if (inputDurasi) inputDurasi.value = '';
            bootstrap.Modal.getOrCreateInstance(modalCompleteEl).show();
        });
    });

    document.querySelectorAll('.btn-layanan-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (inputDurasi) inputDurasi.value = this.getAttribute('data-menit');
        });
    });
});
</script>
@endpush
