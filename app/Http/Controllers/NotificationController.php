<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\RencanaKerja;
use App\Models\Kepanitiaan;
use App\Models\Kegiatan;
use App\Models\Insidentil;

class NotificationController extends Controller
{
    /**
     * Gather all active notifications for the given user.
     *
     * @param  \App\Models\User|null  $authUser
     * @return \Illuminate\Support\Collection
     */
    public static function fetchData($authUser)
    {
        $notifications = collect();

        if (!$authUser) {
            return $notifications;
        }

        $today = Carbon::now()->format('Y-m-d');
        $readKeys = Cache::get('notif_read_keys_' . $authUser->id, []);
        $readAllAt = Cache::get('notif_read_all_' . $authUser->id, 0);

        $pushNotif = function ($data) use (&$notifications, $readKeys, $readAllAt) {
            $key = $data['key'] ?? null;
            $timestamp = $data['timestamp'] ?? 0;
            if ($key && (in_array($key, $readKeys) || ($readAllAt > 0 && $timestamp <= $readAllAt))) {
                return;
            }
            $notifications->push($data);
        };

        // 1. Permintaan Perubahan Estimasi dari bawahan (khusus Kepala Unit / Pimpinan & Admin, tidak ke Rektor)
        if (!$authUser->isRektor() && ($authUser->isAdmin() || $authUser->isPimpinanUnit())) {
            $unlockSources = [
                [
                    'model' => RencanaKerja::class,
                    'label' => 'Rutinitas',
                    'approve_route' => 'rencana-kerja.approve-extension',
                    'index_route' => 'rencana-kerja.index'
                ],
                [
                    'model' => Kepanitiaan::class,
                    'label' => 'Kepanitiaan',
                    'approve_route' => 'kepanitiaan.approve-extension',
                    'index_route' => 'kepanitiaan.index'
                ],
                [
                    'model' => Insidentil::class,
                    'label' => 'Insidentil',
                    'approve_route' => 'insidentil.approve-extension',
                    'index_route' => 'insidentil.index'
                ],
                [
                    'model' => Kegiatan::class,
                    'label' => 'Kegiatan',
                    'approve_route' => 'kegiatan.approve-extension',
                    'index_route' => 'kegiatan.index'
                ],
            ];

            foreach ($unlockSources as $src) {
                $unlockQuery = $src['model']::whereNotNull('estimasi_unlock_requested_at')->with('user');

                if (!$authUser->isAdmin()) {
                    $unlockQuery->where(function ($q) use ($authUser) {
                        $q->whereHas('user', function ($qu) use ($authUser) {
                            $qu->where('unit', $authUser->unit);
                        })->orWhere('estimasi_unlock_reason', 'like', '%[Tujuan: ' . $authUser->name . '%');
                    });
                }

                $unlockRequests = $unlockQuery->latest('estimasi_unlock_requested_at')->take(5)->get();

                foreach ($unlockRequests as $r) {
                    $ts = Carbon::parse($r->estimasi_unlock_requested_at)->timestamp;
                    $pushNotif([
                        'id' => $r->id,
                        'key' => 'ext_req_' . $r->id . '_' . $ts,
                        'type' => 'extension_request',
                        'action_type' => 'modal_approve',
                        'icon' => 'bi-unlock-fill text-warning',
                        'bg_color' => '#fef3c7',
                        'badge' => 'Persetujuan',
                        'badge_class' => 'bg-warning text-dark',
                        'title' => 'Permintaan Perubahan Estimasi (' . $src['label'] . ')',
                        'message' => ($r->user->name ?? '-') . ': ' . ($r->uraian_tugas ?? $r->nama_kegiatan ?? 'Tugas'),
                        'time' => 'Diajukan ' . Carbon::parse($r->estimasi_unlock_requested_at)->diffForHumans(),
                        'uraian' => $r->uraian_tugas ?? $r->nama_kegiatan ?? '-',
                        'pegawai' => $r->user->name ?? '-',
                        'reason' => $r->estimasi_unlock_reason ?? '-',
                        'tgl_selesai' => $r->estimasi_tanggal_selesai ?? date('Y-m-d'),
                        'jam_selesai' => $r->estimasi_jam_selesai ? substr($r->estimasi_jam_selesai, 0, 5) : '23:59',
                        'route' => route($src['approve_route'], $r->id),
                        'url' => route($src['index_route']),
                        'timestamp' => $ts,
                    ]);
                }
            }
        }

        // 2. Pemberitahuan Perpanjangan Disetujui (untuk pegawai yang meminta perpanjangan)
        $approvedSources = [
            ['model' => RencanaKerja::class, 'label' => 'Rutinitas', 'route' => 'rencana-kerja.index'],
            ['model' => Kepanitiaan::class, 'label' => 'Kepanitiaan', 'route' => 'kepanitiaan.index'],
            ['model' => Insidentil::class, 'label' => 'Insidentil', 'route' => 'insidentil.index'],
            ['model' => Kegiatan::class, 'label' => 'Kegiatan', 'route' => 'kegiatan.index'],
        ];

        foreach ($approvedSources as $src) {
            $approvedTasks = $src['model']::where('user_id', $authUser->id)
                ->whereNotNull('estimasi_unlock_approved_at')
                ->where('estimasi_unlock_approved_at', '>=', Carbon::now()->subDays(4))
                ->latest('estimasi_unlock_approved_at')
                ->take(3)
                ->get();

            foreach ($approvedTasks as $t) {
                $ts = Carbon::parse($t->estimasi_unlock_approved_at)->timestamp;
                $pushNotif([
                    'id' => $t->id,
                    'key' => 'ext_app_' . $t->id . '_' . $ts,
                    'type' => 'extension_approved',
                    'action_type' => 'navigate',
                    'icon' => 'bi-check-circle-fill text-success',
                    'bg_color' => '#dcfce7',
                    'badge' => 'Disetujui',
                    'badge_class' => 'bg-success text-white',
                    'title' => 'Perpanjangan Waktu Disetujui (' . $src['label'] . ')',
                    'message' => 'Estimasi tugas "' . Str::limit($t->uraian_tugas ?? $t->nama_kegiatan, 40) . '" disetujui s/d ' . ($t->estimasi_tanggal_selesai ? date('d/m/Y', strtotime($t->estimasi_tanggal_selesai)) : '-'),
                    'time' => Carbon::parse($t->estimasi_unlock_approved_at)->diffForHumans(),
                    'url' => route($src['route']),
                    'timestamp' => $ts,
                ]);
            }
        }

        // 3. Tugas Melewati Deadline (Overdue Tasks)
        $overdueTasks = RencanaKerja::where(function ($q) use ($authUser) {
                $q->where('user_id', $authUser->id)
                  ->orWhereHas('taggedUsers', function ($qu) use ($authUser) {
                      $qu->where('users.id', $authUser->id);
                  });
            })
            ->where('status', '!=', 'Selesai')
            ->whereNotNull('estimasi_tanggal_selesai')
            ->where('estimasi_tanggal_selesai', '<', $today)
            ->latest('estimasi_tanggal_selesai')
            ->take(3)
            ->get();

        foreach ($overdueTasks as $t) {
            $ts = Carbon::parse($t->estimasi_tanggal_selesai)->timestamp;
            $pushNotif([
                'id' => $t->id,
                'key' => 'overdue_' . $t->id . '_' . $ts,
                'type' => 'overdue',
                'action_type' => 'navigate',
                'icon' => 'bi-exclamation-triangle-fill text-danger',
                'bg_color' => '#fee2e2',
                'badge' => 'Terlambat',
                'badge_class' => 'bg-danger text-white',
                'title' => 'Tugas Melewati Deadline',
                'message' => Str::limit($t->uraian_tugas, 45),
                'time' => 'Batas: ' . date('d/m/Y', strtotime($t->estimasi_tanggal_selesai)),
                'url' => route('rencana-kerja.index'),
                'timestamp' => $ts,
            ]);
        }

        // 4. Tugas Sedang Berjalan (Running Tasks)
        $runningTasks = RencanaKerja::where(function ($q) use ($authUser) {
                $q->where('user_id', $authUser->id)
                  ->orWhereHas('taggedUsers', function ($qu) use ($authUser) {
                      $qu->where('users.id', $authUser->id);
                  });
            })
            ->where('status', 'Berjalan')
            ->latest()
            ->take(2)
            ->get();

        foreach ($runningTasks as $t) {
            $ts = Carbon::parse($t->last_started_at ?? $t->updated_at ?? now())->timestamp;
            $pushNotif([
                'id' => $t->id,
                'key' => 'running_' . $t->id . '_' . $ts,
                'type' => 'running',
                'action_type' => 'navigate',
                'icon' => 'bi-play-circle-fill text-primary',
                'bg_color' => '#dbeafe',
                'badge' => 'Berjalan',
                'badge_class' => 'bg-primary text-white',
                'title' => 'Tugas Sedang Berjalan',
                'message' => Str::limit($t->uraian_tugas, 45),
                'time' => 'Timer aktif saat ini',
                'url' => route('rencana-kerja.index'),
                'timestamp' => $ts,
            ]);
        }

        // 5. Penugasan / Ditandai dalam Tim Kepanitiaan
        if (method_exists($authUser, 'taggedKepanitiaans')) {
            $taggedKepanitiaans = $authUser->taggedKepanitiaans()
                ->where('status', '!=', 'Selesai')
                ->latest()
                ->take(3)
                ->get();

            foreach ($taggedKepanitiaans as $k) {
                $ts = Carbon::parse($k->updated_at ?? $k->created_at)->timestamp;
                $pushNotif([
                    'id' => $k->id,
                    'key' => 'tagged_' . $k->id . '_' . $ts,
                    'type' => 'tagged_kepanitiaan',
                    'action_type' => 'navigate',
                    'icon' => 'bi-people-fill text-info',
                    'bg_color' => '#e0f2fe',
                    'badge' => 'Penugasan',
                    'badge_class' => 'bg-info text-dark',
                    'title' => 'Penugasan Kepanitiaan',
                    'message' => Str::limit($k->nama_kegiatan ?? $k->uraian_tugas, 45),
                    'time' => 'Terdaftar dalam tim',
                    'url' => route('kepanitiaan.index'),
                    'timestamp' => $ts,
                ]);
            }
        }

        // 6. Notifikasi Permintaan Layanan (Panggilan Masuk untuk Staf Support & Layanan Selesai untuk Pemohon)
        if (\App\Models\PermintaanLayanan::tableReady()) {
            $incomingTickets = \App\Models\PermintaanLayanan::with('requester:id,name,unit')
                ->where('assignee_id', $authUser->id)
                ->where('status', 'Menunggu')
                ->latest('id')
                ->take(8)
                ->get();

            foreach ($incomingTickets as $tk) {
                $ts = $tk->created_at ? $tk->created_at->timestamp : time();
                $isUrgent = in_array($tk->prioritas, ['Tinggi', 'Mendesak'], true);
                $pushNotif([
                    'key' => 'layanan_in_' . $tk->id . '_' . $ts,
                    'type' => 'layanan_masuk',
                    'action_type' => 'navigate',
                    'icon' => $isUrgent ? 'bi-exclamation-triangle-fill text-danger' : 'bi-headset text-success',
                    'bg_color' => $isUrgent ? '#fee2e2' : '#E8F5EC',
                    'badge' => $isUrgent ? 'Tinggi' : 'Panggilan',
                    'badge_class' => $isUrgent ? 'bg-danger text-white' : 'bg-success text-white',
                    'title' => 'Permintaan ' . $tk->jenis_layanan,
                    'message' => ($tk->requester->name ?? 'Unit') . ': ' . Str::limit($tk->judul, 45),
                    'time' => $tk->created_at ? $tk->created_at->diffForHumans() : 'Baru saja',
                    'url' => route('permintaan-layanan.index', ['tab' => 'masuk']),
                    'timestamp' => $ts,
                ]);
            }

            $doneTickets = \App\Models\PermintaanLayanan::with('assignee:id,name')
                ->where('requester_id', $authUser->id)
                ->where('status', 'Selesai')
                ->where('completed_at', '>=', now()->subDays(3))
                ->latest('completed_at')
                ->take(5)
                ->get();

            foreach ($doneTickets as $tk) {
                $ts = $tk->completed_at ? $tk->completed_at->timestamp : time();
                $pushNotif([
                    'key' => 'layanan_done_' . $tk->id . '_' . $ts,
                    'type' => 'layanan_selesai',
                    'action_type' => 'navigate',
                    'icon' => 'bi-check-circle-fill text-success',
                    'bg_color' => '#E8F5EC',
                    'badge' => 'Selesai',
                    'badge_class' => 'bg-success text-white',
                    'title' => 'Layanan Selesai Ditangani',
                    'message' => ($tk->assignee->name ?? 'Support') . ': ' . Str::limit($tk->judul, 45),
                    'time' => $tk->completed_at ? $tk->completed_at->diffForHumans() : 'Baru saja',
                    'url' => route('permintaan-layanan.index', ['tab' => 'saya']),
                    'timestamp' => $ts,
                ]);
            }
        }

        // Urutkan notifikasi: Panggilan layanan & persetujuan waktu di atas, kemudian overdue, approved, running, tagged
        return $notifications->sortBy(function ($item) {
            $priority = [
                'layanan_masuk' => 0,
                'extension_request' => 1,
                'overdue' => 2,
                'layanan_selesai' => 3,
                'extension_approved' => 4,
                'running' => 5,
                'tagged_kepanitiaan' => 6,
            ];
            return $priority[$item['type']] ?? 99;
        })->values();
    }

    /**
     * AJAX endpoint to return fresh notifications data & HTML.
     */
    public function getNotifications(Request $request)
    {
        $authUser = Auth::user();

        if (!$authUser) {
            return response()->json([
                'success' => false,
                'count' => 0,
                'html' => '<li class="p-4 text-center text-muted small">Silakan login kembali.</li>',
            ], 401);
        }

        $notifications = self::fetchData($authUser);
        $count = $notifications->count();

        $html = view('layouts.dashboard.notification_items', compact('notifications'))->render();

        return response()->json([
            'success' => true,
            'count' => $count,
            'html' => $html,
        ]);
    }

    /**
     * AJAX endpoint to mark notifications as read.
     */
    public function markAsRead(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $key = $request->input('key');
        if ($key && $key !== 'all') {
            $readKeys = Cache::get('notif_read_keys_' . $authUser->id, []);
            if (!in_array($key, $readKeys)) {
                $readKeys[] = $key;
                Cache::put('notif_read_keys_' . $authUser->id, $readKeys, now()->addDays(30));
            }
        } else {
            Cache::put('notif_read_all_' . $authUser->id, Carbon::now()->timestamp, now()->addDays(30));
        }

        $notifications = self::fetchData($authUser);
        $count = $notifications->count();
        $html = view('layouts.dashboard.notification_items', compact('notifications'))->render();

        return response()->json([
            'success' => true,
            'message' => 'Pemberitahuan berhasil ditandai sudah dibaca.',
            'count' => $count,
            'html' => $html,
        ]);
    }
}
