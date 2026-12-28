<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\PeriodeAkademik;
use App\Models\StandarJamKerja;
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
            'url_external' => ['nullable', 'string', 'max:1000'],
            'hasil_kerja' => ['nullable', 'string', 'max:2000'],
        ]);

        // Cocokkan user berdasarkan email / username, dengan fallback nama inti (tanpa gelar)
        $identifier = trim($validated['user_identifier']);
        $user = User::where('email', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        if (!$user) {
            $nameCandidate = trim((string) ($validated['user_name'] ?? $identifier));
            $baseName = $this->extractBaseName($nameCandidate);
            $normalizedTarget = $this->normalizeIndonesianName($baseName);

            if (mb_strlen($baseName) >= 4) {
                $allUsers = User::get(['id', 'name', 'email', 'username']);

                // 1. Exact base name (setelah buang gelar depan & belakang, dengan/tanpa koma)
                $user = $allUsers->first(fn (User $u) => $this->extractBaseName($u->name) === $baseName);

                // 2. Varian ejaan Indonesia (mis. Muhammad vs Mohammad, Ahmad vs Achmad)
                if (!$user) {
                    $user = $allUsers->first(fn (User $u) => $this->normalizeIndonesianName($this->extractBaseName($u->name)) === $normalizedTarget);
                }

                // 3. Fallback toleransi typo ringan (levenshtein <= 2 & kata terakhir sama persis)
                if (!$user && mb_strlen($normalizedTarget) >= 8) {
                    $targetParts = explode(' ', $normalizedTarget);
                    $targetLast = end($targetParts);
                    $user = $allUsers->first(function (User $u) use ($normalizedTarget, $targetLast) {
                        $cand = $this->normalizeIndonesianName($this->extractBaseName($u->name));
                        if (mb_strlen($cand) < 8) {
                            return false;
                        }
                        $candParts = explode(' ', $cand);
                        return end($candParts) === $targetLast && levenshtein($cand, $normalizedTarget) <= 2;
                    });
                }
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

        // Poin A: Jam acara di pengajuan SIHUMAS bukan acuan lama kerja staf.
        // Gunakan durasi_menit eksplisit jika dikirim, atau Standar Jam Kerja (ABK) yang ditetapkan Kabid/Admin.
        if (!empty($validated['durasi_menit'])) {
            $resolvedMinutes = max(5, (int) $validated['durasi_menit']);
        } else {
            $resolvedMinutes = StandarJamKerja::resolveMinutesForTask($cleanUraian, $sourceApp);
        }

        $durasiDetik = $resolvedMinutes * 60;
        $waktuSelesai = Carbon::parse($tanggal . ' ' . $waktuMulai)->addMinutes($resolvedMinutes)->format('H:i:s');

        $allowedStatuses = ['Belum Dimulai', 'Berjalan', 'Menunggu Validasi', 'Perlu Revisi', 'Ditolak', 'Disetujui', 'Selesai'];
        // Aktivitas yang dikirim dari sistem eksternal (SIHUMAS/MyBAAK) adalah pekerjaan yang sudah dilaksanakan,
        // sehingga default status-nya Menunggu Validasi (bukan Belum Dimulai).
        $status = !empty($validated['status']) && in_array($validated['status'], $allowedStatuses, true)
            ? $validated['status']
            : 'Menunggu Validasi';

        $cleanUrlExternal = !empty($validated['url_external']) ? trim((string) $validated['url_external']) : null;
        $cleanHasilKerja = !empty($validated['hasil_kerja'])
            ? trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $validated['hasil_kerja']), ENT_QUOTES, 'UTF-8')))
            : null;

        // Upsert jika external_ref sudah ada -> perbarui status validasi, waktu, uraian, hasil kerja, dan tautan
        if ($externalRef !== null) {
            $existing = Kegiatan::where('user_id', $user->id)
                ->where('source_type', $sourceTypeValue)
                ->first();

            if ($existing) {
                $updateData = [
                    'uraian_tugas' => $cleanUraian,
                    'status' => $status,
                    'tanggal_mulai' => $tanggal,
                    'tanggal_selesai' => $tanggal,
                ];
                // Pertahankan durasi jika sudah pernah dikoreksi/ditetapkan manual oleh Kabid/Atasan
                if (empty($existing->is_durasi_manual)) {
                    $updateData['waktu_mulai'] = $waktuMulai;
                    $updateData['waktu_selesai'] = $waktuSelesai;
                    $updateData['durasi_detik'] = $durasiDetik;
                }
                if ($cleanUrlExternal !== null) {
                    $updateData['url_external'] = $cleanUrlExternal;
                }
                if ($cleanHasilKerja !== null) {
                    $updateData['hasil_kerja'] = $cleanHasilKerja;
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

        // Default langsung sebagai kegiatan utama (tanpa sub) kecuali diminta mengelompokkan via parent_title / as_standalone=false
        $asStandalone = array_key_exists('as_standalone', $validated)
            ? (bool) $validated['as_standalone']
            : empty($validated['parent_title']);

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
            $sourceTypeValue,
            $cleanUrlExternal,
            $cleanHasilKerja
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
                'estimasi_jam_selesai' => $waktuSelesai,
                'tanggal_mulai' => $tanggal,
                'waktu_mulai' => $waktuMulai,
                'tanggal_selesai' => $tanggal,
                'waktu_selesai' => $waktuSelesai,
                'durasi_detik' => $durasiDetik,
                'status' => $status,
                'validated_at' => in_array($status, ['Disetujui', 'Selesai'], true) ? now() : null,
                'url_external' => $cleanUrlExternal,
                'hasil_kerja' => $cleanHasilKerja,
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

    /**
     * Sinkronisasi hapus: menghapus kegiatan di SIM Kinerja ketika data sumber dihapus di SIHUMAS/MyBAAK.
     */
    public function destroy(Request $request): JsonResponse
    {
        $sourceApp = strtolower(trim((string) $request->input('source_app', '')));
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
            return response()->json([
                'status' => 'error',
                'message' => 'API Key tidak valid.',
            ], 401);
        }

        $externalRef = trim((string) $request->input('external_ref', ''));
        $externalRefPrefix = trim((string) $request->input('external_ref_prefix', ''));

        if ($externalRef === '' && $externalRefPrefix === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'external_ref atau external_ref_prefix wajib diisi.',
            ], 422);
        }

        $query = Kegiatan::query();
        if ($externalRef !== '') {
            $query->where('source_type', $sourceApp . ':' . $externalRef);
        } else {
            $query->where('source_type', 'like', $sourceApp . ':' . $externalRefPrefix . '%');
        }

        $items = $query->get();
        $deletedCount = 0;
        $parentIds = [];

        foreach ($items as $item) {
            if ($item->parent_id) {
                $parentIds[] = $item->parent_id;
            }
            $item->delete();
            $deletedCount++;
        }

        // Bersihkan daily parent jika sudah tidak memiliki sub-kegiatan tersisa
        foreach (array_unique($parentIds) as $pid) {
            $parent = Kegiatan::withCount('subKegiatans')->find($pid);
            if ($parent && $parent->source_type === ($sourceApp . ':daily_parent') && $parent->sub_kegiatans_count === 0) {
                $parent->delete();
            }
        }

        Log::info('[UIS Integration] Activity deleted via sync', [
            'source_app' => $sourceApp,
            'external_ref' => $externalRef ?: ($externalRefPrefix . '*'),
            'deleted_count' => $deletedCount,
        ]);

        return response()->json([
            'status' => 'success',
            'deleted_count' => $deletedCount,
            'message' => "{$deletedCount} kegiatan berhasil disinkronkan (dihapus).",
        ], 200);
    }

    private function extractBaseName(string $fullName): string
    {
        // 1. Ambil bagian sebelum koma pertama (buang gelar belakang seperti , S.Kom., M.Kom)
        $beforeComma = explode(',', $fullName)[0] ?? $fullName;
        // 2. Buang gelar depan umum (Dr., Prof., Ir., H., Hj., Drs., Dra.)
        $cleaned = preg_replace('/^(?:(?:prof|dr|drs|dra|ir|h|hj)\.?\s+)+/iu', '', trim($beforeComma));
        // 3. Buang gelar belakang yang ditulis TANPA koma (mis. "MUTIARA AYU MAWADDAH S.Kom M.IT", "RAGA PRASANDI SE")
        $degreePattern = '/(?:\s+(?:s\.?\s?(?:kom|t|e|sos|si|pd|h|ak|tr\.?\s?kom|ked|farm|kep|km|psi|ip|ag|pt|pi|ik|sn|hum|fil|th\.?i|pdi)|m\.?\s?(?:kom|it|m|t|e|si|pd|h|ak|cs|c\.s|kn|kes|sc|eng|ba|pa|ap|hum|ag|pdi)|a\.?\s?md(?:\.?\s?[a-z]+)?|ph\.?\s?d|se|st|mm|mt|sh|mh|sp|mp))+\.?$/iu';
        $cleaned = preg_replace($degreePattern, '', trim((string) $cleaned));
        $cleaned = preg_replace('/\s+/u', ' ', trim((string) $cleaned));
        return mb_strtolower($cleaned);
    }

    private function normalizeIndonesianName(string $baseName): string
    {
        $words = preg_split('/\s+/u', trim($baseName)) ?: [];
        $normalized = array_map(function (string $w) {
            $wClean = rtrim($w, '.');
            if (in_array($wClean, ['mohammad', 'mohamad', 'muhamad', 'mochammad', 'mochamad', 'muh', 'moh'], true)) {
                return 'muhammad';
            }
            if (in_array($wClean, ['achmad', 'akhmad'], true)) {
                return 'ahmad';
            }
            return $wClean;
        }, $words);

        return implode(' ', $normalized);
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
