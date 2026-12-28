<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\PeriodeAkademik;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExternalActivityController extends Controller
{
    /**
     * Health check endpoint untuk memastikan koneksi API integrasi aktif.
     */
    public function health(): JsonResponse
    {
        $apps = \App\Models\ExternalApp::getActiveApps()
            ->pluck('code')
            ->values();

        return response()->json([
            'status' => 'ok',
            'service' => 'SIM Kinerja UIS Batam Integration API',
            'registered_apps' => $apps,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Menerima log aktivitas kinerja harian dari sistem eksternal (MyBAAK, SIHUMAS, dll.)
     * dan otomatis menyimpannya sebagai Induk Harian -> Sub-Kegiatan (atau kegiatan tunggal).
     */
    public function store(Request $request): JsonResponse
    {
        $sourceApp = strtolower(trim((string) $request->input('source_app', '')));
        Log::info('[UIS Integration] Incoming request', [
            'source_app' => $sourceApp,
            'user_identifier' => $request->input('user_identifier'),
            'user_name' => $request->input('user_name'),
            'external_ref' => $request->input('external_ref'),
            'status' => $request->input('status'),
        ]);

        $appConfig = \App\Models\ExternalApp::findActiveByCode($sourceApp);

        if ($sourceApp === '' || !$appConfig) {
            return response()->json([
                'status' => 'error',
                'message' => 'Aplikasi sumber (source_app) tidak terdaftar atau nonaktif.',
            ], 403);
        }
        $expectedKey = (string) ($appConfig['api_key'] ?? '');
        $providedKey = (string) ($request->header('X-API-Key') ?: $request->bearerToken() ?: '');

        if ($expectedKey === '' || $providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
            Log::warning('[UIS Integration] Invalid API Key', ['source_app' => $sourceApp]);
            return response()->json([
                'status' => 'error',
                'message' => 'API Key tidak valid atau belum dikonfigurasi.',
            ], 401);
        }

        $validated = $request->validate([
            'source_app' => ['required', 'string', 'max:50'],
            'user_identifier' => ['required', 'string', 'max:150'],
            'user_name' => ['nullable', 'string', 'max:150'],
            'uraian_tugas' => ['required', 'string', 'max:1000'],
            'external_ref' => ['nullable', 'string', 'max:120'],
            'parent_title' => ['nullable', 'string', 'max:255'],
            'as_standalone' => ['nullable', 'boolean'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['nullable', 'date'],
            'waktu_mulai' => ['nullable', 'string', 'max:8'],
            'waktu_selesai' => ['nullable', 'string', 'max:8'],
            'durasi_menit' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'status' => ['nullable', 'string', 'max:50'],
            'url_external' => ['nullable', 'url', 'max:500'],
            'hasil_kerja' => ['nullable', 'string', 'max:1000'],
        ]);

        // Cocokkan user berdasarkan email / username, dengan fallback nama inti (tanpa gelar)
        $identifier = trim($validated['user_identifier']);
        $user = User::where('email', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        if (!$user) {
            $nameCandidate = trim((string) ($validated['user_name'] ?? $identifier));
            $baseName = $this->extractBaseName($nameCandidate);
            if (mb_strlen($baseName) >= 4) {
                $user = User::get(['id', 'name', 'email', 'username'])->first(function (User $u) use ($baseName) {
                    return $this->extractBaseName($u->name) === $baseName;
                });
            }
        }

        if (!$user) {
            Log::warning('[UIS Integration] User not found', [
                'source_app' => $sourceApp,
                'user_identifier' => $identifier,
                'user_name' => $validated['user_name'] ?? null,
            ]);
            return response()->json([
                'status' => 'error',
                'message' => "Pengguna dengan identitas '{$identifier}' tidak ditemukan di SIM Kinerja.",
            ], 404);
        }

        // Bersihkan teks dari tag HTML
        $cleanUraian = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($validated['uraian_tugas']), ENT_QUOTES, 'UTF-8')));
        if ($cleanUraian === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Uraian tugas tidak boleh kosong.',
            ], 422);
        }

        // Siapkan normalisasi tanggal, jam, durasi, dan status terlebih dahulu (dipakai baik untuk insert maupun upsert/update status)
        $externalRef = !empty($validated['external_ref']) ? trim($validated['external_ref']) : null;
        $sourceTypeValue = $externalRef !== null ? ($sourceApp . ':' . $externalRef) : $sourceApp;

        $tanggal = !empty($validated['tanggal'])
            ? Carbon::parse($validated['tanggal'])->format('Y-m-d')
            : now()->format('Y-m-d');

        $hariMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $hari = $hariMap[Carbon::parse($tanggal)->format('l')] ?? null;

        $katRaw = strtolower(trim((string) ($validated['kategori'] ?? 'Rutinitas')));
        if (str_contains($katRaw, 'panitia')) {
            $kategori = 'Kepanitiaan';
        } elseif (str_contains($katRaw, 'insident')) {
            $kategori = 'Insidentil';
        } else {
            $kategori = 'Rencana Kerja';
        }

        $waktuMulai = !empty($validated['waktu_mulai']) ? $this->normalizeTime($validated['waktu_mulai']) : now()->format('H:i:s');
        $waktuSelesai = !empty($validated['waktu_selesai']) ? $this->normalizeTime($validated['waktu_selesai']) : null;
        $durasiDetik = 0;

        if (!empty($validated['durasi_menit'])) {
            $durasiDetik = ((int) $validated['durasi_menit']) * 60;
            if (!$waktuSelesai) {
                $waktuSelesai = Carbon::parse($tanggal . ' ' . $waktuMulai)->addMinutes((int) $validated['durasi_menit'])->format('H:i:s');
            }
        } elseif ($waktuMulai && $waktuSelesai) {
            $t1 = Carbon::parse($tanggal . ' ' . $waktuMulai);
            $t2 = Carbon::parse($tanggal . ' ' . $waktuSelesai);
            if ($t2->gt($t1)) {
                $durasiDetik = $t2->diffInSeconds($t1);
            }
        }

        $allowedStatuses = ['Belum Dimulai', 'Berjalan', 'Menunggu Validasi', 'Perlu Revisi', 'Ditolak', 'Disetujui', 'Selesai'];
        $status = !empty($validated['status']) && in_array($validated['status'], $allowedStatuses, true)
            ? $validated['status']
            : ($waktuSelesai ? 'Menunggu Validasi' : 'Belum Dimulai');

        // Upsert jika external_ref sudah ada -> perbarui status validasi, waktu, uraian, dan tautan
        if ($externalRef !== null) {
            $existing = Kegiatan::where('user_id', $user->id)
                ->where('source_type', $sourceTypeValue)
                ->first();

            if ($existing) {
                $updateData = [
                    'uraian_tugas' => $cleanUraian,
                    'status' => $status,
                ];
                if (!empty($validated['url_external'])) {
                    $updateData['url_external'] = $validated['url_external'];
                }
                if (!empty($validated['hasil_kerja'])) {
                    $updateData['hasil_kerja'] = $validated['hasil_kerja'];
                }
                if ($waktuSelesai) {
                    $updateData['waktu_selesai'] = $waktuSelesai;
                    $updateData['tanggal_selesai'] = $tanggal;
                    $updateData['durasi_detik'] = $durasiDetik;
                }
                if (in_array($status, ['Disetujui', 'Selesai'], true) && empty($existing->validated_at)) {
                    $updateData['validated_at'] = now();
                }

                $existing->update($updateData);

                // Jika semua sub di bawah induk sudah Disetujui/Selesai, ikut perbarui status induk harian
                if ($existing->parent_id && ($parent = Kegiatan::with('subKegiatans')->find($existing->parent_id))) {
                    $allDone = $parent->subKegiatans->isNotEmpty()
                        && $parent->subKegiatans->every(fn ($s) => in_array($s->status, ['Disetujui', 'Selesai'], true));
                    if ($allDone) {
                        $parent->update(['status' => 'Disetujui', 'validated_at' => $parent->validated_at ?? now()]);
                    } else {
                        $parent->touch();
                    }
                }

                Log::info('[UIS Integration] Activity updated (upsert)', [
                    'source_app' => $sourceApp,
                    'user_id' => $user->id,
                    'kegiatan_id' => $existing->id,
                    'status' => $status,
                ]);

                return response()->json([
                    'status' => 'updated',
                    'message' => 'Status & data aktivitas kinerja berhasil diperbarui di SIM Kinerja.',
                    'data' => [
                        'id' => $existing->id,
                        'parent_id' => $existing->parent_id,
                        'status' => $existing->status,
                    ],
                ], 200);
            }
        }

        $activePeriode = PeriodeAkademik::getActive() ?: PeriodeAkademik::first();
        $periodeId = $activePeriode ? $activePeriode->id : null;

        $asStandalone = (bool) ($validated['as_standalone'] ?? false);

        $created = DB::transaction(function () use (
            $asStandalone,
            $sourceApp,
            $appConfig,
            $validated,
            $user,
            $periodeId,
            $kategori,
            $tanggal,
            $hari,
            $cleanUraian,
            $waktuMulai,
            $waktuSelesai,
            $durasiDetik,
            $status,
            $sourceTypeValue
        ) {
            $parentId = null;

            if (!$asStandalone) {
                $parentTitle = !empty($validated['parent_title'])
                    ? trim($validated['parent_title'])
                    : ($appConfig['default_parent_title'] ?? ('Layanan Operasional ' . strtoupper($sourceApp)));

                // Cari atau buat 1 Induk Harian per user per aplikasi per tanggal
                $parent = Kegiatan::where('user_id', $user->id)
                    ->whereNull('parent_id')
                    ->where('source_type', $sourceApp . ':daily_parent')
                    ->where('uraian_tugas', $parentTitle)
                    ->where('estimasi_tanggal_mulai', $tanggal)
                    ->first();

                if (!$parent) {
                    $parent = Kegiatan::create([
                        'user_id' => $user->id,
                        'periode_akademik_id' => $periodeId,
                        'kategori' => $kategori,
                        'source_type' => $sourceApp . ':daily_parent',
                        'uraian_tugas' => $parentTitle,
                        'hari' => $hari,
                        'estimasi_tanggal_mulai' => $tanggal,
                        'estimasi_tanggal_selesai' => $tanggal,
                        'estimasi_jam_mulai' => $waktuMulai,
                        'estimasi_jam_selesai' => $waktuSelesai ?: $waktuMulai,
                        'status' => 'Berjalan',
                    ]);
                } else {
                    $parent->touch();
                }

                $parentId = $parent->id;
            }

            return Kegiatan::create([
                'parent_id' => $parentId,
                'user_id' => $user->id,
                'periode_akademik_id' => $periodeId,
                'kategori' => $kategori,
                'source_type' => $sourceTypeValue,
                'uraian_tugas' => $cleanUraian,
                'hari' => $hari,
                'estimasi_tanggal_mulai' => $tanggal,
                'estimasi_tanggal_selesai' => $tanggal,
                'estimasi_jam_mulai' => $waktuMulai,
                'estimasi_jam_selesai' => $waktuSelesai ?: $waktuMulai,
                'tanggal_mulai' => $waktuSelesai ? $tanggal : null,
                'waktu_mulai' => $waktuSelesai ? $waktuMulai : null,
                'tanggal_selesai' => $waktuSelesai ? $tanggal : null,
                'waktu_selesai' => $waktuSelesai,
                'durasi_detik' => $durasiDetik,
                'status' => $status,
                'url_external' => $validated['url_external'] ?? null,
                'hasil_kerja' => $validated['hasil_kerja'] ?? null,
            ]);
        });

        Log::info('[UIS Integration] Activity recorded', [
            'source_app' => $sourceApp,
            'user_id' => $user->id,
            'kegiatan_id' => $created->id,
            'parent_id' => $created->parent_id,
            'tanggal' => $tanggal,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Aktivitas kinerja harian berhasil dicatat di SIM Kinerja.',
            'data' => [
                'id' => $created->id,
                'parent_id' => $created->parent_id,
                'source_app' => $sourceApp,
                'tanggal' => $tanggal,
                'status' => $created->status,
            ],
        ], 201);
    }

    private function extractBaseName(string $fullName): string
    {
        // Ambil bagian sebelum koma pertama (buang gelar belakang seperti , S.Kom., M.Kom)
        $beforeComma = explode(',', $fullName)[0] ?? $fullName;
        // Buang gelar depan umum (Dr., Prof., Ir., H., Hj., Drs., Dra.)
        $cleaned = preg_replace('/^(prof\.|dr\.|drs\.|dra\.|ir\.|h\.|hj\.)\s*/iu', '', trim($beforeComma));
        $cleaned = preg_replace('/\s+/u', ' ', trim((string) $cleaned));
        return mb_strtolower($cleaned);
    }

    private function normalizeTime(string $time): string
    {
        $t = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $t)) {
            return $t . ':00';
        }
        return $t;
    }
}
