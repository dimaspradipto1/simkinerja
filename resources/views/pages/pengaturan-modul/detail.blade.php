@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs"
             style="width: 48px; height: 48px; background-color: {{ $module['icon_bg'] }}; color: {{ $module['icon_color'] }}; font-size: 1.35rem;">
            <i class="bi {{ $module['icon'] }}"></i>
        </div>
        <div>
            <h1 class="fw-bold mb-0" style="color: #046B26; font-size: 1.45rem; letter-spacing: -0.3px;">
                Atur Akses Modul · {{ $module['name'] }}
            </h1>
            <nav>
                <ol class="breadcrumb mb-0 mt-1" style="font-size: 0.82rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('pengaturan-modul.index') }}">Pengaturan Modul &amp; Akses</a></li>
                    <li class="breadcrumb-item active">{{ $module['name'] }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <a href="{{ route('pengaturan-modul.index') }}" class="btn btn-sm btn-outline-secondary bg-white text-dark fw-semibold px-3 py-2 rounded-2 border" style="border-color: #cbd5e1; font-size: 0.83rem;">
        <i class="bi bi-arrow-left me-1.5"></i>Kembali ke Daftar Modul
    </a>
</div>

<form action="{{ route('pengaturan-modul.save-access', $module['code']) }}" method="POST" id="formModuleAccess">
    @csrf

    <!-- Card 1: Kebijakan Mode Akses -->
    <div class="card border shadow-xs rounded-3 bg-white mb-4" style="border-color: #e2e8f0 !important;">
        <div class="card-body p-4">
            <div class="row g-3 align-items-center justify-content-between">
                <div class="col-lg-8">
                    <div class="fw-bold text-dark mb-2" style="font-size: 0.92rem;">Mode Akses Modul</div>
                    <div class="d-flex flex-wrap gap-3">
                        <label class="d-flex align-items-start gap-2.5 p-3 rounded-2 border flex-grow-1" style="cursor: pointer; min-width: 240px; border-color: {{ $module['access_mode'] === 'all' ? '#046B26' : '#cbd5e1' }} !important; background-color: {{ $module['access_mode'] === 'all' ? '#f0fdf4' : '#ffffff' }};" id="labelModeAll">
                            <input type="radio" name="access_mode" value="all" class="form-check-input mt-1" id="radioModeAll" {{ $module['access_mode'] === 'all' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.86rem;">Semua Pengguna Aktif OTK</div>
                                <div class="text-muted" style="font-size: 0.76rem;">Seluruh {{ $users->count() }} staf aktif otomatis dapat melihat &amp; membuka modul ini.</div>
                            </div>
                        </label>

                        <label class="d-flex align-items-start gap-2.5 p-3 rounded-2 border flex-grow-1" style="cursor: pointer; min-width: 240px; border-color: {{ $module['access_mode'] === 'restricted' ? '#046B26' : '#cbd5e1' }} !important; background-color: {{ $module['access_mode'] === 'restricted' ? '#f0fdf4' : '#ffffff' }};" id="labelModeRestricted">
                            <input type="radio" name="access_mode" value="restricted" class="form-check-input mt-1" id="radioModeRestricted" {{ $module['access_mode'] === 'restricted' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.86rem;">Hanya Pengguna / Unit Terpilih</div>
                                <div class="text-muted" style="font-size: 0.76rem;">Hanya staf OTK yang dicentang di bawah (+ Admin) yang bisa mengakses modul ini.</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="col-lg-4 d-flex flex-column align-items-lg-end gap-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="switchModulActive"
                               {{ $module['is_active'] ? 'checked' : '' }} {{ $module['code'] === 'simkinerja' ? 'disabled' : '' }}>
                        @if($module['code'] === 'simkinerja')
                            <input type="hidden" name="is_active" value="1">
                        @endif
                        <label class="form-check-label fw-semibold small text-dark" for="switchModulActive">Modul Aktif di Portal</label>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-2 px-2.5 py-1.5 fw-semibold" id="selectedSummaryBadge" style="background-color: #FEF9C3; color: #034418; border: 1px solid #fde047; font-size: 0.78rem;">
                            <span id="selectedUsersCount">{{ count($allowedUserIds) }}</span> / {{ $users->count() }} staf dipilih
                        </span>
                        <button type="submit" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-2" style="background-color: #046B26; border-color: #046B26;">
                            <i class="bi bi-check2-circle me-1"></i>Simpan Akses
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Daftar Staf Berbasis Struktur OTK -->
    <div class="card border shadow-xs rounded-3 bg-white overflow-hidden" style="border-color: #e2e8f0 !important;" id="otkStaffAccessCard">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <div class="row g-2 align-items-center justify-content-between">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" id="searchOtkStaff" class="form-control" placeholder="Cari nama, jabatan, username, NUP...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select id="filterOtkUnit" class="form-select form-select-sm fw-semibold">
                        <option value="all">Semua Unit OTK ({{ $unitNames->count() }} Unit)</option>
                        @foreach($unitNames as $uName)
                            <option value="{{ $uName }}">{{ $uName }} ({{ $groupedUnits[$uName]->count() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 text-md-end d-flex justify-content-md-end gap-1.5">
                    <button type="button" id="btnCheckAllVisible" class="btn btn-sm btn-outline-success fw-semibold px-2.5" style="border-color: #046B26; color: #046B26; font-size: 0.78rem;">
                        <i class="bi bi-check2-square me-1"></i>Pilih Terlihat
                    </button>
                    <button type="button" id="btnUncheckAllVisible" class="btn btn-sm btn-outline-secondary fw-semibold px-2.5" style="font-size: 0.78rem;">
                        <i class="bi bi-square me-1"></i>Kosongkan
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.84rem;" id="tableOtkAccess">
                <thead>
                    <tr style="background-color: #046B26; color: #ffffff;">
                        <th class="py-2.5 px-3 text-center" style="width: 48px; background-color: #046B26 !important; color: #fff !important;">Pilih</th>
                        <th class="py-2.5 px-3" style="background-color: #046B26 !important; color: #fff !important;">Nama Staff &amp; Jabatan OTK</th>
                        <th class="py-2.5 px-3" style="width: 220px; background-color: #046B26 !important; color: #fff !important;">Username / Email</th>
                        <th class="py-2.5 px-3 text-center" style="width: 140px; background-color: #046B26 !important; color: #fff !important;">NUP / NIDN</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groupedUnits as $unitLabel => $unitUsers)
                        @php
                            $unitKey = md5($unitLabel);
                            $unitSelectedCount = $unitUsers->filter(fn ($u) => in_array((int) $u->id, $allowedUserIds, true))->count();
                        @endphp
                        <!-- Unit OTK Group Header -->
                        <tr class="otk-unit-header" data-unit="{{ $unitLabel }}" data-unit-key="{{ $unitKey }}" style="background-color: #E8F5EC; border-top: 2px solid #c6e6d0; border-bottom: 1px solid #c6e6d0;">
                            <td class="text-center py-2 px-3">
                                <input type="checkbox" class="form-check-input check-unit-all"
                                       data-unit-key="{{ $unitKey }}"
                                       {{ $unitSelectedCount === $unitUsers->count() && $unitUsers->count() > 0 ? 'checked' : '' }}
                                       title="Pilih / lepas semua staf di unit {{ $unitLabel }}"
                                       style="cursor: pointer; width: 17px; height: 17px;">
                            </td>
                            <td colspan="3" class="py-2 px-3">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="fw-bold" style="color: #046B26; font-size: 0.86rem;">
                                        <i class="bi bi-building me-1.5"></i>{{ $unitLabel }}
                                    </div>
                                    <span class="badge rounded-pill px-2.5 py-1 fw-semibold unit-counter-badge" data-unit-key="{{ $unitKey }}" style="background-color: #ffffff; color: #046B26; border: 1px solid #bbf7d0; font-size: 0.74rem;">
                                        <span class="unit-selected-num">{{ $unitSelectedCount }}</span> / {{ $unitUsers->count() }} dipilih
                                    </span>
                                </div>
                            </td>
                        </tr>

                        @foreach($unitUsers as $u)
                            @php
                                $isChecked = in_array((int) $u->id, $allowedUserIds, true);
                                $rolesLower = strtolower((string) ($u->roles ?? ''));
                                $isAdminUser = str_contains($rolesLower, 'superadmin') || str_contains($rolesLower, 'admin');
                                $searchStr = mb_strtolower(($u->name ?? '') . ' ' . ($u->jabatan ?? '') . ' ' . ($u->username ?? '') . ' ' . ($u->email ?? '') . ' ' . ($u->nidn ?? '') . ' ' . $unitLabel);
                            @endphp
                            <tr class="otk-staff-row" data-unit="{{ $unitLabel }}" data-unit-key="{{ $unitKey }}" data-search="{{ e($searchStr) }}">
                                <td class="text-center px-3">
                                    <input type="checkbox" name="user_ids[]" value="{{ $u->id }}"
                                           class="form-check-input check-staff-item"
                                           data-unit-key="{{ $unitKey }}"
                                           {{ $isChecked ? 'checked' : '' }}
                                           style="cursor: pointer; width: 16px; height: 16px;">
                                </td>
                                <td class="px-3">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold text-dark">{{ $u->name }}</span>
                                        @if($isAdminUser)
                                            <span class="badge rounded-2 px-1.5 py-0.5 fw-semibold" style="background-color: #f1f5f9; color: #475569; font-size: 0.68rem;">Admin (Akses Otomatis)</span>
                                        @endif
                                    </div>
                                    <div class="text-muted small" style="font-size: 0.77rem;">
                                        {{ $u->jabatan ?: 'Staf' }}
                                        @if(!empty($u->supervisor_name))
                                            &bull; Atasan: {{ $u->supervisor_name }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3">
                                    <div class="font-monospace small text-dark">{{ $u->username ?: '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $u->email }}</div>
                                </td>
                                <td class="text-center text-muted small">
                                    {{ $u->nidn ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-light py-3 px-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-muted">
                <i class="bi bi-info-circle me-1"></i>Super Admin &amp; Admin selalu memiliki akses penuh ke seluruh modul.
            </div>
            <button type="submit" class="btn btn-sm text-white fw-semibold px-4 py-2 rounded-2" style="background-color: #046B26; border-color: #046B26;">
                <i class="bi bi-check2-circle me-1"></i>Simpan Pengaturan Akses
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radioAll = document.getElementById('radioModeAll');
    const radioRestricted = document.getElementById('radioModeRestricted');
    const labelAll = document.getElementById('labelModeAll');
    const labelRestricted = document.getElementById('labelModeRestricted');
    const searchInput = document.getElementById('searchOtkStaff');
    const unitFilter = document.getElementById('filterOtkUnit');
    const selectedCountEl = document.getElementById('selectedUsersCount');

    function syncModeStyles() {
        const isAll = radioAll && radioAll.checked;
        if (labelAll) {
            labelAll.style.borderColor = isAll ? '#046B26' : '#cbd5e1';
            labelAll.style.backgroundColor = isAll ? '#f0fdf4' : '#ffffff';
        }
        if (labelRestricted) {
            labelRestricted.style.borderColor = !isAll ? '#046B26' : '#cbd5e1';
            labelRestricted.style.backgroundColor = !isAll ? '#f0fdf4' : '#ffffff';
        }
    }

    function updateCounters() {
        const allStaffBoxes = document.querySelectorAll('.check-staff-item');
        let totalChecked = 0;
        const unitTotals = {};
        const unitChecked = {};

        allStaffBoxes.forEach(cb => {
            const uKey = cb.getAttribute('data-unit-key');
            unitTotals[uKey] = (unitTotals[uKey] || 0) + 1;
            if (cb.checked) {
                totalChecked++;
                unitChecked[uKey] = (unitChecked[uKey] || 0) + 1;
            }
        });

        if (selectedCountEl) selectedCountEl.textContent = totalChecked;

        document.querySelectorAll('.check-unit-all').forEach(ucb => {
            const uKey = ucb.getAttribute('data-unit-key');
            const tot = unitTotals[uKey] || 0;
            const chk = unitChecked[uKey] || 0;
            ucb.checked = (tot > 0 && chk === tot);
            ucb.indeterminate = (chk > 0 && chk < tot);

            const badge = document.querySelector(`.unit-counter-badge[data-unit-key="${uKey}"] .unit-selected-num`);
            if (badge) badge.textContent = chk;
        });
    }

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const uVal = unitFilter?.value || 'all';
        const visibleUnitKeys = new Set();

        document.querySelectorAll('tr.otk-staff-row').forEach(row => {
            const rUnit = row.getAttribute('data-unit');
            const rSearch = (row.getAttribute('data-search') || '').toLowerCase();
            const matchUnit = (uVal === 'all' || rUnit === uVal);
            const matchSearch = (!q || rSearch.includes(q));
            const show = matchUnit && matchSearch;
            row.classList.toggle('d-none', !show);
            if (show) visibleUnitKeys.add(row.getAttribute('data-unit-key'));
        });

        document.querySelectorAll('tr.otk-unit-header').forEach(hdr => {
            const uKey = hdr.getAttribute('data-unit-key');
            hdr.classList.toggle('d-none', !visibleUnitKeys.has(uKey));
        });
    }

    if (radioAll) radioAll.addEventListener('change', syncModeStyles);
    if (radioRestricted) radioRestricted.addEventListener('change', syncModeStyles);

    document.querySelectorAll('.check-unit-all').forEach(ucb => {
        ucb.addEventListener('change', function () {
            const uKey = this.getAttribute('data-unit-key');
            const checked = this.checked;
            document.querySelectorAll(`tr.otk-staff-row:not(.d-none) .check-staff-item[data-unit-key="${uKey}"]`).forEach(cb => {
                cb.checked = checked;
            });
            if (radioRestricted) {
                radioRestricted.checked = true;
                syncModeStyles();
            }
            updateCounters();
        });
    });

    document.querySelectorAll('.check-staff-item').forEach(cb => {
        cb.addEventListener('change', function () {
            if (radioRestricted) {
                radioRestricted.checked = true;
                syncModeStyles();
            }
            updateCounters();
        });
    });

    document.getElementById('btnCheckAllVisible')?.addEventListener('click', function () {
        document.querySelectorAll('tr.otk-staff-row:not(.d-none) .check-staff-item').forEach(cb => cb.checked = true);
        if (radioRestricted) {
            radioRestricted.checked = true;
            syncModeStyles();
        }
        updateCounters();
    });

    document.getElementById('btnUncheckAllVisible')?.addEventListener('click', function () {
        document.querySelectorAll('tr.otk-staff-row:not(.d-none) .check-staff-item').forEach(cb => cb.checked = false);
        if (radioRestricted) {
            radioRestricted.checked = true;
            syncModeStyles();
        }
        updateCounters();
    });

    if (searchInput) searchInput.addEventListener('input', applyFilter);
    if (unitFilter) unitFilter.addEventListener('change', applyFilter);

    syncModeStyles();
    updateCounters();
});
</script>
@endpush
