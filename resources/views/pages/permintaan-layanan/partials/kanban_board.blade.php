@php
    $cols = [
        'Menunggu' => [
            'title' => 'Menunggu',
            'accent' => '#FED802',
            'header_bg' => '#FEF9C3',
            'header_color' => '#034418',
            'icon' => 'bi-clock-fill',
        ],
        'Sedang Ditangani' => [
            'title' => 'Sedang Ditangani',
            'accent' => '#1d4ed8',
            'header_bg' => '#eff6ff',
            'header_color' => '#1e40af',
            'icon' => 'bi-play-circle-fill',
        ],
        'Selesai' => [
            'title' => 'Selesai',
            'accent' => '#046B26',
            'header_bg' => '#E8F5EC',
            'header_color' => '#046B26',
            'icon' => 'bi-check-circle-fill',
        ],
    ];
    $activeTickets = $tickets->where('status', '!=', 'Dibatalkan')->values();
@endphp

<!-- KANBAN VIEW -->
<div class="pl-kanban-wrap" data-board-id="{{ $boardId }}" data-can-drag="{{ $canDrag ? '1' : '0' }}">
    <div class="pl-kanban-grid">
        @foreach($cols as $statusKey => $meta)
            @php
                $colItems = $activeTickets->where('status', $statusKey)->values();
            @endphp
            <div class="pl-kanban-col" data-status="{{ $statusKey }}">
                <div class="pl-kanban-col-head" style="background-color: {{ $meta['header_bg'] }}; border-top: 3px solid {{ $meta['accent'] }};">
                    <div class="d-flex align-items-center gap-2 fw-bold" style="color: {{ $meta['header_color'] }}; font-size: 0.85rem;">
                        <i class="bi {{ $meta['icon'] }}"></i>
                        <span>{{ $meta['title'] }}</span>
                    </div>
                    <span class="badge rounded-pill bg-white text-dark border px-2 py-0.5 fw-bold pl-col-count" style="font-size: 0.74rem;">
                        {{ $colItems->count() }}
                    </span>
                </div>

                <div class="pl-kanban-dropzone {{ $canDrag ? 'is-droppable' : '' }}" data-status="{{ $statusKey }}">
                    @foreach($colItems as $tk)
                        @php
                            $isHigh = in_array($tk->prioritas, ['Tinggi', 'Mendesak'], true);
                            $searchStr = mb_strtolower(
                                ($tk->kode_tiket ?? '') . ' ' .
                                ($tk->judul ?? '') . ' ' .
                                ($tk->lokasi ?? '') . ' ' .
                                ($tk->jenis_layanan ?? '') . ' ' .
                                ($tk->requester->name ?? '') . ' ' .
                                ($tk->assignee->name ?? '')
                            );
                        @endphp
                        <div class="pl-kcard {{ $canDrag ? 'is-draggable' : 'is-readonly' }} {{ $isHigh ? 'is-high' : '' }}"
                             data-id="{{ $tk->id }}"
                             data-kode="{{ $tk->kode_tiket }}"
                             data-judul="{{ $tk->judul }}"
                             data-status="{{ $tk->status }}"
                             data-jenis="{{ $tk->jenis_layanan }}"
                             data-search="{{ e($searchStr) }}"
                             @if($canDrag) draggable="true" @endif>

                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5">
                                <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                    <span class="font-monospace fw-bold text-secondary" style="font-size: 0.72rem;">{{ $tk->kode_tiket }}</span>
                                    <span class="badge rounded-2 fw-semibold" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.68rem;">{{ $tk->jenis_layanan }}</span>
                                    @if($isHigh)
                                        <span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Tinggi</span>
                                    @endif
                                </div>
                                @if($canDrag)
                                    <i class="bi bi-grip-vertical text-muted opacity-50 flex-shrink-0" title="Seret kartu untuk ubah status"></i>
                                @endif
                            </div>

                            <div class="fw-bold text-dark lh-sm mb-1" style="font-size: 0.87rem;">{{ $tk->judul }}</div>

                            @if($tk->lokasi)
                                <div class="text-muted mb-1" style="font-size: 0.75rem;">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $tk->lokasi }}
                                </div>
                            @endif

                            @if($tk->deskripsi)
                                <div class="text-muted mb-2" style="font-size: 0.75rem; line-height: 1.35;">{{ \Illuminate\Support\Str::limit($tk->deskripsi, 110) }}</div>
                            @endif

                            @if($tk->lampiran)
                                <div class="mb-2">
                                    <a href="{{ route('permintaan-layanan.lampiran', $tk->id) }}" target="_blank" class="d-inline-flex align-items-center gap-1 text-decoration-none fw-semibold" style="color: #046B26; font-size: 0.74rem;">
                                        <i class="bi bi-paperclip"></i>Lihat Lampiran
                                    </a>
                                </div>
                            @endif

                            <div class="pl-kcard-result {{ $tk->catatan_penyelesaian ? '' : 'd-none' }}">
                                <strong>Hasil:</strong> <span class="pl-result-text">{{ $tk->catatan_penyelesaian }}</span>
                            </div>

                            <div class="pl-kcard-meta mt-2 pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                <div class="text-truncate" style="font-size: 0.73rem; color: #475569;">
                                    @if($roleMode === 'requester')
                                        <i class="bi bi-person-gear me-1" style="color: #046B26;"></i>{{ $tk->assignee->name ?? '-' }}
                                    @else
                                        <i class="bi bi-person me-1" style="color: #046B26;"></i>{{ $tk->requester->name ?? '-' }}
                                        @if(!empty($tk->requester->unit))
                                            <span class="text-muted">({{ $tk->requester->unit }})</span>
                                        @endif
                                    @endif
                                </div>
                                <span class="text-muted text-nowrap" style="font-size: 0.70rem;">
                                    {{ $tk->created_at?->translatedFormat('d M, H:i') }}
                                </span>
                            </div>

                            @if($canDrag)
                                <div class="pl-kcard-actions mt-2 pt-2 border-top d-flex align-items-center gap-1.5 {{ $tk->status === 'Selesai' ? 'd-none' : '' }}">
                                    <button type="button"
                                            class="btn btn-sm text-white fw-semibold flex-grow-1 py-1 rounded-2 btn-quick-move {{ $tk->status !== 'Menunggu' ? 'd-none' : '' }}"
                                            style="background-color: #046B26; border-color: #046B26; font-size: 0.74rem;"
                                            data-target="Sedang Ditangani">
                                        <i class="bi bi-play-fill me-1"></i>Mulai
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm fw-semibold flex-grow-1 py-1 rounded-2 btn-quick-complete"
                                            style="background-color: {{ $tk->status === 'Sedang Ditangani' ? '#046B26' : '#ffffff' }}; color: {{ $tk->status === 'Sedang Ditangani' ? '#ffffff' : '#046B26' }}; border: 1px solid #046B26; font-size: 0.74rem;">
                                        <i class="bi bi-check2-circle me-1"></i>Selesaikan
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="pl-kanban-empty {{ $colItems->isNotEmpty() ? 'd-none' : '' }}">
                        <span>Belum ada tiket</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- TABLE VIEW (ALTERNATIF) -->
<div class="pl-table-wrap d-none" data-board-id="{{ $boardId }}">
    <div class="table-responsive">
        <table class="table pl-table align-middle">
            <thead>
                <tr>
                    <th class="py-2.5 px-3" style="width: 135px; background-color: #046B26 !important; color: #fff !important;">Tiket &amp; Waktu</th>
                    <th class="py-2.5 px-3" style="min-width: 250px; background-color: #046B26 !important; color: #fff !important;">Keluhan &amp; Lokasi</th>
                    <th class="py-2.5 px-3" style="min-width: 185px; background-color: #046B26 !important; color: #fff !important;">{{ $roleMode === 'requester' ? 'Staf LPTI Tujuan' : 'Pemohon' }}</th>
                    <th class="py-2.5 text-center" style="width: 145px; background-color: #046B26 !important; color: #fff !important;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activeTickets as $tk)
                    @php
                        $isHigh = in_array($tk->prioritas, ['Tinggi', 'Mendesak'], true);
                        $searchStr = mb_strtolower(($tk->kode_tiket ?? '') . ' ' . ($tk->judul ?? '') . ' ' . ($tk->lokasi ?? '') . ' ' . ($tk->jenis_layanan ?? '') . ' ' . ($tk->requester->name ?? '') . ' ' . ($tk->assignee->name ?? ''));
                    @endphp
                    <tr class="pl-trow" data-id="{{ $tk->id }}" data-jenis="{{ $tk->jenis_layanan }}" data-search="{{ e($searchStr) }}">
                        <td class="px-3 text-nowrap">
                            <div class="fw-bold font-monospace text-dark" style="font-size: 0.80rem;">{{ $tk->kode_tiket }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $tk->created_at?->translatedFormat('d M Y, H:i') }}</div>
                        </td>
                        <td class="px-3">
                            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                <span class="badge rounded-2 fw-semibold" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.70rem;">{{ $tk->jenis_layanan }}</span>
                                @if($isHigh)<span class="pl-urgent-tag"><i class="bi bi-exclamation-circle-fill"></i>Tinggi</span>@endif
                            </div>
                            <div class="fw-bold text-dark">{{ $tk->judul }}</div>
                            @if($tk->lokasi)<div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ $tk->lokasi }}</div>@endif
                            @if($tk->catatan_penyelesaian)
                                <div class="mt-1 p-1.5 rounded-2 small" style="background-color: #E8F5EC; color: #034418; font-size: 0.75rem;">
                                    <strong>Hasil:</strong> {{ $tk->catatan_penyelesaian }}
                                </div>
                            @endif
                        </td>
                        <td class="px-3">
                            @if($roleMode === 'requester')
                                <div class="fw-semibold text-dark">{{ $tk->assignee->name ?? '-' }}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->assignee->jabatan ?: 'LPTI' }}</div>
                            @else
                                <div class="fw-semibold text-dark">{{ $tk->requester->name ?? '-' }}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $tk->requester->unit ?: '-' }}</div>
                            @endif
                        </td>
                        <td class="text-center pl-trow-status">
                            @if($tk->status === 'Menunggu')
                                <span class="pl-status pl-status-wait"><i class="bi bi-clock"></i>Menunggu</span>
                            @elseif($tk->status === 'Sedang Ditangani')
                                <span class="pl-status pl-status-active"><i class="bi bi-play-circle-fill"></i>Ditangani</span>
                            @else
                                <span class="pl-status pl-status-done"><i class="bi bi-check2-circle"></i>Selesai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-5 text-muted">Belum ada data tiket layanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
