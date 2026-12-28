<div class="card card-table mb-5" id="tableCardContainer">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                {{ ($isLeader ?? false) ? 'Daftar Kinerja Anggota Tim Penempatan OTK (2024 - 2029)' : 'Kinerja Individu Penempatan OTK (2024 - 2029)' }}
            </h5>
            <small class="text-muted">Periode Pemantauan: <strong class="text-dark">{{ $namaBulanIndonesia }} {{ $tahun }}</strong> &bull; Diurutkan Berdasarkan Penempatan Resmi OTK</small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($hasHierarchy ?? false)
                <div class="btn-group btn-group-sm" role="group" aria-label="Kontrol Hierarki OTK">
                    <button type="button" id="btnExpandAllOtk" class="btn btn-outline-success fw-semibold px-2.5 py-1" style="font-size: 0.76rem; border-color: #cbd5e1;" title="Buka semua dropdown sub-staff">
                        <i class="bi bi-arrows-expand me-1"></i>Buka Semua
                    </button>
                    <button type="button" id="btnCollapseAllOtk" class="btn btn-outline-secondary fw-semibold px-2.5 py-1" style="font-size: 0.76rem; border-color: #cbd5e1;" title="Tutup semua dropdown sub-staff">
                        <i class="bi bi-arrows-collapse me-1"></i>Tutup Semua
                    </button>
                </div>
            @endif
            <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill fw-semibold" style="font-size: 0.8rem;">
                {{ count($pegawaiData) }} {{ ($isLeader ?? false) ? 'Staff Terdaftar' : 'Staff' }}
            </span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 pemantauan-table" style="font-size: 0.84rem;">
            <thead>
                <!-- Row 1: Header Grup Kolaborasi Warna UIS (#046B26 & #FED802) -->
                <tr class="text-center align-middle">
                    <th rowspan="2" class="text-center py-3" style="width: 65px; background-color: #046B26 !important; color: #ffffff !important; border: 1px solid #03541e;">No</th>
                    <th rowspan="2" class="text-start py-3" style="min-width: 300px; background-color: #046B26 !important; color: #ffffff !important; border: 1px solid #03541e;">Staff</th>
                    <th colspan="2" class="text-center py-2 fw-bold" style="background-color: #FED802 !important; color: #034418 !important; border: 1px solid #e5c100;">
                        Bulan {{ $namaBulanIndonesia }} {{ $tahun }}
                    </th>
                    <th colspan="4" class="text-center py-2 fw-bold" style="background-color: #024B1A !important; color: #ffffff !important; border: 1px solid #023b15;">
                        Tahun Kinerja Berjalan ({{ $tahun }})
                    </th>
                    <th rowspan="2" class="text-center py-3" style="width: 140px; background-color: #046B26 !important; color: #ffffff !important; border: 1px solid #03541e;">Aksi</th>
                </tr>
                <!-- Row 2: Sub-Header Kolom (Palet Harmonis UIS: Cream Gold & Botanical Mist) -->
                <tr class="text-center align-middle" style="font-size: 0.76rem;">
                    <th class="py-2 fw-semibold" style="min-width: 105px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Jum. Kegiatan</th>
                    <th class="py-2 fw-semibold" style="min-width: 145px; background-color: #FEF9C3 !important; color: #034418 !important; border: 1px solid #fde047;">Jum. Jam Kerja</th>
                    <th class="py-2 fw-semibold" style="min-width: 75px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Total</th>
                    <th class="py-2 fw-semibold" style="min-width: 85px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Rutinitas</th>
                    <th class="py-2 fw-semibold" style="min-width: 95px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Kepanitiaan</th>
                    <th class="py-2 fw-semibold" style="min-width: 85px; background-color: #E8F5EC !important; color: #046B26 !important; border: 1px solid #c6e6d0;">Insidental</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pegawaiData as $index => $row)
                    @php
                        $pegawai = $row['pegawai'];
                        $hasActivities = $row['jum_kegiatan_bulan'] > 0;
                        $treeLevel = $row['tree_level'] ?? 0;
                        $hasChildren = $row['has_children'] ?? false;
                        $descendantCount = $row['descendant_count'] ?? 0;
                        $parentId = $row['parent_id'] ?? '';
                        $ancestorIds = $row['ancestor_ids'] ?? '';
                        $treeNumber = $row['tree_number'] ?? $loop->iteration;
                        $indentPx = $treeLevel * 28;
                    @endphp
                    <tr class="pegawai-main-row otk-row otk-level-{{ min($treeLevel, 4) }} {{ $treeLevel > 0 ? 'd-none' : '' }} {{ $hasChildren ? 'otk-parent-row' : '' }}"
                        id="row-pegawai-{{ $pegawai->id }}"
                        data-user-id="{{ $pegawai->id }}"
                        data-parent-id="{{ $parentId }}"
                        data-ancestors="{{ $ancestorIds }}"
                        data-level="{{ $treeLevel }}"
                        data-has-children="{{ $hasChildren ? '1' : '0' }}">
                        <!-- No Urut OTK -->
                        <td class="text-center fw-bold {{ $treeLevel > 0 ? 'text-secondary' : 'text-muted' }}" style="font-size: {{ $treeLevel > 0 ? '0.75rem' : '0.84rem' }};">
                            {{ $treeNumber }}
                        </td>

                        <!-- Profil Pegawai & Jabatan OTK -->
                        <td>
                            <div class="d-flex align-items-center" style="padding-left: {{ $indentPx }}px;">
                                @if($treeLevel > 0)
                                    <span class="otk-tree-branch me-2 flex-shrink-0" aria-hidden="true"></span>
                                @endif

                                @if($hasChildren)
                                    <button type="button"
                                            class="btn-otk-toggle me-2 flex-shrink-0"
                                            data-target-id="{{ $pegawai->id }}"
                                            aria-expanded="false"
                                            title="Tampilkan / Sembunyikan Sub-Staff ({{ $descendantCount }} orang)">
                                        <i class="bi bi-chevron-right otk-chevron"></i>
                                    </button>
                                @elseif($hasHierarchy ?? false)
                                    <span class="otk-toggle-spacer me-2 flex-shrink-0"></span>
                                @endif

                                <!-- Avatar Circle -->
                                <div class="avatar-circle rounded-circle text-white d-flex align-items-center justify-content-center fw-bold shadow-xs flex-shrink-0 me-3" 
                                     style="width: {{ $treeLevel > 0 ? '34px' : '38px' }}; height: {{ $treeLevel > 0 ? '34px' : '38px' }}; min-width: {{ $treeLevel > 0 ? '34px' : '38px' }}; font-size: {{ $treeLevel > 0 ? '11.5px' : '12.5px' }}; background-color: {{ $row['avatar_color'] }}; margin-right: 12px !important;">
                                    {{ $row['avatar_initial'] }}
                                </div>
                                <div class="lh-sm">
                                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                                        <span class="fw-bold text-dark">{{ $pegawai->name }}</span>
                                        @if($hasChildren)
                                            <button type="button"
                                                    class="badge otk-sub-badge btn-otk-toggle border-0"
                                                    data-target-id="{{ $pegawai->id }}"
                                                    title="Klik untuk melihat {{ $descendantCount }} sub-staff di bawah {{ $pegawai->name }}">
                                                <i class="bi bi-diagram-3 me-1"></i>{{ $descendantCount }} Sub-Staff
                                                <i class="bi bi-chevron-down ms-1 otk-badge-chevron"></i>
                                            </button>
                                        @endif
                                        @if(!empty($row['izin_hari_ini']))
                                            @php
                                                $izJenis = $row['izin_hari_ini']['jenis'];
                                                $izClass = match($izJenis) {
                                                    'Sakit' => 'bg-primary-subtle text-primary border-primary-subtle',
                                                    'Dinas Luar' => 'bg-success-subtle text-success border-success-subtle',
                                                    'Cuti' => 'bg-info-subtle text-info border-info-subtle',
                                                    default => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                                };
                                            @endphp
                                            <span class="badge border rounded-pill px-2 py-0.5 fw-semibold {{ $izClass }}"
                                                  style="font-size: 0.68rem;"
                                                  title="{{ $izJenis }} hari ini: {{ $row['izin_hari_ini']['keterangan'] }}">
                                                <i class="bi bi-calendar-x me-1"></i>{{ $izJenis }} Hari Ini
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-dark small fw-semibold" style="font-size: 0.77rem; color: #15432D !important;">
                                        {{ $pegawai->jabatan ?: 'Staf' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.70rem;">
                                        {{ $pegawai->unit ?: 'Universitas Ibnu Sina' }} &bull; NUPTK/NUP: {{ $pegawai->nidn ?: '-' }}
                                        @if(($row['sakit_bulan'] ?? 0) > 0 || ($row['izin_bulan'] ?? 0) > 0)
                                            &bull;
                                            @if(($row['sakit_bulan'] ?? 0) > 0)
                                                <span class="text-primary fw-semibold">Sakit: {{ $row['sakit_bulan'] }}h</span>
                                            @endif
                                            @if(($row['izin_bulan'] ?? 0) > 0)
                                                <span class="text-warning-emphasis fw-semibold {{ ($row['sakit_bulan'] ?? 0) > 0 ? 'ms-1' : '' }}">Izin: {{ $row['izin_bulan'] }}h</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Bulan Ini: Jum Kegiatan -->
                        <td class="text-center">
                            @if($hasActivities)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 fw-bold" style="font-size: 0.82rem;">
                                    {{ $row['jum_kegiatan_bulan'] }}
                                </span>
                            @else
                                <span class="text-muted fw-medium small">0</span>
                            @endif
                        </td>

                        <!-- Bulan Ini: Jum Jam Kerja (Poin B: Hanya status Disetujui / Selesai, satuan jam & menit) -->
                        <td class="text-center">
                            @if(($row['detik_bulan'] ?? 0) > 0 || $row['jam_kerja_bulan'] > 0)
                                <span class="badge bg-light text-dark border px-2.5 py-1.5 fw-bold text-nowrap" style="font-size: 0.80rem;" title="Total jam kerja resmi dari kegiatan yang telah disetujui ({{ number_format($row['jam_kerja_bulan'], 1, ',', '.') }} jam)">
                                    <i class="bi bi-clock me-1" style="color: #046B26;"></i>{{ $row['jam_kerja_bulan_label'] ?? (number_format($row['jam_kerja_bulan'], 1, ',', '.') . ' jam') }}
                                </span>
                            @else
                                <span class="text-muted small">0 jam</span>
                            @endif
                            @if(($row['pending_bulan'] ?? 0) > 0)
                                <div class="mt-1" style="font-size: 0.68rem; color: #b45309; font-weight: 600;" title="Belum masuk jam kerja resmi sebelum divalidasi atasan">
                                    {{ $row['pending_bulan'] }} menunggu validasi
                                </div>
                            @endif
                        </td>

                        <!-- Tahun Berjalan: Total -->
                        <td class="text-center fw-bold text-dark">
                            {{ $row['total_tahunan'] }}
                        </td>

                        <!-- Tahun Berjalan: Rutin / Utama -->
                        <td class="text-center text-secondary fw-semibold">
                            {{ $row['rutin_tahunan'] }}
                        </td>

                        <!-- Tahun Berjalan: Kepanitiaan -->
                        <td class="text-center text-secondary fw-semibold">
                            {{ $row['kepanitiaan_tahunan'] }}
                        </td>

                        <!-- Tahun Berjalan: Insidental -->
                        <td class="text-center text-secondary fw-semibold">
                            {{ $row['insidentil_tahunan'] }}
                        </td>

                        <!-- Aksi: Tombol Menuju Halaman Detail & Validasi -->
                        <td class="text-center">
                            <a href="{{ route('pemantauan-staff.detail', ['id' => $pegawai->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" 
                               class="btn btn-sm text-white d-inline-flex align-items-center gap-1.5 px-2.5 py-1.5 rounded-2 shadow-xs text-decoration-none" 
                               style="font-size: 0.78rem; background-color: #046B26; border-color: #046B26; white-space: nowrap;"
                               title="Buka halaman rincian pekerjaan & validasi {{ $pegawai->name }}">
                                <i class="bi bi-journal-text me-1.5"></i>
                                <span class="btn-text">Rincian &amp; Validasi</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <div class="text-muted">
                                <i class="bi bi-diagram-3 display-4 d-block mb-3 text-secondary"></i>
                                <h6 class="fw-bold">Tidak ada staf dalam penempatan OTK ini</h6>
                                <p class="small mb-0">Coba ubah filter atasan, bidang koordinasi, atau kata kunci pencarian.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
