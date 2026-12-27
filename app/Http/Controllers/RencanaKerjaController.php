<?php

namespace App\Http\Controllers;

use App\Http\Requests\RencanaKerjaRequest;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\PeriodeAkademik;
use App\Models\RencanaKerja;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use RealRashid\SweetAlert\Facades\Alert;
use Yajra\DataTables\Facades\DataTables;

class RencanaKerjaController extends Controller
{
    use \App\Traits\ManagesKegiatanLifecycle;

    protected string $attachmentFolder = 'rencana_kerja';

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $authUser = Auth::user();

        // Otomatis auto-stop tugas yang telah mencapai batas target jam estimasi selesai
        Kegiatan::autoStopExpiredTasks();

        if ($request->ajax()) {
            $query = Kegiatan::with([
                'user',
                'periodeAkademik',
                'taggedUsers',
                'milestones',
                'subKegiatans' => function ($sq) {
                    $sq->with(['user', 'taggedUsers', 'milestones'])
                       ->orderByRaw('COALESCE(tanggal_mulai, estimasi_tanggal_mulai, DATE(created_at)) asc')
                       ->orderBy('id', 'asc');
                },
            ]);

            // Hanya tampilkan Kegiatan Utama (Induk) sebagai baris utama;
            // seluruh Sub-Kegiatan tampil di dalam dropdown induknya (meski beda tanggal).
            $query->where(function ($q) {
                $q->whereNull('parent_id')
                  ->orWhereDoesntHave('parent');
            });

            if ($request->filled('jabatan') && $request->jabatan !== '__own__') {
                if ($request->jabatan === '__all__' || $request->jabatan === 'all') {
                    // Tampilkan semua jabatan (hanya jika eksplisit dipilih opsi "Semua Jabatan")
                } else {
                    $targetJabatan = $request->jabatan;
                    $targetUpper = strtoupper(trim($targetJabatan));
                    $query->whereHas('user', function ($qu) use ($targetUpper, $targetJabatan) {
                        if (str_contains($targetUpper, 'KEPALA') || str_contains($targetUpper, 'MANAJEMEN')) {
                            $qu->where('jabatan', 'like', '%KEPALA LPTI%');
                        } elseif (str_contains($targetUpper, 'SISTEM INFORMASI') || str_contains($targetUpper, 'PENGEMBANGAN SISTEM')) {
                            $qu->where('jabatan', 'like', '%PENGEMBANGAN SISTEM INFORMASI%');
                        } elseif (str_contains($targetUpper, 'INFRASTRUKTUR') || str_contains($targetUpper, 'JARINGAN')) {
                            $qu->where(function ($qj) {
                                $qj->where('jabatan', 'like', '%INFRASTRUKTUR%')
                                   ->orWhere('jabatan', 'like', '%JARINGAN%');
                            });
                        } elseif (str_contains($targetUpper, 'PROGRAMMER') || str_contains($targetUpper, 'PEMELIHARAAN')) {
                            $qu->where('jabatan', 'like', '%PROGRAMMER%');
                        } elseif (str_contains($targetUpper, 'TROUBLESHOOTING') || str_contains($targetUpper, 'DUKUNGAN TEKNIS') || str_contains($targetUpper, 'HELPDESK')) {
                            $qu->where('jabatan', 'like', '%TROUBLESHOOTING%');
                        } else {
                            $qu->where('jabatan', $targetJabatan)
                               ->orWhere('jabatan', 'like', '%' . $targetJabatan . '%');
                        }
                    });
                }
            } else {
                // Default: jika kriteria checklist untuk jabatan tidak dipilih, tampilkan data sendiri (user login + tagged)
                if ($authUser) {
                    $query->where(function ($q) use ($authUser) {
                        $q->where('user_id', $authUser->id)
                          ->orWhereHas('taggedUsers', function ($qu) use ($authUser) {
                              $qu->where('users.id', $authUser->id);
                          });
                    });
                }
            }

            if ($request->filled('kategori')) {
                $katFilter = $request->kategori;
                if ($katFilter === 'Rencana Kerja' || $katFilter === 'Rutin' || $katFilter === 'Rutinitas') {
                    $query->where(function($q) {
                        $q->where('kategori', 'Rencana Kerja')
                          ->orWhere('kategori', 'Rutin')
                          ->orWhere('kategori', 'Rutinitas')
                          ->orWhereNull('kategori');
                    });
                } elseif ($katFilter === 'Insidentil') {
                    $query->where(function($q) {
                        $q->where('kategori', 'like', '%insidentil%')
                          ->orWhere('kategori', 'like', '%insidental%');
                    });
                } elseif ($katFilter === 'Kepanitiaan') {
                    $query->where(function($q) {
                        $q->where('kategori', 'like', '%panitia%')
                          ->orWhere('kategori', 'like', '%kepanitiaan%');
                    });
                } else {
                    $query->where('kategori', $katFilter);
                }
            }

            $hasPinnedColumn = \Illuminate\Support\Facades\Schema::hasColumn('kegiatans', 'is_pinned');

            // Best-practice ordering:
            // 1. Kegiatan yang disematkan (Pin) selalu di paling atas
            // 2. Kegiatan atau sub-kegiatan yang sedang Berjalan diprioritaskan
            // 3. Auto-bump berdasarkan aktivitas terbaru (induk atau sub-kegiatan terakhirnya)
            // 4. Tie-breaker ID terbaru
            if ($hasPinnedColumn) {
                $query->orderByDesc('kegiatans.is_pinned');
            }
            $query->orderByRaw("
                CASE
                    WHEN kegiatans.status IN ('Proses', 'Berjalan')
                      OR EXISTS (
                          SELECT 1 FROM kegiatans AS sk_run
                          WHERE sk_run.parent_id = kegiatans.id
                            AND sk_run.status IN ('Proses', 'Berjalan')
                      )
                    THEN 1 ELSE 0
                END DESC
            ");
            $query->orderByRaw("
                GREATEST(
                    COALESCE(kegiatans.updated_at, kegiatans.created_at, '1970-01-01 00:00:00'),
                    COALESCE(
                        (SELECT MAX(COALESCE(sk.updated_at, sk.created_at))
                         FROM kegiatans AS sk
                         WHERE sk.parent_id = kegiatans.id),
                        '1970-01-01 00:00:00'
                    )
                ) DESC
            ");
            $query->orderBy('kegiatans.id', 'desc');

            $totalCount = (clone $query)->count();
            $hasSubCount = (clone $query)->has('subKegiatans')->count();
            $disetujuiCount = (clone $query)->whereIn('status', ['Disetujui', 'Selesai'])->count();
            $menungguCount = (clone $query)->where('status', 'Menunggu Validasi')->count();
            $revisiCount = (clone $query)->where('status', 'Perlu Revisi')->count();
            $ditolakCount = (clone $query)->where('status', 'Ditolak')->count();
            $prosesCount = (clone $query)->whereIn('status', ['Proses', 'Berjalan', 'Di-pause'])->count();
            $belumCount = (clone $query)->where(function($q) {
                $q->whereNull('status')->orWhere('status', 'Belum Dimulai');
            })->count();
            $percent = $totalCount > 0 ? round(($disetujuiCount / $totalCount) * 100) : 0;

            if ($request->filled('status')) {
                $statusFilter = $request->status;
                if ($statusFilter === 'has_sub') {
                    $query->has('subKegiatans');
                } else {
                    $applyStatusCondition = function ($q) use ($statusFilter) {
                        if ($statusFilter === 'Disetujui' || $statusFilter === 'Selesai') {
                            $q->whereIn('status', ['Disetujui', 'Selesai']);
                        } elseif ($statusFilter === 'Menunggu Validasi') {
                            $q->where('status', 'Menunggu Validasi');
                        } elseif ($statusFilter === 'Perlu Revisi') {
                            $q->where('status', 'Perlu Revisi');
                        } elseif ($statusFilter === 'Ditolak') {
                            $q->where('status', 'Ditolak');
                        } elseif ($statusFilter === 'Proses') {
                            $q->whereIn('status', ['Proses', 'Berjalan', 'Di-pause']);
                        } elseif ($statusFilter === 'Belum Dimulai') {
                            $q->where(function ($q2) {
                                $q2->whereNull('status')->orWhere('status', 'Belum Dimulai');
                            });
                        }
                    };

                    $query->where(function ($q) use ($applyStatusCondition) {
                        $q->where($applyStatusCondition)
                          ->orWhereHas('subKegiatans', $applyStatusCondition);
                    });
                }
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', fn ($row) => $this->renderCheckboxColumn($row, $authUser))
                ->filterColumn('kegiatan', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('uraian_tugas', 'like', "%{$keyword}%")
                          ->orWhere('kategori', 'like', "%{$keyword}%")
                          ->orWhereHas('user', function ($u) use ($keyword) {
                              $u->where('name', 'like', "%{$keyword}%")
                                ->orWhere('jabatan', 'like', "%{$keyword}%");
                          })
                          ->orWhereHas('taggedUsers', function ($tu) use ($keyword) {
                              $tu->where('name', 'like', "%{$keyword}%");
                          })
                          ->orWhereHas('subKegiatans', function ($sq) use ($keyword) {
                              $sq->where('uraian_tugas', 'like', "%{$keyword}%");
                          });
                    });
                })
                ->addColumn('jam', fn ($row) => $this->renderJamColumn($row, false))
                ->addColumn('total_jam', fn ($row) => $this->renderTotalJamColumn($row))
                ->addColumn('durasi_detik_raw', function ($row) {
                    $sec = \App\Helpers\KinerjaWaktuHelper::hitungDetikRealisasi($row);
                    if ($row->subKegiatans && $row->subKegiatans->isNotEmpty()) {
                        foreach ($row->subKegiatans as $sub) {
                            $sec += \App\Helpers\KinerjaWaktuHelper::hitungDetikRealisasi($sub);
                        }
                    }
                    return $sec;
                })
                ->addColumn('kegiatan', function ($row) use ($authUser, $hasPinnedColumn) {
                    $title = e($row->uraian_tugas);
                    $subTotal = $row->subKegiatans ? $row->subKegiatans->count() : 0;
                    $subDone = $row->subKegiatans
                        ? $row->subKegiatans->whereIn('status', ['Disetujui', 'Selesai'])->count()
                        : 0;
                    $isFinished = in_array($row->status ?? '', ['Disetujui', 'Selesai']);
                    $canManageOwn = $authUser && ($row->user_id === $authUser->id || $authUser->isAdmin());
                    $canAddSub = $canManageOwn && !$isFinished;
                    $isPinned = $hasPinnedColumn && !empty($row->is_pinned);

                    $html = '<div class="d-flex align-items-start justify-content-between gap-2 text-start">'
                        . '<div class="fw-bold text-dark fs-6 py-0.5" style="font-size: 0.88rem !important; line-height: 1.35;">'
                        . ($isPinned ? '<span class="rk-pinned-badge me-1.5" title="Kegiatan prioritas disematkan di atas"><i class="bi bi-pin-angle-fill"></i> Disematkan</span>' : '')
                        . $title
                        . '</div>';

                    if ($hasPinnedColumn && $canManageOwn && !$isFinished) {
                        $pinClass = $isPinned ? 'rk-btn-pin is-pinned' : 'rk-btn-pin';
                        $pinIcon = $isPinned ? 'bi-pin-angle-fill' : 'bi-pin-angle';
                        $pinTitle = $isPinned ? 'Lepas sematan dari atas' : 'Sematkan agar tetap di paling atas';
                        $html .= '<button type="button" class="' . $pinClass . '" data-id="' . $row->id . '" title="' . $pinTitle . '">'
                            . '<i class="bi ' . $pinIcon . '"></i>'
                            . '</button>';
                    }
                    $html .= '</div>';

                    $showDateChip = $isPinned;
                    if ($subTotal > 0 || $canAddSub || $showDateChip) {
                        $html .= '<div class="d-flex flex-wrap align-items-center gap-2 mt-1.5">';
                        if ($showDateChip) {
                            $html .= '<span class="badge rounded-pill border px-2 py-0.5 text-muted fw-normal" style="font-size: 0.71rem; background-color: #f8fafc; border-color: #cbd5e1;">'
                                . '<i class="bi bi-calendar3 me-1"></i>' . e($this->formatDateGroupLabel($row, true))
                                . '</span>';
                        }
                        if ($subTotal > 0) {
                            $html .= '<button type="button" class="rk-btn-toggle-sub" data-parent-id="' . $row->id . '" aria-expanded="false" title="Klik untuk buka/tutup daftar sub-kegiatan (' . $subDone . ' dari ' . $subTotal . ' selesai)">'
                                . '<i class="bi bi-chevron-right rk-chevron-icon"></i>'
                                . '<span>' . $subDone . '/' . $subTotal . ' Sub-Kegiatan</span>'
                                . '</button>';
                        }
                        if ($canAddSub) {
                            $createSubUrl = route('kegiatan.create', ['parent_id' => $row->id]);
                            $html .= '<a href="' . e($createSubUrl) . '" class="rk-btn-add-sub" title="Tambah detail / sub-kegiatan di bawah kegiatan ini">'
                                . '<i class="bi bi-plus-lg"></i> Tambah Detail'
                                . '</a>';
                        }
                        $html .= '</div>';
                    }

                    return $html;
                })
                ->addColumn('sub_has_running', function ($row) {
                    if (!$row->subKegiatans || $row->subKegiatans->isEmpty()) {
                        return false;
                    }
                    return $row->subKegiatans->contains(fn ($sub) => in_array($sub->status ?? '', ['Proses', 'Berjalan']));
                })
                ->addColumn('sub_rows_html', function ($row) use ($authUser) {
                    if (!$row->subKegiatans || $row->subKegiatans->isEmpty()) {
                        return '';
                    }

                    $parentId = $row->id;
                    $rowsHtml = '';
                    $totalSubs = $row->subKegiatans->count();

                    foreach ($row->subKegiatans->values() as $idx => $sub) {
                        $isLast = ($idx === $totalSubs - 1);
                        $branchClass = $isLast ? ' rk-sub-last' : '';
                        $subTitle = '<div class="rk-sub-title-wrap text-start">'
                            . '<span class="rk-tree-branch" aria-hidden="true"></span>'
                            . '<span class="rk-sub-pill">Sub</span>'
                            . '<span class="fw-semibold text-dark" style="font-size: 0.84rem; line-height: 1.35;">' . e($sub->uraian_tugas) . '</span>'
                            . '</div>';

                        $rowsHtml .= '<tr class="rk-sub-dropdown-row' . $branchClass . '" data-parent-id="' . $parentId . '">'
                            . '<td class="text-center align-middle px-1">' . $this->renderCheckboxColumn($sub, $authUser) . '</td>'
                            . '<td class="text-center align-middle small text-secondary text-nowrap px-2">' . $this->renderJamColumn($sub, true) . '</td>'
                            . '<td class="text-center align-middle small text-dark fw-medium text-nowrap px-2">' . $this->renderTotalJamColumn($sub, $this->formatDateGroupLabel($row)) . '</td>'
                            . '<td class="align-middle px-3 py-2 text-start">' . $subTitle . '</td>'
                            . '<td class="text-center align-middle px-2">' . $this->renderJenisColumn($sub) . '</td>'
                            . '<td class="text-center align-middle px-2">' . $this->renderStatusBadgeColumn($sub) . '</td>'
                            . '<td class="text-center align-middle text-nowrap px-2">' . $this->renderActionColumn($sub, $authUser) . '</td>'
                            . '</tr>';
                    }

                    return $rowsHtml;
                })
                ->addColumn('jenis', fn ($row) => $this->renderJenisColumn($row))
                ->addColumn('status_badge', fn ($row) => $this->renderStatusBadgeColumn($row))
                ->addColumn('action', fn ($row) => $this->renderActionColumn($row, $authUser))
                ->addColumn('date_group', fn ($row) => $this->formatDateGroupLabel($row))
                ->addColumn('voice_narration', function ($row) {
                    return e($row->uraian_tugas);
                })
                ->with('overall_rekap', [
                    'total' => $totalCount,
                    'has_sub' => $hasSubCount,
                    'selesai' => $disetujuiCount,
                    'menunggu_validasi' => $menungguCount,
                    'perlu_revisi' => $revisiCount,
                    'ditolak' => $ditolakCount,
                    'proses' => $prosesCount,
                    'belum' => $belumCount,
                    'percent' => $percent,
                ])
                ->rawColumns(['checkbox', 'jam', 'total_jam', 'kegiatan', 'jenis', 'status_badge', 'action', 'sub_rows_html'])
                ->make(true);
        }

        $usersQuery = User::whereNotNull('jabatan')
            ->where('jabatan', '!=', '-');

        if ($authUser) {
            if ($authUser->isAdmin() || $authUser->isPimpinanRektorat()) {
                // Superadmin, Admin, Pimpinan Rektorat -> Seluruh Jabatan
            } elseif ($authUser->isPimpinanUnit()) {
                // Pimpinan Unit -> Jabatan di unitnya
                $usersQuery->where('unit', $authUser->unit);
            } else {
                // Staff Regular -> Jabatan milik sendiri
                $usersQuery->where('id', $authUser->id);
            }
        }

        $usersWithJabatan = $usersQuery->orderBy('jabatan')->get(['id', 'name', 'jabatan']);
        $periodeAkademiks = PeriodeAkademik::getAllOrdered();
        $defaultPeriode = PeriodeAkademik::getActive();
        $defaultPeriodeId = $defaultPeriode ? $defaultPeriode->id : null;

        $pendingRequests = collect([]);
        if ($authUser && !$authUser->isRektor()) {
            $pendingRequestsQuery = Kegiatan::whereNotNull('estimasi_unlock_requested_at');

            if ($authUser->isAdmin()) {
                // Admin can see all pending requests
            } elseif ($authUser->isPimpinanUnit()) {
                // Kepala Staff / Pimpinan Unit: only see requests from staff in their unit, or targeted to them
                $pendingRequestsQuery->where(function ($q) use ($authUser) {
                    $q->whereHas('user', function ($qu) use ($authUser) {
                        $qu->where('unit', $authUser->unit);
                    })->orWhere('estimasi_unlock_reason', 'like', '%[Tujuan: ' . $authUser->name . '%');
                });
            } else {
                // Regular staff does not see incoming requests banner
                $pendingRequestsQuery->whereRaw('1 = 0');
            }

            $pendingRequests = $pendingRequestsQuery->with(['user', 'periodeAkademik'])->latest('estimasi_unlock_requested_at')->get();
        }

        $judulJabatan = null;
        if ($request->filled('jabatan') && $request->jabatan !== '__own__' && $request->jabatan !== '__all__' && $request->jabatan !== 'all') {
            $targetUpper = strtoupper(trim($request->jabatan));
            $matchedUser = null;
            if (str_contains($targetUpper, 'KEPALA') || str_contains($targetUpper, 'MANAJEMEN')) {
                $matchedUser = User::where('jabatan', 'like', '%KEPALA LPTI%')->first();
            } elseif (str_contains($targetUpper, 'SISTEM INFORMASI') || str_contains($targetUpper, 'PENGEMBANGAN SISTEM')) {
                $matchedUser = User::where('jabatan', 'like', '%PENGEMBANGAN SISTEM INFORMASI%')->first();
            } elseif (str_contains($targetUpper, 'INFRASTRUKTUR') || str_contains($targetUpper, 'JARINGAN')) {
                $matchedUser = User::where(function ($qj) {
                    $qj->where('jabatan', 'like', '%INFRASTRUKTUR%')
                       ->orWhere('jabatan', 'like', '%JARINGAN%');
                })->first();
            } elseif (str_contains($targetUpper, 'PROGRAMMER') || str_contains($targetUpper, 'PEMELIHARAAN')) {
                $matchedUser = User::where('jabatan', 'like', '%PROGRAMMER%')->first();
            } elseif (str_contains($targetUpper, 'TROUBLESHOOTING') || str_contains($targetUpper, 'DUKUNGAN TEKNIS') || str_contains($targetUpper, 'HELPDESK')) {
                $matchedUser = User::where('jabatan', 'like', '%TROUBLESHOOTING%')->first();
            } else {
                $matchedUser = User::where('jabatan', $request->jabatan)
                    ->orWhere('jabatan', 'like', '%' . $request->jabatan . '%')
                    ->first();
            }

            if ($matchedUser) {
                $judulJabatan = $matchedUser->jabatan . ' - ' . $matchedUser->name;
            } else {
                $judulJabatan = $request->jabatan;
            }
        } elseif ($request->jabatan === '__all__' || $request->jabatan === 'all') {
            $judulJabatan = 'Semua Jabatan & Pegawai';
        } else {
            $judulJabatan = ($authUser && $authUser->jabatan) ? ($authUser->jabatan . ' - ' . $authUser->name) : ($authUser->name ?? 'Kegiatan Rutinitas');
        }

        return view('pages.rencanakerja.index', compact('usersWithJabatan', 'periodeAkademiks', 'defaultPeriodeId', 'pendingRequests', 'judulJabatan'));
    }

    /**
     * Tampilkan modal detail rincian tugas (pengganti dropdown accordion).
     */
    public function modalDetail(RencanaKerja $rencanaKerja)
    {
        $authUser = Auth::user();
        $rencanaKerja->load(['user', 'periodeAkademik', 'taggedUsers', 'milestones', 'validator']);

        // Jika tugas sedang Berjalan / Proses tapi belum memiliki milestone,
        // inisialisasi milestone awal agar timeline otomatis berjalan
        if (in_array($rencanaKerja->status, ['Berjalan', 'Proses']) && $rencanaKerja->milestones->isEmpty()) {
            $now = Carbon::now();
            $startTime = !empty($rencanaKerja->last_started_at) ? $rencanaKerja->last_started_at : $now;
            $rencanaKerja->milestones()->create([
                'milestonable_type' => \App\Models\Kegiatan::class,
                'nama_milestone'    => 'Mulai Pelaksanaan Pekerjaan',
                'status'            => 'Berjalan',
                'waktu_mulai'       => $startTime,
                'last_started_at'   => $startTime,
                'durasi_detik'      => 0,
                'urutan'            => 1,
            ]);
            $rencanaKerja->load('milestones');
        }

        return view('pages.rencanakerja.modal_detail', [
            'row' => $rencanaKerja,
            'authUser' => $authUser
        ]);
    }

    /**
     * Helper to render action buttons for task row (at top header and action column).
     */
    private function renderActionButtons($row, $authUser, $routePrefix = 'rencana-kerja', $deleteJsFunc = 'deleteRencanaKerja', $collapseId = null)
    {
        $btn = '<div class="action-buttons-wrap d-flex align-items-center flex-wrap gap-2">';

        $waktuMulai = !empty($row->waktu_mulai) && $row->waktu_mulai !== '00:00:00';
        $waktuSelesai = !empty($row->waktu_selesai) && $row->waktu_selesai !== '00:00:00';
        $status = $row->status ?? 'Belum Dimulai';

        $hasMilestones = $row->relationLoaded('milestones') ? ($row->milestones && $row->milestones->count() > 0) : ($row->milestones()->count() > 0);
        $allMilestonesSelesai = false;
        if ($hasMilestones) {
            $uncompleted = $row->relationLoaded('milestones')
                ? $row->milestones->where('status', '!=', 'Selesai')->count()
                : $row->milestones()->where('status', '!=', 'Selesai')->count();
            $allMilestonesSelesai = ($uncompleted === 0);
        }

        if ($allMilestonesSelesai) {
            $status = 'Selesai';
            $waktuSelesai = true;
        }

        $isExpired = false;
        // Hanya expired jika belum pernah dimulai sama sekali dan batas waktu telah terlewati
        if (!in_array($status, ['Selesai', 'Disetujui', 'Menunggu Validasi']) && !$waktuMulai && !in_array($status, ['Berjalan', 'Proses', 'Di-pause']) && !empty($row->estimasi_tanggal_selesai)) {
            $endTime = $row->estimasi_jam_selesai ?: '23:59:59';
            $estimasiEnd = \Carbon\Carbon::parse($row->estimasi_tanggal_selesai . ' ' . $endTime);
            if (\Carbon\Carbon::now()->gt($estimasiEnd)) {
                $isExpired = true;
            }
        }

        $isOwner = $authUser && ($row->user_id === $authUser->id);
        $isLeader = $authUser && ($authUser->isAdmin() || $authUser->isPimpinanRektorat() || $authUser->isPimpinanUnit());
        $isTaggedOnly = !$isOwner && !$isLeader;

        // Absensi harian: tidak perlu resolve sesi per tugas lagi (1 record per hari per user)
        $absensiInfo = null;
        $absensiUrl  = '';
        $scanUrl     = '';

        // KHUSUS PENGGUNA YANG DI-TAG (READ ONLY): Tidak ada tombol timer/edit/delete, tampilkan tombol Scan Barcode
        if ($isTaggedOnly) {
            $btn .= '<div class="badge-status-group d-inline-flex align-items-center gap-2">';
            if ($status === 'Selesai' || $waktuSelesai) {
                $btn .= '<span class="badge bg-success text-white py-2 px-3 d-inline-flex align-items-center justify-content-center" style="font-size: 0.82rem; border-radius: 8px; min-height: 38px;"><i class="bi bi-check-circle-fill me-1"></i> Selesai</span>';
            } elseif ($status === 'Berjalan' || $status === 'Proses') {
                $btn .= '<span class="badge bg-primary text-white py-2 px-3 d-inline-flex align-items-center justify-content-center" style="font-size: 0.82rem; border-radius: 8px; min-height: 38px;"><i class="bi bi-play-circle-fill me-1"></i> Berjalan</span>';
            } elseif ($status === 'Di-pause') {
                $btn .= '<span class="badge bg-warning text-dark py-2 px-3 d-inline-flex align-items-center justify-content-center" style="font-size: 0.82rem; border-radius: 8px; min-height: 38px;"><i class="bi bi-pause-circle-fill me-1"></i> Di-pause</span>';
            } else {
                $btn .= '<span class="badge bg-secondary text-white py-2 px-3 d-inline-flex align-items-center justify-content-center" style="font-size: 0.82rem; border-radius: 8px; min-height: 38px;"><i class="bi bi-hourglass me-1"></i> Belum Dimulai</span>';
            }

            $btn .= '<span class="badge bg-info-subtle text-info border border-info-subtle py-2 px-3 d-inline-flex align-items-center justify-content-center" style="font-size: 0.82rem; border-radius: 8px; min-height: 38px;" title="Anda ditugaskan sebagai Rekan Kerja pada tugas ini"><i class="bi bi-person-check-fill me-1"></i> Rekan Kerja</span>';
            $btn .= '</div>';

            // Tombol Presensi & Scan Barcode Khusus Rekan Kerja yang Di-tag
            if ($absensiInfo) {
                if (!empty($absensiInfo['id'])) {
                    $btn .= '<a href="' . route('presensi.sesi.show', $absensiInfo['id']) . '" class="btn btn-outline-primary d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" style="padding: 7px 12px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Presensi ' . e($absensiInfo['nama']) . '"><i class="bi bi-calendar2-check"></i> <span class="d-none d-md-inline">Presensi</span></a>';
                }
                $btn .= '<button type="button" class="btn btn-primary text-white fw-bold d-inline-flex align-items-center justify-content-center gap-2 shadow-sm btn-scan-barcode-modal btn-mobile-stack" data-slug="' . e($absensiInfo['slug']) . '" data-title="' . e($absensiInfo['nama']) . '" onclick="window.openScanBarcodeModal(this)" style="background-color: #0d6efd; border-color: #0d6efd; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Scan Barcode Kehadiran ' . e($absensiInfo['nama']) . '"><i class="bi bi-qr-code-scan"></i> Scan Barcode</button>';
            }

            if ($collapseId) {
                $btn .= '<button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center gap-2 shadow-2xs btn-task-toggle btn-mobile-stack" data-bs-toggle="collapse" data-bs-target="#' . $collapseId . '" aria-expanded="false" aria-controls="' . $collapseId . '" style="font-weight: 600; border-radius: 8px; padding: 8px 14px; font-size: 0.84rem; min-height: 38px;" title="Buka / Tutup Rincian"><span class="toggle-text">Rincian</span><i class="bi bi-chevron-down toggle-icon transition-transform"></i></button>';
            }

            $btn .= '</div>';
            return $btn;
        }

        $btn .= '<div class="timer-status-group d-inline-flex align-items-center gap-2">';
        if ($status === 'Selesai' || $waktuSelesai) {
            $btn .= '<button type="button" class="btn text-white fw-bold disabled" style="background-color: #2d6a4f; border-color: #2d6a4f; opacity: 1; cursor: default; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;"><i class="bi bi-check-circle-fill me-1"></i> Selesai</button>';
            // Tombol buka kunci HANYA ada di role admin dan pimpinan. Di role sendiri (staff) tidak ada.
            if ($authUser && $authUser->canUnlockTasks()) {
                $btn .= '<button type="button" class="btn btn-warning text-dark fw-bold btn-reopen-task" data-id="' . $row->id . '" data-type="' . $routePrefix . '" data-uraian="' . e($row->uraian_tugas) . '" data-pegawai="' . e($row->user->name ?? '-') . '" data-reason="" onclick="window.reopenTask(this)" style="padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Buka kunci tugas yang sudah selesai agar dapat dikerjakan lagi"><i class="bi bi-unlock-fill me-1"></i> Buka Kunci</button>';
            }
        } elseif ($isExpired) {
            if (!empty($row->estimasi_unlock_reason) && !empty($row->estimasi_unlock_requested_at)) {
                if ($isLeader) {
                    $btn .= '<button type="button" class="btn btn-warning text-dark fw-bold" data-id="' . $row->id . '" data-uraian="' . e($row->uraian_tugas) . '" data-pegawai="' . e($row->user->name ?? '-') . '" data-reason="' . e($row->estimasi_unlock_reason) . '" data-tgl-selesai="' . e($row->estimasi_tanggal_selesai ?? date('Y-m-d')) . '" data-jam-selesai="' . e($row->estimasi_jam_selesai ? substr($row->estimasi_jam_selesai, 0, 5) : '23:59') . '" data-route="' . route($routePrefix . '.approve-extension', $row->id) . '" onclick="window.openApproveExtensionModal(this)" style="padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Permohonan perpanjangan waktu diajukan pegawai. Klik untuk setujui & beri waktu baru"><i class="bi bi-clock-history me-1"></i> Beri Perpanjangan Waktu</button>';
                } else {
                    $btn .= '<span class="badge bg-warning text-dark py-2 px-3 d-inline-flex align-items-center justify-content-center" style="font-size: 0.82rem; border-radius: 6px; min-height: 38px;" title="Permohonan perpanjangan waktu sedang menunggu persetujuan pimpinan"><i class="bi bi-hourglass-split me-1"></i> Menunggu Persetujuan Pimpinan</span>';
                }
            } else {
                $btn .= '<button type="button" class="btn btn-danger text-white fw-bold btn-request-extension" data-id="' . $row->id . '" data-uraian="' . e($row->uraian_tugas) . '" data-route="' . route($routePrefix . '.request-unlock-estimasi', $row->id) . '" onclick="window.openExtensionModal(this)" style="padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Tugas gagal karena melewati estimasi waktu. Klik untuk minta perpanjangan waktu ke pimpinan"><i class="bi bi-clock-history me-1"></i> Tugas Gagal - Minta Perpanjangan Waktu</button>';
            }
        } elseif (!$waktuMulai && $status !== 'Di-pause') {
            $btn .= '<button type="button" data-id="' . $row->id . '" onclick="window.startTimer(' . $row->id . ')" class="btn text-white fw-bold btn-start-timer" style="background-color: #15432d; border-color: #15432d; cursor: pointer; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;"><i class="bi bi-play-fill me-1"></i> Mulai</button>';
        } else {
            if ($status === 'Di-pause') {
                $btn .= '<button type="button" data-id="' . $row->id . '" onclick="window.startTimer(' . $row->id . ')" class="btn btn-success text-white fw-bold btn-resume-timer" style="cursor: pointer; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Lanjut Pekerjaan"><i class="bi bi-play-fill me-1"></i> Lanjut</button>';
            } else {
                $btn .= '<button type="button" data-id="' . $row->id . '" onclick="window.pauseTaskTimer(' . $row->id . ', \'' . $routePrefix . '\')" class="btn btn-warning text-dark fw-bold btn-pause-timer" style="cursor: pointer; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Jeda Pekerjaan"><i class="bi bi-pause-fill me-1"></i> Pause</button>';
            }
            $btn .= '<button type="button" data-id="' . $row->id . '" onclick="window.stopTimer(' . $row->id . ')" class="btn btn-danger text-white fw-bold btn-stop-timer" style="background-color: #8b0000; border-color: #8b0000; cursor: pointer; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Selesaikan Pekerjaan"><i class="bi bi-stop-fill me-1"></i> Berhenti</button>';
        }
        $btn .= '</div>';

        // Presensi & Barcode Absensi Button untuk Pemilik Tugas / Pimpinan
        if ($absensiInfo) {
            if (!empty($absensiInfo['id'])) {
                $btn .= '<a href="' . route('presensi.sesi.show', $absensiInfo['id']) . '" class="btn btn-outline-primary d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" style="padding: 7px 12px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Presensi ' . e($absensiInfo['nama']) . '"><i class="bi bi-calendar2-check"></i> <span class="d-none d-md-inline">Presensi</span></a>';
            }
            $btn .= '<button type="button" class="btn btn-primary text-white fw-bold d-inline-flex align-items-center justify-content-center gap-2 shadow-sm btn-scan-barcode-modal btn-mobile-stack" data-slug="' . e($absensiInfo['slug']) . '" data-title="' . e($absensiInfo['nama']) . '" onclick="window.openScanBarcodeModal(this)" style="background-color: #0d6efd; border-color: #0d6efd; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Scan Barcode Kehadiran ' . e($absensiInfo['nama']) . '"><i class="bi bi-qr-code-scan"></i> Scan Barcode</button>';
            $btn .= '<button type="button" class="btn text-white fw-bold d-inline-flex align-items-center justify-content-center gap-2 shadow-sm btn-barcode-absensi btn-mobile-stack" data-slug="' . e($absensiInfo['slug']) . '" data-title="' . e($absensiInfo['nama']) . '" data-url="' . $absensiUrl . '" onclick="window.openBarcodeModal(this)" style="background-color: #0f172a; border-color: #0f172a; padding: 8px 14px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Buka Barcode Absensi ' . e($absensiInfo['nama']) . '"><i class="bi bi-qr-code"></i> Barcode Absensi</button>';
        }

        $canEditDelete = $isLeader || $isOwner;

        if ($canEditDelete) {
            $editUrl = route($routePrefix . '.edit', $row->id);
            $btn .= '<div class="owner-actions-group d-inline-flex align-items-center gap-2">';
            $btn .= '<button type="button" class="btn btn-outline-info btn-quick-tag d-inline-flex align-items-center justify-content-center gap-1" style="padding: 7px 12px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" data-id="' . $row->id . '" data-uraian="' . e($row->uraian_tugas) . '" data-tags="' . e(json_encode($row->taggedUsers->pluck('id')->toArray())) . '" title="Tag Rekan Kerja"><i class="bi bi-person-plus"></i> <span class="d-none d-md-inline">Tag</span></button>';
            $btn .= '<a href="' . $editUrl . '" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center gap-1" style="padding: 7px 12px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Edit Tugas"><i class="bi bi-pencil"></i> <span class="d-none d-md-inline">Edit</span></a>';
            $btn .= '<button type="button" data-id="' . $row->id . '" onclick="window.' . $deleteJsFunc . '(' . $row->id . ')" class="btn btn-outline-danger btn-delete-timer d-inline-flex align-items-center justify-content-center gap-1" style="padding: 7px 12px; font-size: 0.84rem; border-radius: 8px; min-height: 38px;" title="Hapus Tugas"><i class="bi bi-trash"></i> <span class="d-none d-md-inline">Hapus</span></button>';
            $btn .= '</div>';
        }

        if ($collapseId) {
            $btn .= '<button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center gap-2 shadow-2xs btn-task-toggle btn-mobile-stack" data-bs-toggle="collapse" data-bs-target="#' . $collapseId . '" aria-expanded="false" aria-controls="' . $collapseId . '" style="font-weight: 600; border-radius: 8px; padding: 8px 14px; font-size: 0.84rem; min-height: 38px;" title="Buka / Tutup Rincian"><span class="toggle-text">Rincian</span><i class="bi bi-chevron-down toggle-icon transition-transform"></i></button>';
        }

        $btn .= '</div>';
        return $btn;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $users = User::orderBy('name')->get();
        $periodeAkademiks = PeriodeAkademik::getAllOrdered();
        $kategoris = Kategori::orderBy('id', 'asc')->get();
        $defaultPeriode = PeriodeAkademik::getActive();
        $defaultPeriodeId = $defaultPeriode ? $defaultPeriode->id : null;

        return view('pages.rencanakerja.create', compact('users', 'periodeAkademiks', 'defaultPeriodeId', 'kategoris'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RencanaKerjaRequest $request)
    {
        $validated = $request->validated();
        unset($validated['parent_id']);

        $authUser = Auth::user();
        $isAdmin = $authUser && $authUser->isSystemAdmin();
        if (!$isAdmin || empty($validated['user_id'])) {
            $validated['user_id'] = Auth::id();
        }
        $validated['kategori'] = $validated['kategori'] ?? 'Rencana Kerja';

        if ($request->hasFile('file')) {
            $validated['file'] = $request->file('file')->store('rencana_kerja', 'public');
        }

        if ($request->has('start_now') && $request->start_now) {
            $validated['waktu_mulai'] = now()->format('H:i:s');
            $validated['tanggal_mulai'] = now()->format('Y-m-d');
            $validated['last_started_at'] = now();
            $validated['status'] = 'Berjalan';
        } else {
            $validated['status'] = 'Belum Dimulai';
        }

        $rencanaKerja = Kegiatan::create($validated);

        if ($request->has('start_now') && $request->start_now) {
            $this->autoLogMilestone($rencanaKerja, 'start', now());
        }

        if ($request->has('tagged_users')) {
            $rencanaKerja->taggedUsers()->sync($request->input('tagged_users'));
            if (method_exists($rencanaKerja, 'syncToKegiatan')) {
                $rencanaKerja->syncToKegiatan();
            }
        }
        \App\Helpers\AbsensiKinerjaHelper::syncTaskKeterangan($rencanaKerja);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kegiatan berhasil ditambahkan.',
                'data' => $rencanaKerja
            ]);
        }

        Alert::success('Berhasil', 'Rutinitas berhasil ditambahkan')
            ->toToast()
            ->autoClose(4000)
            ->timerProgressBar();

        return redirect()->route('rutinitas.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(RencanaKerja $rencanaKerja)
    {
        $authUser = Auth::user();
        if ($authUser && !$authUser->isAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit()) {
            if ($rencanaKerja->user_id !== $authUser->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengedit tugas ini.');
            }
        }

        $isPimpinanOrAdmin = $authUser && ($authUser->isAdmin() || $authUser->isPimpinanRektorat() || $authUser->isPimpinanUnit());
        $estimasiLocked = !$isPimpinanOrAdmin;

        $users = User::orderBy('name')->get();
        $periodeAkademiks = PeriodeAkademik::orderBy('id', 'asc')->get();
        $kategoris = Kategori::orderBy('id', 'asc')->get();

        return view('pages.rencanakerja.edit', compact('rencanaKerja', 'users', 'periodeAkademiks', 'kategoris', 'estimasiLocked'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RencanaKerjaRequest $request, RencanaKerja $rencanaKerja)
    {
        $authUser = Auth::user();
        if ($authUser && !$authUser->isAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit()) {
            if ($rencanaKerja->user_id !== $authUser->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk memperbarui tugas ini.');
            }
        }

        $isPimpinanOrAdmin = $authUser && ($authUser->isAdmin() || $authUser->isPimpinanRektorat() || $authUser->isPimpinanUnit());

        $validated = $request->validated();
        unset($validated['parent_id'], $validated['sub_kegiatan_items']);

        // Tanggal & Waktu (estimasi maupun realisasi) terkunci untuk bawahan begitu tugas
        // sudah tersimpan; hanya Pimpinan/Admin yang boleh mengubahnya langsung.
        // Realisasi (tanggal_mulai/selesai, waktu_mulai/selesai) tetap bisa terisi otomatis
        // lewat tombol Start/Pause/Stop karena rute itu tidak lewat method update() ini.
        $estimasiFields = [
            'estimasi_tanggal_mulai', 'estimasi_tanggal_selesai', 'estimasi_jam_mulai', 'estimasi_jam_selesai',
            'estimasi_durasi_hari', 'estimasi_durasi_jam',
            'tanggal_mulai', 'tanggal_selesai', 'waktu_mulai', 'waktu_selesai',
        ];

        if (!$isPimpinanOrAdmin) {
            foreach ($estimasiFields as $field) {
                unset($validated[$field]);
            }
        } elseif ($rencanaKerja->estimasi_unlock_requested_at) {
            // Pimpinan menyimpan perubahan pada tugas yang punya permintaan tertunda -> tandai selesai.
            $validated['estimasi_unlock_reason'] = null;
            $validated['estimasi_unlock_requested_at'] = null;
        }

        if ($request->hasFile('file')) {
            if ($rencanaKerja->file && Storage::disk('public')->exists($rencanaKerja->file)) {
                Storage::disk('public')->delete($rencanaKerja->file);
            }
            $validated['file'] = $request->file('file')->store('rencana_kerja', 'public');
        }

        $rencanaKerja->update($validated);

        $rencanaKerja->taggedUsers()->sync($request->input('tagged_users', []));
        $rencanaKerja->syncToKegiatan();
        \App\Helpers\AbsensiKinerjaHelper::syncTaskKeterangan($rencanaKerja);

        Alert::success('Berhasil', 'Rutinitas berhasil diperbarui')
            ->toToast()
            ->autoClose(4000)
            ->timerProgressBar();

        return redirect()->route('rutinitas.index');
    }

    /**
     * Bawahan mengajukan permintaan perubahan Estimasi Pelaksanaan ke pimpinan.
     */
    public function requestUnlockEstimasi(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeRequestUnlockEstimasi($request, $rencanaKerja);
    }

    /**
     * Pimpinan menyetujui dan memberikan perpanjangan estimasi waktu pengerjaan tugas.
     */
    public function approveExtension(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeApproveExtension($request, $rencanaKerja);
    }

    /**
     * Pegawai mengajukan permohonan buka kembali tugas yang tidak sengaja diselesaikan.
     */
    public function requestReopen(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeRequestReopen($request, $rencanaKerja);
    }

    /**
     * Pimpinan atau Admin membuka kembali tugas yang sudah selesai.
     */
    public function reopen(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeReopen($request, $rencanaKerja);
    }

    /**
     * Start/Resume task timer (Play button).
     */
    public function start(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeStart($request, $rencanaKerja);
    }

    /**
     * Pause task timer (Pause button).
     */
    public function pause(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executePause($request, $rencanaKerja);
    }

    /**
     * Stop task timer (Stop button).
     */
    public function stop(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeStop($request, $rencanaKerja);
    }

    /**
     * Upload attachment (file & url_external) inline.
     */
    public function uploadAttachment(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeUploadAttachment($request, $rencanaKerja);
    }

    /**
     * Validate task by superior (Approve, Revise, Reject).
     */
    public function validateTask(Request $request, $rencanaKerja)
    {
        return $this->executeValidateTask($request, $rencanaKerja);
    }

    /**
     * Batch validate tasks.
     */
    public function batchValidate(Request $request)
    {
        return $this->executeBatchValidate($request);
    }

    /**
     * Resubmit task for superior validation after revision.
     */
    public function resubmitValidation(Request $request, $rencanaKerja)
    {
        return $this->executeResubmitValidation($request, $rencanaKerja);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, RencanaKerja $rencanaKerja)
    {
        $authUser = Auth::user();
        if ($authUser && !$authUser->isAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit()) {
            if ($rencanaKerja->user_id !== $authUser->id) {
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki hak akses untuk menghapus tugas ini.'
                    ], 403);
                }
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus tugas ini.');
            }
        }

        if ($rencanaKerja->file && Storage::disk('public')->exists($rencanaKerja->file)) {
            Storage::disk('public')->delete($rencanaKerja->file);
        }

        $rencanaKerja->delete();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Rutinitas berhasil dihapus'
            ]);
        }

        Alert::success('Berhasil', 'Rutinitas berhasil dihapus')
            ->toToast()
            ->autoClose(4000)
            ->timerProgressBar();

        return redirect()->route('rutinitas.index');
    }

    /**
     * Delete multiple Rencana Kerja records at once.
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:kegiatans,id',
        ]);

        $authUser = Auth::user();
        $query = Kegiatan::whereIn('id', $request->ids);

        if ($authUser && ($authUser->isAdmin() || $authUser->isPimpinanRektorat())) {
            // Admin & Pimpinan Rektorat dapat menghapus semua tugas tanpa batas unit
        } elseif ($authUser && $authUser->isPimpinanUnit()) {
            $query->whereHas('user', function ($q) use ($authUser) {
                $q->where('unit', $authUser->unit);
            });
        } elseif ($authUser) {
            $query->where('user_id', $authUser->id);
        }

        $items = $query->get();
        $count = 0;

        foreach ($items as $item) {
            if ($item->file && Storage::disk('public')->exists($item->file)) {
                Storage::disk('public')->delete($item->file);
            }
            $item->delete();
            $count++;
        }

        return response()->json([
            'success' => true,
            'message' => "Berhasil menghapus {$count} rencana kerja terpilih.",
        ]);
    }

    /**
     * Download Excel Import Template
     */
    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // ============================================================
        // SHEET 1: INPUT KEGIATAN (Pola Hierarki Induk & Sub Sejajar)
        // ============================================================
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Kegiatan');

        $headers = [
            'A1' => 'Kategori',
            'B1' => 'Kegiatan Utama (Induk)',
            'C1' => 'Sub-Kegiatan / Detail Harian',
            'D1' => 'Hari',
            'E1' => 'Tgl Mulai',
            'F1' => 'Jam Mulai',
            'G1' => 'Tgl Selesai',
            'H1' => 'Jam Selesai',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Header styling (Solid UIS Green #046B26)
        $headerRange = 'A1:H1';
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
                'size' => 10,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF046B26'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => 'FF03541E'],
                ],
            ],
        ]);

        // Freeze header row
        $sheet->freezePane('A2');

        // Contoh Pengisian (Kegiatan Tunggal + Proyek Induk dengan Sub Sejajar)
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $dayAfter = date('Y-m-d', strtotime('+2 days'));
        $dayThree = date('Y-m-d', strtotime('+3 days'));

        $samples = [
            ['Rutinitas', 'Menyusun Laporan Kinerja Mingguan', '', 'Senin', $today, '08:00', $today, '16:00'],
            ['Rutinitas', 'Membuat Sistem SIMAWA (Kemahasiswaan)', 'Membuat ERD Database', 'Senin', $today, '14:00', $today, '19:00'],
            ['', '', 'Membuat Blade Templating', 'Selasa', $tomorrow, '14:00', $tomorrow, '20:00'],
            ['', '', 'Integrasi Login & Hak Akses', 'Rabu', $dayAfter, '09:00', $dayAfter, '15:00'],
            ['Insidentil', 'Rapat Koordinasi Evaluasi Semester', '', 'Kamis', $dayThree, '09:00', $dayThree, '11:30'],
        ];

        $rowNum = 2;
        foreach ($samples as $sample) {
            $sheet->fromArray($sample, null, 'A' . $rowNum);
            $sheet->getRowDimension($rowNum)->setRowHeight(22);
            $rowNum++;
        }

        // Format border & alignment rapi untuk baris contoh s.d. baris 30
        $sheet->getStyle('A2:H30')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => 'FFD1D5DB'],
                ],
            ],
            'alignment' => [
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Highlight lembut blok contoh Induk + Sub (baris 3-5)
        $sheet->getStyle('A3:H5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFF0FDF4');
        $sheet->getStyle('B3')->getFont()->setBold(true);

        // Center alignment untuk kolom kategori, hari, tanggal & jam
        $sheet->getStyle('A2:A200')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('D2:H200')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Format text untuk kolom tanggal & jam agar tidak berubah jadi angka serial
        $sheet->getStyle('E2:H200')->getNumberFormat()->setFormatCode('@');

        // Excel Data Validation Dropdown: Kategori (Kolom A) & Hari (Kolom D)
        for ($r = 2; $r <= 200; $r++) {
            $valKat = $sheet->getCell('A' . $r)->getDataValidation();
            $valKat->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
            $valKat->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
            $valKat->setAllowBlank(true);
            $valKat->setShowDropDown(true);
            $valKat->setFormula1('"Rutinitas,Kepanitiaan,Insidentil"');

            $valHari = $sheet->getCell('D' . $r)->getDataValidation();
            $valHari->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
            $valHari->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
            $valHari->setAllowBlank(true);
            $valHari->setShowDropDown(true);
            $valHari->setFormula1('"Senin,Selasa,Rabu,Kamis,Jumat"');
        }

        // Lebar kolom proporsional
        $colWidths = [
            'A' => 16,
            'B' => 40,
            'C' => 36,
            'D' => 18,
            'E' => 15,
            'F' => 13,
            'G' => 15,
            'H' => 13,
        ];
        foreach ($colWidths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // ============================================================
        // SHEET 2: PANDUAN PENGISIAN
        // ============================================================
        $guideSheet = $spreadsheet->createSheet();
        $guideSheet->setTitle('Panduan Pengisian');

        $guideSheet->setCellValue('A1', 'PANDUAN PENGISIAN TEMPLATE IMPORT KEGIATAN SIM KINERJA UIS');
        $guideSheet->mergeCells('A1:B1');
        $guideSheet->getRowDimension(1)->setRowHeight(28);
        $guideSheet->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF046B26'],
            ],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);

        $guides = [
            ['1. Kegiatan Tunggal', 'Isi Kolom A (Kategori) dan Kolom B (Kegiatan Utama), kosongkan Kolom C (Sub-Kegiatan).'],
            ['2. Induk + Sub-Kegiatan (Sejajar)', 'Tulis nama Induk di Kolom B dan Sub pertama langsung di Kolom C pada baris yang sama. Untuk Sub ke-2, ke-3, dst., tulis di baris bawahnya pada Kolom C (Kolom A & B cukup dikosongkan — atau boleh di-Merge vertikal).'],
            ['3. Rentang Tanggal Otomatis', 'Rentang tanggal Kegiatan Induk akan otomatis menyesuaikan mulai dari tanggal sub pertama sampai tanggal sub terakhir.'],
            ['4. Kategori', 'Pilih dari dropdown: Rutinitas, Kepanitiaan, atau Insidentil. Pada baris sub, Kolom A boleh dikosongkan (otomatis mengikuti kategori Induk).'],
            ['5. Hari Pelaksanaan', 'Gunakan hari kerja Senin s.d. Jumat (boleh tulis lebih dari satu dipisah koma, mis. Senin, Selasa).'],
            ['6. Format Tanggal & Jam', 'Tanggal: YYYY-MM-DD (contoh: 2026-12-28). Jam: format 24 jam HH:MM (contoh: 08:00, 14:30).'],
            ['7. Periode Akademik', 'Otomatis mengikuti Periode Akademik yang sedang aktif di sistem (tidak perlu diisi manual di Excel).'],
            ['8. Hapus Baris Contoh', 'Sebelum mengunggah file, silakan hapus/timpa baris contoh (baris 2–6) dengan data kegiatan Anda.'],
        ];

        $gRow = 3;
        foreach ($guides as $g) {
            $guideSheet->setCellValue('A' . $gRow, $g[0]);
            $guideSheet->setCellValue('B' . $gRow, $g[1]);
            $guideSheet->getStyle('A' . $gRow)->getFont()->setBold(true)->getColor()->setARGB('FF046B26');
            $guideSheet->getStyle('A' . $gRow . ':B' . $gRow)->getAlignment()->setWrapText(true)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
            $guideSheet->getRowDimension($gRow)->setRowHeight(32);
            $gRow++;
        }
        $guideSheet->getColumnDimension('A')->setWidth(32);
        $guideSheet->getColumnDimension('B')->setWidth(85);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'template_import_kegiatan_uis.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Import Rencana Kerja from Excel File (Mendukung Template Standar & File Hasil Export Laporan)
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'periode_akademik_id' => 'nullable|exists:periode_akademiks,id',
        ]);

        try {
            $file = $request->file('file_excel');
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            if (empty($rows) || count($rows) < 2) {
                Alert::error('Gagal', 'File Excel kosong atau tidak memiliki data.')->toToast();
                return redirect()->back();
            }

            // 1. Ekstraksi Periode dari Judul File (jika format Export Laporan)
            $extractedPeriodeName = null;
            if (!empty($rows[0][0]) && is_string($rows[0][0])) {
                if (preg_match('/\(([^)]+)\)/', $rows[0][0], $pMatch)) {
                    $cand = trim($pMatch[1]);
                    if (!empty($cand) && strtoupper($cand) !== 'PERIODE AKADEMIK') {
                        $extractedPeriodeName = $cand;
                    }
                }
            }

            // 2. Deteksi Target User (Jika Admin/Superadmin mengimpor file export milik staff)
            $authUserId = auth()->id();
            $targetUserId = $authUserId;
            $authUser = auth()->user();
            if ($authUser && ($authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isPimpinanRektorat())) {
                for ($r = 1; $r <= min(5, count($rows) - 1); $r++) {
                    $cell0 = isset($rows[$r][0]) ? strtoupper(trim((string) $rows[$r][0])) : '';
                    if (strpos($cell0, 'NAMA STAFF') !== false && !empty($rows[$r][2])) {
                        $staffName = trim((string) $rows[$r][2]);
                        if (!empty($staffName) && strtoupper($staffName) !== 'SEMUA STAFF') {
                            $matchedUser = User::where('name', $staffName)->first();
                            if ($matchedUser) {
                                $targetUserId = $matchedUser->id;
                            }
                        }
                        break;
                    }
                }
            }

            // 3. Cari Baris Header (Scan hingga baris ke-15)
            $headerRowIndex = null;
            $isExportLaporan = false;
            $isHierarchicalTemplate = false;
            $header = [];

            for ($r = 0; $r < min(15, count($rows)); $r++) {
                $rowLower = array_map(function ($val) {
                    return strtolower(trim((string) $val));
                }, $rows[$r]);

                // Deteksi Template Hierarki Baru (Induk & Sub beda kolom)
                $hasIndukCol = false;
                $hasSubCol = false;
                foreach ($rowLower as $colName) {
                    if (str_contains($colName, 'kegiatan utama') || str_contains($colName, 'induk')) {
                        $hasIndukCol = true;
                    }
                    if (str_contains($colName, 'sub-kegiatan') || str_contains($colName, 'sub kegiatan') || str_contains($colName, 'detail harian')) {
                        $hasSubCol = true;
                    }
                }
                if ($hasIndukCol || $hasSubCol) {
                    $headerRowIndex = $r;
                    $isHierarchicalTemplate = true;
                    $header = $rowLower;
                    break;
                }

                // Deteksi file Export Laporan: memiliki 'uraian tugas' bersama 'estimasi pelaksanaan' atau 'no'
                if (in_array('uraian tugas', $rowLower) || in_array('estimasi pelaksanaan', $rowLower)) {
                    $headerRowIndex = $r;
                    $isExportLaporan = true;
                    $header = $rowLower;
                    break;
                }

                // Deteksi Template Import Standar Lama
                if (in_array('uraian_tugas', $rowLower)) {
                    $headerRowIndex = $r;
                    $isExportLaporan = false;
                    $header = $rowLower;
                    break;
                }
            }

            // Fallback jika tidak terdeteksi
            if ($headerRowIndex === null) {
                $headerRowIndex = 0;
                $isExportLaporan = false;
                $header = array_map(function ($val) {
                    return strtolower(trim((string) $val));
                }, $rows[0]);
            }

            // 4. Resolusi Periode Akademik Default (prioritaskan yang aktif)
            $defaultPeriode = PeriodeAkademik::getActive() ?: PeriodeAkademik::first();
            $fallbackPeriodeId = $request->input('periode_akademik_id') 
                ? (int) $request->input('periode_akademik_id') 
                : ($defaultPeriode ? $defaultPeriode->id : 1);

            if ($request->filled('periode_akademik_id')) {
                $resolvedGlobalPeriodeId = (int) $request->input('periode_akademik_id');
            } elseif ($extractedPeriodeName) {
                $resolvedGlobalPeriodeId = $this->resolvePeriodeAkademik($extractedPeriodeName, $fallbackPeriodeId);
            } else {
                $resolvedGlobalPeriodeId = $fallbackPeriodeId;
            }

            // Helper untuk mencari indeks kolom dengan pencocokan fleksibel
            $findCol = function (array $candidates) use ($header) {
                foreach ($candidates as $cand) {
                    $exact = array_search($cand, $header, true);
                    if ($exact !== false) {
                        return $exact;
                    }
                }
                foreach ($header as $idx => $colName) {
                    foreach ($candidates as $cand) {
                        if ($colName !== '' && str_contains($colName, $cand)) {
                            return $idx;
                        }
                    }
                }
                return false;
            };

            // =================================================================
            // 5A. PROSES IMPORT FORMAT HIERARKI BARU (INDUK & SUB BEDA KOLOM)
            // =================================================================
            if ($isHierarchicalTemplate) {
                $katIndex = $findCol(['kategori']);
                $indukIndex = $findCol(['kegiatan utama (induk)', 'kegiatan utama', 'induk']);
                $subIndex = $findCol(['sub-kegiatan / detail harian', 'sub-kegiatan', 'sub kegiatan', 'detail harian']);
                $hariIndex = $findCol(['hari']);
                $estTglMulaiIndex = $findCol(['tgl mulai', 'tanggal mulai', 'estimasi_tanggal_mulai']);
                $estJamMulaiIndex = $findCol(['jam mulai', 'estimasi_jam_mulai']);
                $estTglSelesaiIndex = $findCol(['tgl selesai', 'tanggal selesai', 'estimasi_tanggal_selesai']);
                $estJamSelesaiIndex = $findCol(['jam selesai', 'estimasi_jam_selesai']);
                $periodeIndex = $findCol(['periode_akademik', 'periode akademik']);
                $statusIndex = $findCol(['status']);

                $normalizeKategori = function (?string $raw, string $fallback = 'Rencana Kerja'): string {
                    $val = strtolower(trim((string) $raw));
                    if ($val === '') {
                        return $fallback;
                    }
                    if (str_contains($val, 'panitia')) {
                        return 'Kepanitiaan';
                    }
                    if (str_contains($val, 'insident')) {
                        return 'Insidentil';
                    }
                    return 'Rencana Kerja';
                };

                $syncParentDateRange = function (Kegiatan $parent, ?string $subStart, ?string $subEnd): void {
                    $dirty = false;
                    if ($subStart && (empty($parent->estimasi_tanggal_mulai) || $subStart < $parent->estimasi_tanggal_mulai)) {
                        $parent->estimasi_tanggal_mulai = $subStart;
                        $dirty = true;
                    }
                    $effectiveEnd = $subEnd ?: $subStart;
                    if ($effectiveEnd && (empty($parent->estimasi_tanggal_selesai) || $effectiveEnd > $parent->estimasi_tanggal_selesai)) {
                        $parent->estimasi_tanggal_selesai = $effectiveEnd;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $parent->save();
                    }
                };

                $count = 0;
                $currentParent = null;
                $parentCache = [];

                for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
                    $row = $rows[$i];

                    $indukText = ($indukIndex !== false && isset($row[$indukIndex])) ? trim((string) $row[$indukIndex]) : '';
                    $subText = ($subIndex !== false && isset($row[$subIndex])) ? trim((string) $row[$subIndex]) : '';
                    if ($indukText === '' && $subText === '') {
                        continue;
                    }

                    $rawKat = ($katIndex !== false && isset($row[$katIndex])) ? trim((string) $row[$katIndex]) : '';
                    $rowPeriodeId = ($periodeIndex !== false && !empty($row[$periodeIndex]))
                        ? $this->resolvePeriodeAkademik(trim((string) $row[$periodeIndex]), $resolvedGlobalPeriodeId)
                        : $resolvedGlobalPeriodeId;

                    $hariVal = ($hariIndex !== false && !empty($row[$hariIndex])) ? trim((string) $row[$hariIndex]) : null;
                    if ($hariVal === '-') {
                        $hariVal = null;
                    }

                    $estTglMulaiVal = ($estTglMulaiIndex !== false && !empty($row[$estTglMulaiIndex])) ? $this->parseExcelDate($row[$estTglMulaiIndex]) : null;
                    $estJamMulaiVal = ($estJamMulaiIndex !== false && !empty($row[$estJamMulaiIndex])) ? $this->parseExcelTime($row[$estJamMulaiIndex]) : null;
                    $estTglSelesaiVal = ($estTglSelesaiIndex !== false && !empty($row[$estTglSelesaiIndex])) ? $this->parseExcelDate($row[$estTglSelesaiIndex]) : null;
                    $estJamSelesaiVal = ($estJamSelesaiIndex !== false && !empty($row[$estJamSelesaiIndex])) ? $this->parseExcelTime($row[$estJamSelesaiIndex]) : null;

                    $statusVal = 'Belum Dimulai';
                    if ($statusIndex !== false && !empty($row[$statusIndex])) {
                        $rawStatus = trim((string) $row[$statusIndex]);
                        if (stripos($rawStatus, 'Selesai') !== false || stripos($rawStatus, 'Disetujui') !== false) {
                            $statusVal = 'Selesai';
                        } elseif (stripos($rawStatus, 'Proses') !== false || stripos($rawStatus, 'Berjalan') !== false) {
                            $statusVal = 'Proses';
                        }
                    }

                    // CASE 1: Induk diisi, Sub kosong -> Kegiatan Tunggal / Baris Induk eksplisit
                    if ($indukText !== '' && $subText === '') {
                        $katVal = $normalizeKategori($rawKat, 'Rencana Kerja');
                        $created = Kegiatan::create([
                            'user_id' => $targetUserId,
                            'periode_akademik_id' => $rowPeriodeId,
                            'kategori' => $katVal,
                            'uraian_tugas' => $indukText,
                            'hari' => $hariVal,
                            'estimasi_tanggal_mulai' => $estTglMulaiVal,
                            'estimasi_jam_mulai' => $estJamMulaiVal,
                            'estimasi_tanggal_selesai' => $estTglSelesaiVal ?: $estTglMulaiVal,
                            'estimasi_jam_selesai' => $estJamSelesaiVal,
                            'status' => $statusVal,
                        ]);
                        $currentParent = $created;
                        $parentCache[mb_strtolower($indukText)] = $created;
                        $count++;
                        continue;
                    }

                    // CASE 2: Induk diisi & Sub diisi sejajar di baris yang sama
                    if ($indukText !== '' && $subText !== '') {
                        $katVal = $normalizeKategori($rawKat, 'Rencana Kerja');
                        $cacheKey = mb_strtolower($indukText);

                        if (isset($parentCache[$cacheKey])) {
                            $parentModel = $parentCache[$cacheKey];
                        } else {
                            $parentModel = Kegiatan::where('user_id', $targetUserId)
                                ->whereNull('parent_id')
                                ->where('uraian_tugas', $indukText)
                                ->orderByDesc('id')
                                ->first();

                            if (!$parentModel) {
                                $parentModel = Kegiatan::create([
                                    'user_id' => $targetUserId,
                                    'periode_akademik_id' => $rowPeriodeId,
                                    'kategori' => $katVal,
                                    'uraian_tugas' => $indukText,
                                    'hari' => $hariVal,
                                    'estimasi_tanggal_mulai' => $estTglMulaiVal,
                                    'estimasi_jam_mulai' => $estJamMulaiVal,
                                    'estimasi_tanggal_selesai' => $estTglSelesaiVal ?: $estTglMulaiVal,
                                    'estimasi_jam_selesai' => $estJamSelesaiVal,
                                    'status' => 'Belum Dimulai',
                                ]);
                                $count++;
                            }
                            $parentCache[$cacheKey] = $parentModel;
                        }

                        $currentParent = $parentModel;

                        Kegiatan::create([
                            'parent_id' => $parentModel->id,
                            'user_id' => $targetUserId,
                            'periode_akademik_id' => $rowPeriodeId,
                            'kategori' => $katVal,
                            'uraian_tugas' => $subText,
                            'hari' => $hariVal,
                            'estimasi_tanggal_mulai' => $estTglMulaiVal,
                            'estimasi_jam_mulai' => $estJamMulaiVal,
                            'estimasi_tanggal_selesai' => $estTglSelesaiVal ?: $estTglMulaiVal,
                            'estimasi_jam_selesai' => $estJamSelesaiVal,
                            'status' => $statusVal,
                        ]);
                        $syncParentDateRange($parentModel, $estTglMulaiVal, $estTglSelesaiVal);
                        $count++;
                        continue;
                    }

                    // CASE 3: Induk kosong (atau hasil Merge Cells), Sub diisi -> otomatis ikut Induk di atasnya
                    if ($indukText === '' && $subText !== '') {
                        if ($currentParent) {
                            $katVal = $normalizeKategori($rawKat, $currentParent->kategori ?: 'Rencana Kerja');
                            Kegiatan::create([
                                'parent_id' => $currentParent->id,
                                'user_id' => $targetUserId,
                                'periode_akademik_id' => $rowPeriodeId,
                                'kategori' => $katVal,
                                'uraian_tugas' => $subText,
                                'hari' => $hariVal,
                                'estimasi_tanggal_mulai' => $estTglMulaiVal,
                                'estimasi_jam_mulai' => $estJamMulaiVal,
                                'estimasi_tanggal_selesai' => $estTglSelesaiVal ?: $estTglMulaiVal,
                                'estimasi_jam_selesai' => $estJamSelesaiVal,
                                'status' => $statusVal,
                            ]);
                            $syncParentDateRange($currentParent, $estTglMulaiVal, $estTglSelesaiVal);
                            $count++;
                        } else {
                            // Fallback aman jika tidak ada induk di atasnya
                            $katVal = $normalizeKategori($rawKat, 'Rencana Kerja');
                            Kegiatan::create([
                                'user_id' => $targetUserId,
                                'periode_akademik_id' => $rowPeriodeId,
                                'kategori' => $katVal,
                                'uraian_tugas' => $subText,
                                'hari' => $hariVal,
                                'estimasi_tanggal_mulai' => $estTglMulaiVal,
                                'estimasi_jam_mulai' => $estJamMulaiVal,
                                'estimasi_tanggal_selesai' => $estTglSelesaiVal ?: $estTglMulaiVal,
                                'estimasi_jam_selesai' => $estJamSelesaiVal,
                                'status' => $statusVal,
                            ]);
                            $count++;
                        }
                    }
                }

                Alert::success('Berhasil', "Berhasil mengimpor {$count} data kegiatan (termasuk struktur Induk & Sub-Kegiatan) dari Excel.")->toToast();
                return redirect()->back();
            }

            // =================================================================
            // 5B. Pemetaan Kolom Format Lama / Export Laporan (Backward Compatible)
            // =================================================================
            $estTglMulaiIndex = false;
            $estJamMulaiIndex = false;
            $estTglSelesaiIndex = false;
            $estJamSelesaiIndex = false;
            $estimasiIndex = false;
            $realisasiIndex = false;
            $hasilKerjaIndex = false;
            $rtlIndex = false;
            $buktiIndex = false;
            $periodeIndex = false;
            $statusIndex = false;

            if ($isExportLaporan) {
                $uraianIndex = array_search('uraian tugas', $header);
                if ($uraianIndex === false) $uraianIndex = array_search('uraian_tugas', $header) ?: 2;
                $hariIndex = array_search('hari', $header);
                $estimasiIndex = array_search('estimasi pelaksanaan', $header);
                $realisasiIndex = array_search('realisasi pelaksanaan', $header);
                $statusIndex = array_search('status & berkas', $header);
                if ($statusIndex === false) $statusIndex = array_search('status', $header);
                $hasilKerjaIndex = array_search('indikator kinerja', $header);
                if ($hasilKerjaIndex === false) $hasilKerjaIndex = array_search('hasil_kerja', $header);
                $rtlIndex = array_search('rencana tindak lanjut', $header);
                if ($rtlIndex === false) $rtlIndex = array_search('rencana_tindak_lanjut', $header);
                $buktiIndex = array_search('bukti', $header);
            } else {
                $uraianIndex = array_search('uraian_tugas', $header);
                if ($uraianIndex === false) $uraianIndex = 0;
                $periodeIndex = array_search('periode_akademik', $header);
                $hariIndex = array_search('hari', $header);
                $estTglMulaiIndex = array_search('estimasi_tanggal_mulai', $header);
                $estJamMulaiIndex = array_search('estimasi_jam_mulai', $header);
                $estTglSelesaiIndex = array_search('estimasi_tanggal_selesai', $header);
                $estJamSelesaiIndex = array_search('estimasi_jam_selesai', $header);
                $statusIndex = array_search('status', $header);
            }

            $count = 0;

            for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
                $row = $rows[$i];

                $uraianTugas = isset($row[$uraianIndex]) ? trim((string) $row[$uraianIndex]) : '';
                if (empty($uraianTugas)) {
                    continue;
                }

                // Bersihkan tag rekan kerja dari uraian tugas jika ada, misal: "\n[Tag: Ahmad, Siti]"
                $uraianTugas = preg_replace('/\n?\[Tag:.*?\]/is', '', $uraianTugas);
                $uraianTugas = trim($uraianTugas);
                if (empty($uraianTugas)) {
                    continue;
                }

                // Resolusi Periode Akademik per-baris jika di file template ada kolom periode
                if ($periodeIndex !== false && !empty($row[$periodeIndex])) {
                    $rowPeriodeId = $this->resolvePeriodeAkademik(trim((string) $row[$periodeIndex]), $resolvedGlobalPeriodeId);
                } else {
                    $rowPeriodeId = $resolvedGlobalPeriodeId;
                }

                // Hari
                $hariVal = ($hariIndex !== false && !empty($row[$hariIndex])) ? trim((string) $row[$hariIndex]) : null;
                if ($hariVal === '-') $hariVal = null;

                // Estimasi Waktu & Jam
                $estTglMulaiVal = null;
                $estJamMulaiVal = null;
                $estTglSelesaiVal = null;
                $estJamSelesaiVal = null;

                if ($isExportLaporan && $estimasiIndex !== false && !empty($row[$estimasiIndex])) {
                    $estText = (string) $row[$estimasiIndex];
                    if (preg_match('/Mulai:\s*([0-9\/\-\.]+)(?:\s+([0-9:]+))?/i', $estText, $mStart)) {
                        $estTglMulaiVal = $this->parseExcelDate($mStart[1]);
                        $estJamMulaiVal = isset($mStart[2]) ? $this->parseExcelTime($mStart[2]) : null;
                    }
                    if (preg_match('/Selesai:\s*([0-9\/\-\.]+)(?:\s+([0-9:]+))?/i', $estText, $mEnd)) {
                        $estTglSelesaiVal = $this->parseExcelDate($mEnd[1]);
                        $estJamSelesaiVal = isset($mEnd[2]) ? $this->parseExcelTime($mEnd[2]) : null;
                    }
                } elseif (!$isExportLaporan) {
                    $rawEstTglMulai = ($estTglMulaiIndex !== false && !empty($row[$estTglMulaiIndex])) ? $row[$estTglMulaiIndex] : null;
                    $rawEstJamMulai = ($estJamMulaiIndex !== false && !empty($row[$estJamMulaiIndex])) ? $row[$estJamMulaiIndex] : null;
                    $rawEstTglSelesai = ($estTglSelesaiIndex !== false && !empty($row[$estTglSelesaiIndex])) ? $row[$estTglSelesaiIndex] : null;
                    $rawEstJamSelesai = ($estJamSelesaiIndex !== false && !empty($row[$estJamSelesaiIndex])) ? $row[$estJamSelesaiIndex] : null;

                    $estTglMulaiVal = $this->parseExcelDate($rawEstTglMulai);
                    $estJamMulaiVal = $this->parseExcelTime($rawEstJamMulai);
                    $estTglSelesaiVal = $this->parseExcelDate($rawEstTglSelesai);
                    $estJamSelesaiVal = $this->parseExcelTime($rawEstJamSelesai);
                }

                // Realisasi Waktu (khusus format export laporan jika ada)
                $tglMulaiVal = null;
                $waktuMulaiVal = null;
                $tglSelesaiVal = null;
                $waktuSelesaiVal = null;

                if ($isExportLaporan && $realisasiIndex !== false && !empty($row[$realisasiIndex])) {
                    $realText = (string) $row[$realisasiIndex];
                    if (preg_match('/Mulai:\s*([0-9\/\-\.]+)(?:\s+([0-9:]+))?/i', $realText, $mRStart)) {
                        $tglMulaiVal = $this->parseExcelDate($mRStart[1]);
                        $waktuMulaiVal = isset($mRStart[2]) ? $this->parseExcelTime($mRStart[2]) : null;
                    }
                    if (preg_match('/Selesai:\s*([0-9\/\-\.]+)(?:\s+([0-9:]+))?/i', $realText, $mREnd)) {
                        $tglSelesaiVal = $this->parseExcelDate($mREnd[1]);
                        $waktuSelesaiVal = isset($mREnd[2]) ? $this->parseExcelTime($mREnd[2]) : null;
                    }
                }

                // Status
                $statusVal = 'Belum Dimulai';
                if ($statusIndex !== false && !empty($row[$statusIndex])) {
                    $rawStatus = trim((string) $row[$statusIndex]);
                    if (stripos($rawStatus, 'Selesai') !== false) {
                        $statusVal = 'Selesai';
                    } elseif (stripos($rawStatus, 'Proses') !== false || stripos($rawStatus, 'Berjalan') !== false) {
                        $statusVal = 'Proses';
                    } elseif (stripos($rawStatus, 'Belum') !== false) {
                        $statusVal = 'Belum Dimulai';
                    }
                }

                // Indikator Kinerja / Hasil Kerja
                $hasilKerjaVal = null;
                if ($hasilKerjaIndex !== false && !empty($row[$hasilKerjaIndex])) {
                    $txt = trim((string) $row[$hasilKerjaIndex]);
                    if ($txt !== '-' && $txt !== '') {
                        $hasilKerjaVal = $txt;
                    }
                }

                // Rencana Tindak Lanjut
                $rtlVal = null;
                if ($rtlIndex !== false && !empty($row[$rtlIndex])) {
                    $txt = trim((string) $row[$rtlIndex]);
                    if ($txt !== '-' && $txt !== '') {
                        $rtlVal = $txt;
                    }
                }

                // External Link Bukti
                $urlExternalVal = null;
                if ($buktiIndex !== false && !empty($row[$buktiIndex])) {
                    $buktiText = (string) $row[$buktiIndex];
                    if (preg_match('/Link External:\s*(https?:\/\/[^\s\n\r]+)/i', $buktiText, $mUrl)) {
                        $urlExternalVal = trim($mUrl[1]);
                    }
                }

                $createdRk = RencanaKerja::create([
                    'user_id' => $targetUserId,
                    'periode_akademik_id' => $rowPeriodeId,
                    'kategori' => 'Rencana Kerja',
                    'uraian_tugas' => $uraianTugas,
                    'hari' => $hariVal,
                    'estimasi_tanggal_mulai' => $estTglMulaiVal,
                    'estimasi_jam_mulai' => $estJamMulaiVal,
                    'estimasi_tanggal_selesai' => $estTglSelesaiVal,
                    'estimasi_jam_selesai' => $estJamSelesaiVal,
                    'tanggal_mulai' => $tglMulaiVal,
                    'waktu_mulai' => $waktuMulaiVal,
                    'tanggal_selesai' => $tglSelesaiVal,
                    'waktu_selesai' => $waktuSelesaiVal,
                    'status' => $statusVal,
                    'hasil_kerja' => $hasilKerjaVal,
                    'rencana_tindak_lanjut' => $rtlVal,
                    'url_external' => $urlExternalVal,
                ]);

                $count++;
            }

            $sourceFormat = $isExportLaporan ? 'File Hasil Export Laporan' : 'Template Standar';
            Alert::success('Berhasil', "Berhasil mengimpor {$count} data Rutinitas (Terdeteksi format: {$sourceFormat}).")
                ->toToast()
                ->autoClose(5000)
                ->timerProgressBar();

            return redirect()->back();
        } catch (\Exception $e) {
            Alert::error('Gagal', 'Gagal memproses file Excel: ' . $e->getMessage())->toToast();
            return redirect()->back();
        }
    }

    /**
     * Helper to resolve or create PeriodeAkademik from Excel text.
     */
    protected function resolvePeriodeAkademik(?string $rawPeriodeName, int $fallbackPeriodeId): int
    {
        $rawPeriodeName = trim((string) $rawPeriodeName);

        if (empty($rawPeriodeName)) {
            return $fallbackPeriodeId;
        }

        // 1. Exact match (case-insensitive)
        $exact = PeriodeAkademik::where('nama_periode', $rawPeriodeName)->first();
        if ($exact) {
            return $exact->id;
        }

        $normalize = function (string $str): string {
            $s = strtolower($str);
            $s = str_replace('ganjil', 'gasal', $s);
            $s = str_replace('semester', '', $s);
            return preg_replace('/\s+/', ' ', trim($s));
        };

        $normInput = $normalize($rawPeriodeName);
        $allPeriodes = PeriodeAkademik::all();

        // 2. Normalized exact match (e.g. "2026/2027 Semester Ganjil" <-> "2026/2027 Gasal")
        foreach ($allPeriodes as $p) {
            if ($normalize($p->nama_periode) === $normInput) {
                return $p->id;
            }
        }

        // 3. Substring match
        foreach ($allPeriodes as $p) {
            $normDb = $normalize($p->nama_periode);
            if (!empty($normInput) && (str_contains($normDb, $normInput) || str_contains($normInput, $normDb))) {
                return $p->id;
            }
        }

        // 4. Create new PeriodeAkademik if not found in DB so Excel data is strictly preserved
        $newPeriode = PeriodeAkademik::firstOrCreate([
            'nama_periode' => $rawPeriodeName,
        ]);

        return $newPeriode->id;
    }

    /**
     * Helper to parse any Excel date format into YYYY-MM-DD string.
     */
    protected function parseExcelDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $valueStr = trim((string) $value);
        if ($valueStr === '' || $valueStr === '-') {
            return null;
        }

        // If numeric, it might be an Excel date serial number (e.g., 45497)
        if (is_numeric($valueStr) && (float) $valueStr > 20000) {
            try {
                $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $valueStr);
                return $dt->format('Y-m-d');
            } catch (\Throwable $e) {
                // fallback
            }
        }

        // Common date formats found in MS Excel imports
        $formats = [
            'Y-m-d',
            'm/d/Y',
            'n/j/Y',
            'd/m/Y',
            'j/n/Y',
            'Y/m/d',
            'd-m-Y',
            'j-n-Y',
            'Y.m.d',
            'd.m.Y',
            'm-d-Y',
            'n-j-Y',
        ];

        foreach ($formats as $fmt) {
            try {
                $dt = \DateTime::createFromFormat('!' . $fmt, $valueStr);
                if ($dt && $dt->format($fmt) === $valueStr) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // continue
            }
        }

        // General strtotime fallback
        try {
            $ts = strtotime($valueStr);
            if ($ts !== false && $ts > 0) {
                return date('Y-m-d', $ts);
            }
        } catch (\Throwable $e) {
            // continue
        }

        return null;
    }

    /**
     * Helper to parse any Excel time format into HH:MM:SS string.
     */
    protected function parseExcelTime($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $valueStr = trim((string) $value);
        if ($valueStr === '' || $valueStr === '-') {
            return null;
        }

        // If numeric, it might be an Excel day fraction (e.g. 0.38055)
        if (is_numeric($valueStr) && (float) $valueStr < 1.0) {
            try {
                $seconds = round((float) $valueStr * 86400);
                $hours = floor($seconds / 3600);
                $minutes = floor(($seconds % 3600) / 60);
                $secs = $seconds % 60;
                return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
            } catch (\Throwable $e) {
                // fallback
            }
        }

        // Common time formats found in MS Excel imports
        $formats = [
            'H:i:s',
            'H:i',
            'G:i:s',
            'G:i',
            'g:i A',
            'g:i a',
            'h:i A',
            'h:i a',
        ];

        foreach ($formats as $fmt) {
            try {
                $dt = \DateTime::createFromFormat($fmt, $valueStr);
                if ($dt) {
                    return $dt->format('H:i:s');
                }
            } catch (\Throwable $e) {
                // continue
            }
        }

        // General strtotime fallback
        try {
            $ts = strtotime($valueStr);
            if ($ts !== false) {
                return date('H:i:s', $ts);
            }
        } catch (\Throwable $e) {
            // continue
        }

        return null;
    }

    /**
     * Export Rencana Kerja to Excel
     */
    public function exportExcel(Request $request)
    {
        $authUser = Auth::user();

        $query = Kegiatan::with(['user', 'periodeAkademik', 'taggedUsers', 'milestones']);

        if ($authUser) {
            if ($authUser->isAdmin() || $authUser->isPimpinanRektorat()) {
                // Superadmin, Admin, Pimpinan Rektorat -> Seluruh data
                if ($request->filled('user_id')) {
                    $query->where(function ($q) use ($request) {
                        $q->where('user_id', $request->user_id)
                          ->orWhereHas('taggedUsers', function ($qu) use ($request) {
                              $qu->where('users.id', $request->user_id);
                          });
                    });
                }
            } elseif ($authUser->isPimpinanUnit()) {
                // Pimpinan Unit -> Unit miliknya (baik pemilik maupun rekan kerja yang di-tag)
                $query->where(function ($q) use ($authUser) {
                    $q->whereHas('user', function ($qu) use ($authUser) {
                        $qu->where('unit', $authUser->unit);
                    })->orWhereHas('taggedUsers', function ($qu) use ($authUser) {
                        $qu->where('unit', $authUser->unit);
                    });
                });
                if ($request->filled('user_id')) {
                    $query->where(function ($q) use ($request) {
                        $q->where('user_id', $request->user_id)
                          ->orWhereHas('taggedUsers', function ($qu) use ($request) {
                              $qu->where('users.id', $request->user_id);
                          });
                    });
                }
            } else {
                // Staff regular -> Milik sendiri atau yang di-tag ke mereka
                $targetId = $authUser->id;
                $query->where(function ($q) use ($targetId) {
                    $q->where('user_id', $targetId)
                      ->orWhereHas('taggedUsers', function ($qu) use ($targetId) {
                          $qu->where('users.id', $targetId);
                      });
                });
            }
        }

        $filterType = $request->input('filter_type', 'periode');
        $startDate = $request->input('tanggal_mulai') ?: $request->input('start_date');
        $endDate = $request->input('tanggal_selesai') ?: $request->input('end_date');

        if ($filterType === 'range' || (!$request->filled('periode_akademik_id') && ($startDate || $endDate))) {
            if ($startDate && $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('tanggal_mulai', [$startDate, $endDate])
                      ->orWhereBetween('tanggal_selesai', [$startDate, $endDate])
                      ->orWhereBetween('estimasi_tanggal_mulai', [$startDate, $endDate])
                      ->orWhereBetween('estimasi_tanggal_selesai', [$startDate, $endDate])
                      ->orWhere(function ($sub) use ($startDate, $endDate) {
                          $sub->whereDate('created_at', '>=', $startDate)
                              ->whereDate('created_at', '<=', $endDate);
                      });
                });
            } elseif ($startDate) {
                $query->where(function ($q) use ($startDate) {
                    $q->whereDate('tanggal_mulai', '>=', $startDate)
                      ->orWhereDate('estimasi_tanggal_mulai', '>=', $startDate)
                      ->orWhereDate('created_at', '>=', $startDate);
                });
            } elseif ($endDate) {
                $query->where(function ($q) use ($endDate) {
                    $q->whereDate('tanggal_selesai', '<=', $endDate)
                      ->orWhereDate('estimasi_tanggal_selesai', '<=', $endDate)
                      ->orWhereDate('created_at', '<=', $endDate);
                });
            }
        } else {
            if ($request->filled('periode_akademik_id')) {
                $query->where('periode_akademik_id', $request->periode_akademik_id);
            }
        }

        if ($request->filled('jabatan')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('user', function ($qu) use ($request) {
                    $qu->where('jabatan', $request->jabatan);
                })->orWhereHas('taggedUsers', function ($qt) use ($request) {
                    $qt->where('jabatan', $request->jabatan);
                });
            });
        }

        $items = $query->latest()->get();

        // Staff Info Header Metadata
        $namaStaff = 'SEMUA STAFF';
        $jabatanStaff = 'SEMUA JABATAN';
        $unitStaff = 'SEMUA UNIT';

        $targetUser = null;
        if ($request->filled('user_id')) {
            $targetUser = \App\Models\User::find($request->user_id);
        } elseif ($authUser && !$authUser->isAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit()) {
            $targetUser = $authUser;
        }

        if ($targetUser) {
            $namaStaff = strtoupper($targetUser->name);
            $jabatanStaff = strtoupper($targetUser->jabatan ?? '-');
            $unitStaff = strtoupper($targetUser->unit ?? '-');
        } elseif ($request->filled('jabatan') && ($u = \App\Models\User::where('jabatan', $request->jabatan)->first())) {
            $namaStaff = strtoupper($u->name);
            $jabatanStaff = strtoupper($u->jabatan ?? '-');
            $unitStaff = strtoupper($u->unit ?? '-');
        } elseif ($items->count() > 0 && $items->pluck('user_id')->unique()->count() === 1) {
            $firstUser = $items->first()->user;
            if ($firstUser) {
                $namaStaff = strtoupper($firstUser->name);
                $jabatanStaff = strtoupper($firstUser->jabatan ?? '-');
                $unitStaff = strtoupper($firstUser->unit ?? '-');
            }
        }

        // Periode Akademik / Rentang Tanggal Text (Lookup by request, item relation, or latest record)
        $periodeText = 'SEMUA PERIODE';
        if ($filterType === 'range' || (!$request->filled('periode_akademik_id') && ($startDate || $endDate))) {
            if ($startDate && $endDate) {
                $periodeText = date('d/m/Y', strtotime($startDate)) . ' - ' . date('d/m/Y', strtotime($endDate));
            } elseif ($startDate) {
                $periodeText = 'DARI ' . date('d/m/Y', strtotime($startDate));
            } elseif ($endDate) {
                $periodeText = 'SAMPAI ' . date('d/m/Y', strtotime($endDate));
            }
        } else {
            if ($request->filled('periode_akademik_id') && ($p = \App\Models\PeriodeAkademik::find($request->periode_akademik_id))) {
                $periodeText = strtoupper($p->nama_periode);
            } elseif ($items->count() > 0 && $items->first()->periodeAkademik) {
                $periodeText = strtoupper($items->first()->periodeAkademik->nama_periode);
            } else {
                $latestP = \App\Models\PeriodeAkademik::latest()->first();
                if ($latestP) {
                    $periodeText = strtoupper($latestP->nama_periode);
                }
            }
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Rutinitas');

        // Row 1: Title (Merged A1:K1 across all columns)
        $titleText = 'LAPORAN RENCANA KERJA DAN REALISASI KERJA (' . $periodeText . ')';
        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', $titleText);
        $sheet->getStyle('A1:K1')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:K1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('15432D');
        $sheet->getStyle('A1:K1')->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Row 3, 4, 5: Metadata Staff (Periode Akademik removed to prevent duplication)
        $sheet->setCellValue('A3', 'NAMA STAFF');
        $sheet->setCellValue('B3', ':');
        $sheet->setCellValue('C3', $namaStaff);
        $sheet->getStyle('A3')->getFont()->setBold(true);
        $sheet->getStyle('C3')->getFont()->setBold(true);

        $sheet->setCellValue('A4', 'JABATAN');
        $sheet->setCellValue('B4', ':');
        $sheet->setCellValue('C4', $jabatanStaff);
        $sheet->getStyle('A4')->getFont()->setBold(true);
        $sheet->getStyle('C4')->getFont()->setBold(true);

        $sheet->setCellValue('A5', 'UNIT');
        $sheet->setCellValue('B5', ':');
        $sheet->setCellValue('C5', $unitStaff);
        $sheet->getStyle('A5')->getFont()->setBold(true);
        $sheet->getStyle('C5')->getFont()->setBold(true);

        // Row 7: Table Header Columns (10 Grouped Columns matching PDF layout)
        $headers = [
            'A7' => 'NO',
            'B7' => 'HARI',
            'C7' => 'URAIAN TUGAS',
            'D7' => 'ESTIMASI PELAKSANAAN',
            'E7' => 'REALISASI PELAKSANAAN',
            'F7' => 'DURASI',
            'G7' => 'STATUS & BERKAS',
            'H7' => 'INDIKATOR KINERJA',
            'I7' => 'RENCANA TINDAK LANJUT',
            'J7' => 'BUKTI',
            'K7' => 'MILESTONE',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        $headerRange = 'A7:K7';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('15432D');
        $sheet->getStyle($headerRange)->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(7)->setRowHeight(25);

        $rowNum = 8;
        $no = 1;

        foreach ($items as $item) {
            $durasiStr = '-';
            if (!empty($item->waktu_mulai) && !empty($item->waktu_selesai) && $item->waktu_selesai !== '00:00:00') {
                try {
                    $tglMulaiStr = !empty($item->tanggal_mulai) ? $item->tanggal_mulai : now()->format('Y-m-d');
                    $tglSelesaiStr = !empty($item->tanggal_selesai) ? $item->tanggal_selesai : $tglMulaiStr;
                    $startTs = strtotime($tglMulaiStr . ' ' . $item->waktu_mulai);
                    $endTs = strtotime($tglSelesaiStr . ' ' . $item->waktu_selesai);
                    $diffInSeconds = max(0, $endTs - $startTs);

                    $days = floor($diffInSeconds / 86400);
                    $hours = floor(($diffInSeconds % 86400) / 3600);
                    $minutes = floor(($diffInSeconds % 3600) / 60);
                    $seconds = $diffInSeconds % 60;

                    $durasiParts = [];
                    if ($days > 0) $durasiParts[] = $days . 'h';
                    if ($hours > 0) $durasiParts[] = $hours . 'j';
                    if ($minutes > 0) $durasiParts[] = $minutes . 'm';
                    if ($seconds > 0 || empty($durasiParts)) $durasiParts[] = $seconds . 's';
                    $durasiStr = implode(' ', $durasiParts);
                } catch (\Exception $e) {
                    $durasiStr = '-';
                }
            }

            $estStr = 'Mulai: ' . ($item->estimasi_tanggal_mulai ? date('d/m/Y', strtotime($item->estimasi_tanggal_mulai)) : '-') . ($item->estimasi_jam_mulai ? ' ' . substr($item->estimasi_jam_mulai, 0, 5) : '') . "\n" .
                     'Selesai: ' . ($item->estimasi_tanggal_selesai ? date('d/m/Y', strtotime($item->estimasi_tanggal_selesai)) : '-') . ($item->estimasi_jam_selesai ? ' ' . substr($item->estimasi_jam_selesai, 0, 5) : '');

            $realStr = 'Mulai: ' . ($item->tanggal_mulai ? date('d/m/Y', strtotime($item->tanggal_mulai)) : '-') . ($item->waktu_mulai ? ' ' . substr($item->waktu_mulai, 0, 5) : '') . "\n" .
                      'Selesai: ' . ($item->tanggal_selesai && $item->waktu_selesai !== '00:00:00' ? date('d/m/Y', strtotime($item->tanggal_selesai)) . ' ' . substr($item->waktu_selesai, 0, 5) : '-');

            $fileLinkStr = $item->file ? asset('storage/' . $item->file) : '-';
            $extLinkStr = $item->url_external ?? '-';
            $hasilKerjaText = !empty($item->hasil_kerja) ? trim(strip_tags($item->hasil_kerja)) : '-';

            $buktiStr = 'Berkas: ' . $fileLinkStr . "\n" .
                        'Link External: ' . $extLinkStr;

            $taggedNames = '';
            if ($item->taggedUsers->count() > 0) {
                $taggedNames = "\n[Tag: " . implode(', ', $item->taggedUsers->pluck('name')->toArray()) . ']';
            }

            $milestoneStr = '-';
            if ($item->milestones->count() > 0) {
                $milestoneLines = [];
                foreach ($item->milestones as $ms) {
                    $milestoneLines[] = '- ' . $ms->nama_milestone . ' (' . $ms->status . ', ' . $ms->formatted_durasi . ')';
                }
                $milestoneStr = implode("\n", $milestoneLines);
            }

            $sheet->setCellValue('A' . $rowNum, $no++);
            $sheet->setCellValue('B' . $rowNum, $item->hari ?? '-');
            $sheet->setCellValue('C' . $rowNum, $item->uraian_tugas . $taggedNames);
            $sheet->setCellValue('D' . $rowNum, $estStr);
            $sheet->setCellValue('E' . $rowNum, $realStr);
            $sheet->setCellValue('F' . $rowNum, $durasiStr);
            $sheet->setCellValue('G' . $rowNum, $item->status ?? 'Selesai');
            $sheet->setCellValue('H' . $rowNum, $hasilKerjaText);
            $sheet->setCellValue('I' . $rowNum, !empty($item->rencana_tindak_lanjut) ? trim(strip_tags($item->rencana_tindak_lanjut)) : '-');
            $sheet->setCellValue('J' . $rowNum, $buktiStr);
            $sheet->setCellValue('K' . $rowNum, $milestoneStr);

            // Alignments & Styles
            $sheet->getStyle('A' . $rowNum . ':B' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
            $sheet->getStyle('C' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
            $sheet->getStyle('D' . $rowNum . ':E' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
            $sheet->getStyle('F' . $rowNum . ':G' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
            $sheet->getStyle('H' . $rowNum . ':K' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);

            $rowNum++;
        }

        // Apply Borders & Wrap Text
        $lastRow = max(7, $rowNum - 1);
        $tableRange = 'A7:K' . $lastRow;
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setRGB('CCCCCC');
        $sheet->getStyle($tableRange)->getAlignment()->setWrapText(true);

        // Column Widths
        $colWidths = [
            'A' => 6,
            'B' => 10,
            'C' => 35,
            'D' => 26,
            'E' => 26,
            'F' => 12,
            'G' => 15,
            'H' => 32,
            'I' => 32,
            'J' => 32,
            'K' => 35,
        ];
        foreach ($colWidths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $safeStaff = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $namaStaff)));
        $safePeriode = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $periodeText)));

        $filename = ($safeStaff ?: 'Semua Staff') . '_' . ($safePeriode ?: 'Periode Akademik') . '_laporan rencana kerja.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export Rencana Kerja to PDF
     */
    public function exportPdf(Request $request)
    {
        $authUser = auth()->user();
        $query = Kegiatan::with(['user', 'periodeAkademik', 'taggedUsers', 'milestones']);

        if ($authUser) {
            if ($authUser->isAdmin() || $authUser->isPimpinanRektorat()) {
                if ($request->filled('user_id')) {
                    $query->where(function ($q) use ($request) {
                        $q->where('user_id', $request->user_id)
                          ->orWhereHas('taggedUsers', function ($qu) use ($request) {
                              $qu->where('users.id', $request->user_id);
                          });
                    });
                }
            } elseif ($authUser->isPimpinanUnit()) {
                $query->where(function ($q) use ($authUser) {
                    $q->whereHas('user', function ($qu) use ($authUser) {
                        $qu->where('unit', $authUser->unit);
                    })->orWhereHas('taggedUsers', function ($qu) use ($authUser) {
                        $qu->where('unit', $authUser->unit);
                    });
                });
                if ($request->filled('user_id')) {
                    $query->where(function ($q) use ($request) {
                        $q->where('user_id', $request->user_id)
                          ->orWhereHas('taggedUsers', function ($qu) use ($request) {
                              $qu->where('users.id', $request->user_id);
                          });
                    });
                }
            } else {
                // Staff regular -> Milik sendiri atau yang di-tag ke mereka
                $targetId = $authUser->id;
                $query->where(function ($q) use ($targetId) {
                    $q->where('user_id', $targetId)
                      ->orWhereHas('taggedUsers', function ($qu) use ($targetId) {
                          $qu->where('users.id', $targetId);
                      });
                });
            }
        }

        $filterType = $request->input('filter_type', 'periode');
        $startDate = $request->input('tanggal_mulai') ?: $request->input('start_date');
        $endDate = $request->input('tanggal_selesai') ?: $request->input('end_date');

        if ($filterType === 'range' || (!$request->filled('periode_akademik_id') && ($startDate || $endDate))) {
            if ($startDate && $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('tanggal_mulai', [$startDate, $endDate])
                      ->orWhereBetween('tanggal_selesai', [$startDate, $endDate])
                      ->orWhereBetween('estimasi_tanggal_mulai', [$startDate, $endDate])
                      ->orWhereBetween('estimasi_tanggal_selesai', [$startDate, $endDate])
                      ->orWhere(function ($sub) use ($startDate, $endDate) {
                          $sub->whereDate('created_at', '>=', $startDate)
                              ->whereDate('created_at', '<=', $endDate);
                      });
                });
            } elseif ($startDate) {
                $query->where(function ($q) use ($startDate) {
                    $q->whereDate('tanggal_mulai', '>=', $startDate)
                      ->orWhereDate('estimasi_tanggal_mulai', '>=', $startDate)
                      ->orWhereDate('created_at', '>=', $startDate);
                });
            } elseif ($endDate) {
                $query->where(function ($q) use ($endDate) {
                    $q->whereDate('tanggal_selesai', '<=', $endDate)
                      ->orWhereDate('estimasi_tanggal_selesai', '<=', $endDate)
                      ->orWhereDate('created_at', '<=', $endDate);
                });
            }
        } else {
            if ($request->filled('periode_akademik_id')) {
                $query->where('periode_akademik_id', $request->periode_akademik_id);
            }
        }

        if ($request->filled('jabatan')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('user', function ($qu) use ($request) {
                    $qu->where('jabatan', $request->jabatan);
                })->orWhereHas('taggedUsers', function ($qt) use ($request) {
                    $qt->where('jabatan', $request->jabatan);
                });
            });
        }

        $items = $query->latest()->get();

        $namaStaff = 'SEMUA STAFF';
        $jabatanStaff = 'SEMUA JABATAN';
        $unitStaff = 'SEMUA UNIT';

        $targetUser = null;
        if ($request->filled('user_id')) {
            $targetUser = \App\Models\User::find($request->user_id);
        } elseif ($authUser && !$authUser->isAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit()) {
            $targetUser = $authUser;
        }

        if ($targetUser) {
            $namaStaff = strtoupper($targetUser->name);
            $jabatanStaff = strtoupper($targetUser->jabatan ?? '-');
            $unitStaff = strtoupper($targetUser->unit ?? '-');
        } elseif ($request->filled('jabatan') && ($u = \App\Models\User::where('jabatan', $request->jabatan)->first())) {
            $namaStaff = strtoupper($u->name);
            $jabatanStaff = strtoupper($u->jabatan ?? '-');
            $unitStaff = strtoupper($u->unit ?? '-');
        } elseif ($items->count() > 0 && $items->pluck('user_id')->unique()->count() === 1) {
            $firstUser = $items->first()->user;
            if ($firstUser) {
                $namaStaff = strtoupper($firstUser->name);
                $jabatanStaff = strtoupper($firstUser->jabatan ?? '-');
                $unitStaff = strtoupper($firstUser->unit ?? '-');
            }
        }

        // Periode Akademik / Rentang Tanggal Text (Lookup by request, item relation, or latest record)
        $periodeText = 'SEMUA PERIODE';
        if ($filterType === 'range' || (!$request->filled('periode_akademik_id') && ($startDate || $endDate))) {
            if ($startDate && $endDate) {
                $periodeText = date('d/m/Y', strtotime($startDate)) . ' - ' . date('d/m/Y', strtotime($endDate));
            } elseif ($startDate) {
                $periodeText = 'DARI ' . date('d/m/Y', strtotime($startDate));
            } elseif ($endDate) {
                $periodeText = 'SAMPAI ' . date('d/m/Y', strtotime($endDate));
            }
        } else {
            if ($request->filled('periode_akademik_id') && ($p = \App\Models\PeriodeAkademik::find($request->periode_akademik_id))) {
                $periodeText = strtoupper($p->nama_periode);
            } elseif ($items->count() > 0 && $items->first()->periodeAkademik) {
                $periodeText = strtoupper($items->first()->periodeAkademik->nama_periode);
            } else {
                $latestP = \App\Models\PeriodeAkademik::latest()->first();
                if ($latestP) {
                    $periodeText = strtoupper($latestP->nama_periode);
                }
            }
        }

        $safeStaff = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $namaStaff)));
        $safePeriode = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $periodeText)));
        $filename = ($safeStaff ?: 'Semua Staff') . '_' . ($safePeriode ?: 'Periode Akademik') . '_laporan rencana kerja.pdf';

        $pdf = Pdf::loadView('pages.rencanakerja.pdf', compact('items', 'namaStaff', 'jabatanStaff', 'unitStaff', 'periodeText'))
            ->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * Quick update tagged users from list modal.
     */
    public function updateTags(Request $request, RencanaKerja $rencanaKerja)
    {
        return $this->executeUpdateTags($request, $rencanaKerja);
    }

    /**
     * Toggle pin status on a top-level kegiatan so priority/ongoing projects stay on top.
     */
    public function togglePin(Request $request, $id)
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('kegiatans', 'is_pinned')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kolom sematan belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.',
            ], 422);
        }

        $kegiatan = Kegiatan::findOrFail($id);
        $authUser = Auth::user();

        if (!$authUser || ($kegiatan->user_id !== $authUser->id && !$authUser->isAdmin())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki izin untuk menyematkan kegiatan ini.',
            ], 403);
        }

        $kegiatan->is_pinned = !$kegiatan->is_pinned;
        $kegiatan->save();

        return response()->json([
            'status' => 'success',
            'is_pinned' => (bool) $kegiatan->is_pinned,
            'message' => $kegiatan->is_pinned
                ? 'Kegiatan berhasil disematkan di paling atas.'
                : 'Sematan kegiatan dilepas.',
        ]);
    }

    private function renderCheckboxColumn(Kegiatan $row, ?User $authUser): string
    {
        $canBulk = false;
        if ($authUser) {
            if ($authUser->isAdmin() || $authUser->isPimpinanRektorat() || $authUser->isPimpinanUnit()) {
                $canBulk = true;
            } elseif ($row->user_id === $authUser->id) {
                $canBulk = true;
            }
        }
        if ($canBulk) {
            return '<input type="checkbox" class="form-check-input select-row-checkbox" value="' . $row->id . '" style="cursor: pointer; width: 18px; height: 18px;">';
        }
        return '';
    }

    private function renderJamColumn(Kegiatan $row, bool $showDate = false): string
    {
        $datePrefix = '';
        if ($showDate) {
            $dt = $row->tanggal_mulai ?: ($row->estimasi_tanggal_mulai ?: ($row->created_at ? $row->created_at->format('Y-m-d') : null));
            if ($dt) {
                Carbon::setLocale('id');
                $formattedDate = Carbon::parse($dt)->translatedFormat('d M Y');
                $datePrefix = '<div class="fw-semibold text-nowrap mb-0.5" style="font-size: 0.72rem; color: #046B26;">' . e($formattedDate) . '</div>';
            }
        }

        $hasRealMulai = !empty($row->waktu_mulai) && $row->waktu_mulai !== '00:00:00';
        $hasRealSelesai = !empty($row->waktu_selesai) && $row->waktu_selesai !== '00:00:00';
        $hasEstMulai = !empty($row->estimasi_jam_mulai) && $row->estimasi_jam_mulai !== '00:00:00';
        $hasEstSelesai = !empty($row->estimasi_jam_selesai) && $row->estimasi_jam_selesai !== '00:00:00';

        $estText = '';
        if ($hasEstMulai || $hasEstSelesai) {
            $estStart = $hasEstMulai ? substr($row->estimasi_jam_mulai, 0, 5) : '';
            $estEnd = $hasEstSelesai ? substr($row->estimasi_jam_selesai, 0, 5) : '';
            $estText = ($estStart && $estEnd) ? ($estStart . ' - ' . $estEnd) : ($estStart ?: 's.d ' . $estEnd);
        }

        if ($hasRealMulai && $hasRealSelesai) {
            $realStart = substr($row->waktu_mulai, 0, 5);
            $realEnd = substr($row->waktu_selesai, 0, 5);
            $realText = $realStart . ' - ' . $realEnd;

            $tooltip = 'Realisasi: ' . $realText . ' WIB' . ($estText ? ' | Estimasi: ' . $estText . ' WIB' : '');

            $html = $datePrefix . '<div class="fw-semibold text-dark font-monospace text-nowrap" style="font-size: 0.84rem;" title="' . e($tooltip) . '">' . e($realText) . '</div>';
            if ($estText) {
                $html .= '<div class="text-muted font-monospace text-nowrap" style="font-size: 0.72rem;" title="' . e($tooltip) . '">Est: ' . e($estText) . '</div>';
            }
            return $html;
        }

        if ($hasRealMulai && !$hasRealSelesai) {
            $realStart = substr($row->waktu_mulai, 0, 5);
            $isPause = ($row->status === 'Di-pause');
            $badgeStatus = $isPause
                ? '<span class="badge bg-warning-subtle text-warning border" style="font-size: 0.68rem; padding: 1px 4px;">Pause</span>'
                : '<span class="badge bg-primary-subtle text-primary border" style="font-size: 0.68rem; padding: 1px 4px;">Aktif</span>';

            $tooltip = 'Mulai: ' . $realStart . ' WIB (' . ($isPause ? 'Di-pause' : 'Sedang Berjalan') . ')' . ($estText ? ' | Estimasi: ' . $estText . ' WIB' : '');

            $html = $datePrefix . '<div class="fw-semibold text-primary font-monospace text-nowrap" style="font-size: 0.84rem;" title="' . e($tooltip) . '">' . e($realStart) . ' - ' . $badgeStatus . '</div>';
            if ($estText) {
                $html .= '<div class="text-muted font-monospace text-nowrap" style="font-size: 0.72rem;" title="' . e($tooltip) . '">Est: ' . e($estText) . '</div>';
            }
            return $html;
        }

        if ($estText) {
            return $datePrefix . '<div class="fw-semibold text-secondary font-monospace text-nowrap" style="font-size: 0.84rem;" title="Estimasi: ' . e($estText) . ' WIB">' . e($estText) . '</div><div class="text-muted" style="font-size: 0.70rem;">Estimasi</div>';
        }

        return $datePrefix ?: '<span class="text-muted small">-</span>';
    }

    private function formatDateGroupLabel(Kegiatan $row, bool $ignorePinned = false): string
    {
        if (!$ignorePinned && !empty($row->is_pinned)) {
            return 'Disematkan (Prioritas)';
        }

        $startRaw = $row->tanggal_mulai ?: ($row->estimasi_tanggal_mulai ?: ($row->created_at ? $row->created_at->format('Y-m-d') : null));
        if (!$startRaw) {
            return 'Kegiatan Terdaftar';
        }

        Carbon::setLocale('id');
        $startCarbon = Carbon::parse($startRaw)->startOfDay();

        $endRaw = $row->tanggal_selesai ?: $row->estimasi_tanggal_selesai;
        $endCarbon = $endRaw ? Carbon::parse($endRaw)->startOfDay() : null;

        // Jika memiliki sub-kegiatan yang tanggalnya melebihi tanggal akhir induk, ikutkan dalam rentang
        if ($row->relationLoaded('subKegiatans') && $row->subKegiatans->isNotEmpty()) {
            foreach ($row->subKegiatans as $sub) {
                $subDateRaw = $sub->tanggal_selesai ?: ($sub->tanggal_mulai ?: ($sub->estimasi_tanggal_selesai ?: $sub->estimasi_tanggal_mulai));
                if ($subDateRaw) {
                    $subCarbon = Carbon::parse($subDateRaw)->startOfDay();
                    if ($subCarbon->lt($startCarbon)) {
                        $startCarbon = $subCarbon;
                    }
                    if (!$endCarbon || $subCarbon->gt($endCarbon)) {
                        $endCarbon = $subCarbon;
                    }
                }
            }
        }

        if ($endCarbon && $endCarbon->gt($startCarbon)) {
            return $startCarbon->translatedFormat('l, d M Y') . ' – ' . $endCarbon->translatedFormat('l, d M Y');
        }

        return $startCarbon->translatedFormat('l, d F Y');
    }

    private function renderTotalJamColumn(Kegiatan $row, ?string $groupLabel = null): string
    {
        $seconds = \App\Helpers\KinerjaWaktuHelper::hitungDetikRealisasi($row);
        $isRunning = in_array($row->status ?? '', ['Proses', 'Berjalan']);
        if ($seconds > 0 || $isRunning) {
            $h = floor($seconds / 3600);
            $m = floor(($seconds % 3600) / 60);

            if ($h > 0 && $m > 0) {
                $formatted = $h . ' jam ' . $m . ' menit';
            } elseif ($h > 0) {
                $formatted = $h . ' jam';
            } elseif ($m > 0) {
                $formatted = $m . ' menit';
            } else {
                $formatted = '< 1 menit';
            }

            $jamNum = round($seconds / 3600, 1);
            $jamDecimal = str_replace('.', ',', (string)$jamNum) . ' jam';
            $tooltip = $formatted . ' (setara ' . $jamDecimal . ')';

            if ($isRunning) {
                $grp = $groupLabel ?: $this->formatDateGroupLabel($row);

                $targetTs = 0;
                if (!empty($row->estimasi_tanggal_selesai)) {
                    $endT = $row->estimasi_jam_selesai ?: '23:59:59';
                    $targetTs = strtotime($row->estimasi_tanggal_selesai . ' ' . $endT);
                }

                return '<span class="live-running-timer fw-medium text-dark small text-nowrap" data-id="' . $row->id . '" data-type="rencana-kerja" data-target-ts="' . $targetTs . '" data-base-seconds="' . $seconds . '" data-timestamp="' . time() . '" data-group-date="' . e($grp) . '" title="' . e($tooltip) . '">' . e($formatted) . '</span>';
            }

            return '<span class="fw-medium text-dark small text-nowrap" title="' . e($tooltip) . '">' . e($formatted) . '</span>';
        }
        return '<span class="text-muted small">-</span>';
    }

    private function renderJenisColumn(Kegiatan $row): string
    {
        $kat = strtolower($row->kategori ?? 'rutin');
        if (str_contains($kat, 'insidentil') || str_contains($kat, 'insidental')) {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 11px; font-weight: 500; background-color: #f8fafc; color: #334155; border-color: #cbd5e1;"><span class="me-1" style="color: #64748b; font-size: 8px;">●</span> Insidental</span>';
        } elseif (str_contains($kat, 'panitia') || str_contains($kat, 'kepanitiaan')) {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 11px; font-weight: 500; background-color: #f8fafc; color: #1864ab; border-color: #cbd5e1;"><span class="me-1" style="color: #228be6; font-size: 8px;">●</span> Kepanitiaan</span>';
        }
        return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 11px; font-weight: 500; background-color: #f8fafc; color: #334155; border-color: #cbd5e1;"><span class="me-1" style="color: #64748b; font-size: 8px;">●</span> Rutinitas</span>';
    }

    private function renderStatusBadgeColumn(Kegiatan $row): string
    {
        $st = $row->status ?? 'Belum Dimulai';
        if ($st === 'Disetujui' || $st === 'Selesai') {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 500; background-color: #ecfdf5; color: #065f46; border-color: #a7f3d0;"><i class="bi bi-patch-check-fill me-1" style="color: #059669;"></i>Disetujui</span>';
        } elseif ($st === 'Menunggu Validasi') {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 600; background-color: #fffbeb; color: #b45309; border-color: #fde68a;"><i class="bi bi-clock-history me-1" style="color: #d97706;"></i>Menunggu Validasi</span>';
        } elseif ($st === 'Perlu Revisi') {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 600; background-color: #fff7ed; color: #c2410c; border-color: #fed7aa;"><i class="bi bi-exclamation-circle-fill me-1" style="color: #ea580c;"></i>Perlu Revisi</span>';
        } elseif ($st === 'Ditolak') {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 600; background-color: #fef2f2; color: #991b1b; border-color: #fecaca;"><i class="bi bi-x-circle-fill me-1" style="color: #dc2626;"></i>Ditolak</span>';
        } elseif (in_array($st, ['Proses', 'Berjalan'])) {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 600; background-color: #eff6ff; color: #1d4ed8; border-color: #bfdbfe;"><i class="bi bi-play-circle-fill me-1" style="color: #2563eb;"></i>Berjalan</span>';
        } elseif ($st === 'Di-pause') {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 600; background-color: #fef2f2; color: #991b1b; border-color: #fecaca;"><i class="bi bi-pause-circle-fill me-1" style="color: #dc2626;"></i>Di-pause</span>';
        } elseif ($st === 'Draft') {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 500; background-color: #f8fafc; color: #475569; border-color: #cbd5e1;">Draft</span>';
        } elseif ($st === 'Terverifikasi') {
            return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 500; background-color: #f8fafc; color: #334155; border-color: #cbd5e1;">Terverifikasi</span>';
        }
        return '<span class="badge rounded-pill border px-2.5 py-1 text-nowrap" style="font-size: 0.76rem; font-weight: 500; background-color: #f8fafc; color: #475569; border-color: #cbd5e1;">Belum Dimulai</span>';
    }

    private function renderActionColumn(Kegiatan $row, ?User $authUser): string
    {
        $html = '<div class="d-inline-flex align-items-center justify-content-center flex-nowrap" style="gap: 6px;">';

        $html .= '<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center btn-detail-task" data-id="' . $row->id . '" title="Tampilkan Rincian (Detail, Berkas & Validasi)" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-eye fs-6"></i></button>';

        $st = $row->status ?? 'Belum Dimulai';
        $wMulai = !empty($row->waktu_mulai) && $row->waktu_mulai !== '00:00:00';
        $wSelesai = !empty($row->waktu_selesai) && $row->waktu_selesai !== '00:00:00';
        $canValidate = $authUser && $authUser->canValidateTask($row);

        if ($st === 'Menunggu Validasi') {
            if ($canValidate) {
                $html .= '<button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center justify-content-center" onclick="window.validateTaskQuick(' . $row->id . ', \'approve\')" title="Setujui Tugas (Validasi)" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-check-lg fs-5"></i></button>';
                $html .= '<button type="button" class="btn btn-sm d-inline-flex align-items-center justify-content-center btn-validation-revise" onclick="window.openReviseModal(' . $row->id . ')" title="Minta Revisi" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0; background-color: #fffbeb; border: 1.5px solid #d97706; color: #b45309;"><i class="bi bi-arrow-repeat fs-6" style="color: #d97706;"></i></button>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center" onclick="window.openRejectModal(' . $row->id . ')" title="Tolak Tugas" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-x-lg fs-6"></i></button>';
            } else {
                $html .= '<span class="badge border d-inline-flex align-items-center px-2 py-1" style="font-size: 0.72rem; height: 30px; background-color: #fffbeb; color: #b45309; border-color: #fde68a !important;" title="Menunggu validasi atasan"><i class="bi bi-hourglass-split me-1" style="color: #d97706;"></i>Menunggu</span>';
            }
        } elseif ($st === 'Perlu Revisi') {
            $html .= '<button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center" onclick="window.startTaskQuick(' . $row->id . ')" title="Kerjakan Perbaikan / Revisi" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-play-fill fs-5"></i></button>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center justify-content-center" onclick="window.resubmitValidationQuick(' . $row->id . ')" title="Ajukan Ulang Validasi ke Atasan" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-send-check-fill fs-6"></i></button>';
        } elseif ($st === 'Disetujui' || $st === 'Selesai' || $wSelesai) {
            if ($authUser && $authUser->canUnlockTasks()) {
                $html .= '<button type="button" class="btn btn-sm d-inline-flex align-items-center justify-content-center btn-validation-revise" onclick="window.reopenTaskQuick(' . $row->id . ')" title="Buka Kunci / Kerjakan Lagi" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0; background-color: #fffbeb; border: 1.5px solid #d97706; color: #b45309;"><i class="bi bi-unlock-fill fs-6" style="color: #d97706;"></i></button>';
            }
        } elseif ($st === 'Di-pause') {
            $html .= '<button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center justify-content-center" onclick="window.startTaskQuick(' . $row->id . ')" title="Lanjutkan Tugas" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-play-fill fs-5"></i></button>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center" onclick="window.stopTaskQuick(' . $row->id . ')" title="Selesaikan Tugas & Ajukan Validasi" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-stop-fill fs-5"></i></button>';
        } elseif (in_array($st, ['Proses', 'Berjalan']) || ($wMulai && !$wSelesai)) {
            $html .= '<button type="button" class="btn btn-sm d-inline-flex align-items-center justify-content-center btn-validation-revise" onclick="window.pauseTaskQuick(' . $row->id . ')" title="Jeda / Pause Tugas" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0; background-color: #fffbeb; border: 1.5px solid #d97706; color: #b45309;"><i class="bi bi-pause-fill fs-5" style="color: #d97706;"></i></button>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center" onclick="window.stopTaskQuick(' . $row->id . ')" title="Selesaikan Tugas & Ajukan Validasi" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-stop-fill fs-5"></i></button>';
        } else {
            $html .= '<button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center" onclick="window.startTaskQuick(' . $row->id . ')" title="Mulai Kerjakan" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-play-fill fs-5"></i></button>';
        }

        $canEdit = $authUser && ($authUser->isAdmin() || $authUser->isPimpinanUnit() || $row->user_id === $authUser->id);
        if ($canEdit) {
            $subCountForDelete = ($row->relationLoaded('subKegiatans') && $row->subKegiatans) ? $row->subKegiatans->count() : 0;
            $html .= '<a href="' . route('rencana-kerja.edit', $row->id) . '" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center" title="Edit Tugas" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-pencil-square fs-6"></i></a>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center" onclick="window.deleteRencanaKerja(' . $row->id . ', ' . $subCountForDelete . ')" title="Hapus" style="width: 32px; height: 32px; padding: 0; border-radius: 6px; flex-shrink: 0;"><i class="bi bi-trash fs-6"></i></button>';
        }

        $html .= '</div>';
        return $html;
    }
}
