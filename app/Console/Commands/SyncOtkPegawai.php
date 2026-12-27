<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\HierarchyOtkSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SyncOtkPegawai extends Command
{
    protected $signature = 'otk:sync-2024-2029 {--force : Jalankan sinkronisasi & hapus pegawai yang tidak ada di OTK baru tanpa konfirmasi}';

    protected $description = 'Sinkronisasi data pegawai & struktur OTK UIS 2024-2029 (Update) dari Excel, serta menghapus akun non-admin yang tidak tercantum di OTK terbaru.';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Sinkronkan seluruh data pegawai OTK 2024-2029 (Update) dan HAPUS akun non-admin yang tidak ada di daftar OTK terbaru?')) {
            $this->info('Dibatalkan.');
            return self::SUCCESS;
        }

        $otkRows = self::getMasterOtkRows();
        $existingUsers = User::query()->get();
        $matchedUserIds = [];
        $orderedOtkUserIds = [];
        $keptByNormName = [];
        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($otkRows, $existingUsers, &$matchedUserIds, &$orderedOtkUserIds, &$keptByNormName, &$createdCount, &$updatedCount) {
            foreach ($otkRows as $row) {
                $user = $this->findExistingUser($row['name'], $row['nidn'], $existingUsers, $matchedUserIds);
                $defaultRole = $this->inferRole($row['jabatan']);

                if ($user) {
                    $mergedRoles = $this->mergeRoles($user->roles, $defaultRole);
                    $updateData = [
                        'name' => $row['name'],
                        'jabatan' => $row['jabatan'],
                        'unit' => $row['unit'],
                        'roles' => $mergedRoles,
                        'is_active' => true,
                        'status' => 'Aktif',
                    ];

                    if (!empty($row['nidn'])) {
                        $updateData['nidn'] = $row['nidn'];
                    }
                    if (empty($user->username)) {
                        $updateData['username'] = User::generateUniqueUsername($row['name'], $user->email, $user->id);
                    }

                    $user->update($updateData);
                    $matchedUserIds[$user->id] = true;
                    $orderedOtkUserIds[] = $user->id;
                    $keptByNormName[HierarchyOtkSeeder::normalizeName($row['name'])] = $user->id;
                    $updatedCount++;
                } else {
                    $username = User::generateUniqueUsername($row['name']);
                    $email = $this->generateUniqueEmail($username);

                    $created = User::create([
                        'name' => $row['name'],
                        'username' => $username,
                        'email' => $email,
                        'password' => Hash::make('password123'),
                        'nidn' => $row['nidn'] ?: '-',
                        'unit' => $row['unit'],
                        'jabatan' => $row['jabatan'],
                        'roles' => $defaultRole,
                        'is_active' => true,
                        'status' => 'Aktif',
                    ]);
                    $matchedUserIds[$created->id] = true;
                    $orderedOtkUserIds[] = $created->id;
                    $keptByNormName[HierarchyOtkSeeder::normalizeName($row['name'])] = $created->id;
                    $existingUsers->push($created);
                    $createdCount++;
                }
            }

            // Hapus akun duplikat & akun yang TIDAK ada di OTK terbaru (kecuali akun sistem murni superadmin/admin)
            $protectedEmails = ['admin@uis.ac.id', 'admin@gmail.com', 'superadmin@uis.ac.id'];
            $protectedNames = ['admin', 'superadmin'];

            $usersToDelete = User::query()
                ->whereNotIn('id', array_keys($matchedUserIds))
                ->get()
                ->filter(function (User $u) use ($protectedEmails, $protectedNames) {
                    $email = strtolower(trim((string) $u->email));
                    $name = strtolower(trim((string) $u->name));
                    return !in_array($email, $protectedEmails, true) && !in_array($name, $protectedNames, true);
                });

            // Pindahkan riwayat tugas/absensi dari akun duplikat ke akun utama yang dipertahankan sebelum dihapus
            foreach ($usersToDelete as $del) {
                $normDel = HierarchyOtkSeeder::normalizeName($del->name);
                $targetUserId = $keptByNormName[$normDel] ?? null;
                if ($targetUserId && $targetUserId !== $del->id) {
                    if (\Illuminate\Support\Facades\Schema::hasTable('kegiatans')) {
                        DB::table('kegiatans')->where('user_id', $del->id)->update(['user_id' => $targetUserId]);
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('lpjs')) {
                        DB::table('lpjs')->where('user_id', $del->id)->update(['user_id' => $targetUserId]);
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('kepanitiaan_presensis')) {
                        DB::table('kepanitiaan_presensis')->where('user_id', $del->id)->update(['user_id' => $targetUserId]);
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('absensi_kinerjas')) {
                        DB::table('absensi_kinerjas')->where('user_id', $del->id)->update(['user_id' => $targetUserId]);
                    }
                }
            }

            $deleteIds = $usersToDelete->pluck('id')->all();
            if (!empty($deleteIds)) {
                User::whereIn('supervisor_id', $deleteIds)->update(['supervisor_id' => null]);
                if (\Illuminate\Support\Facades\Schema::hasTable('otk_members')) {
                    DB::table('otk_members')->whereIn('user_id', $deleteIds)->delete();
                }
                User::whereIn('id', $deleteIds)->delete();
            }

            // Bangun ulang tabel otk_members secara bersih (100% bebas duplikat, urut persis sesuai Excel)
            if (\Illuminate\Support\Facades\Schema::hasTable('otk_members')) {
                DB::table('otk_members')->delete();
                $now = now();
                $uniqueOrdered = array_values(array_unique($orderedOtkUserIds));
                $insertRows = [];
                foreach ($uniqueOrdered as $idx => $uid) {
                    $insertRows[] = [
                        'user_id' => $uid,
                        'sort_order' => $idx,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (!empty($insertRows)) {
                    DB::table('otk_members')->insert($insertRows);
                }
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('otk_sync_state')) {
                DB::table('otk_sync_state')->updateOrInsert(['id' => 1], ['synced_at' => now()]);
            }

            $this->info("Akun diperbarui : {$updatedCount}");
            $this->info("Akun baru dibuat: {$createdCount}");
            $this->info('Akun dihapus    : ' . count($deleteIds));
            $this->info('Total OTK unik  : ' . count(array_unique($orderedOtkUserIds)));
            foreach ($usersToDelete as $del) {
                $this->line("  - Dihapus: {$del->name} ({$del->jabatan})");
            }
        });

        // Jalankan pemetaan struktur hirarki supervisor_id sesuai OTK terbaru
        $seeder = new HierarchyOtkSeeder();
        $seeder->run();
        $this->info('Struktur Hirarki OTK 2024-2029 (supervisor_id) berhasil disinkronkan.');

        return self::SUCCESS;
    }

    private function findExistingUser(string $name, string $nidn, $existingUsers, array $matchedUserIds): ?User
    {
        $available = $existingUsers->reject(fn (User $u) => isset($matchedUserIds[$u->id]));

        // 1. Cocokkan nama ternormalisasi + alias
        $normTarget = HierarchyOtkSeeder::normalizeName($name);
        $accepted = [$normTarget];
        foreach (HierarchyOtkSeeder::ACCOUNT_NAME_ALIASES as $canonical => $aliases) {
            $nc = HierarchyOtkSeeder::normalizeName($canonical);
            $na = array_map([HierarchyOtkSeeder::class, 'normalizeName'], $aliases);
            if ($normTarget === $nc || in_array($normTarget, $na, true)) {
                $accepted = array_merge([$nc], $na);
                break;
            }
        }

        $byName = $available->first(fn (User $u) => in_array(HierarchyOtkSeeder::normalizeName($u->name), $accepted, true));
        if ($byName) {
            return $byName;
        }

        // 2. Fallback: cocokkan NUP (tanpa spasi)
        $cleanNidn = preg_replace('/\s+/', '', $nidn);
        if ($cleanNidn !== '' && strlen($cleanNidn) >= 6) {
            $byNidn = $available->first(function (User $u) use ($cleanNidn) {
                $uNidn = preg_replace('/\s+/', '', (string) $u->nidn);
                return $uNidn !== '' && $uNidn === $cleanNidn;
            });
            if ($byNidn) {
                return $byNidn;
            }
        }

        return null;
    }

    private function inferRole(string $jabatan): string
    {
        $j = strtoupper($jabatan);
        if (str_contains($j, 'REKTOR')) {
            return 'pimpinan rektorat';
        }
        if (
            str_contains($j, 'DEKAN') ||
            str_contains($j, 'KA. BAAK') ||
            str_contains($j, 'KA. BAUK') ||
            str_contains($j, 'KA. BKAK') ||
            str_contains($j, 'KA. LPPM') ||
            str_contains($j, 'KA. LPMI') ||
            str_contains($j, 'KA. LEMBAGA') ||
            str_contains($j, 'KEPALA PERPUSTAKAAN') ||
            str_contains($j, 'KA. SENAT') ||
            str_contains($j, 'KETUA SENAT')
        ) {
            return 'pimpinan unit';
        }
        if (
            str_contains($j, 'KABID') ||
            str_contains($j, 'KA. PRODI') ||
            str_contains($j, 'SEKRETARIS PRODI') ||
            str_contains($j, 'KA. UPMI') ||
            str_contains($j, 'KA. UPPM') ||
            str_contains($j, 'KA. LAB') ||
            str_contains($j, 'KEPALA LAB') ||
            str_contains($j, 'KEPALA TATA USAHA')
        ) {
            return 'pimpinan sub unit';
        }
        return 'staff';
    }

    private function mergeRoles(?string $existingRoles, string $newStructuralRole): string
    {
        $structuralRoles = ['pimpinan rektorat', 'pimpinan unit', 'pimpinan sub unit', 'staff', 'standar'];
        $parts = array_filter(array_map('trim', explode(',', (string) $existingRoles)));

        $kept = [];
        foreach ($parts as $p) {
            if (!in_array(strtolower($p), $structuralRoles, true)) {
                $kept[] = $p;
            }
        }

        array_unshift($kept, $newStructuralRole);
        return implode(', ', array_values(array_unique($kept)));
    }

    private function generateUniqueEmail(string $username): string
    {
        $base = $username . '@uis.ac.id';
        if (!User::whereRaw('LOWER(email) = ?', [strtolower($base)])->exists()) {
            return $base;
        }
        $i = 2;
        while (User::whereRaw('LOWER(email) = ?', [strtolower($username . $i . '@uis.ac.id')])->exists()) {
            $i++;
        }
        return $username . $i . '@uis.ac.id';
    }

    /**
     * Daftar lengkap 117 Pegawai OTK UIS 2024-2029 (Update).xlsx
     */
    public static function getMasterOtkRows(): array
    {
        return [
            // REKTORAT & SENAT & BIRO / LEMBAGA
            ['name' => 'Assoc. Prof. Dr. Ir. Larisang, MT., IPU', 'jabatan' => 'Rektor', 'nidn' => '777 0809 507', 'unit' => 'REKTORAT'],
            ['name' => 'Fitri Sari Dewi, SKM., M.KKK', 'jabatan' => 'Wakil Rektor I', 'nidn' => '777 0608 455', 'unit' => 'REKTORAT'],
            ['name' => 'Dr. Andi Auliya Ramadhany, SE., M.Ak', 'jabatan' => 'Wakil Rektor II', 'nidn' => '777 0913 593', 'unit' => 'REKTORAT'],
            ['name' => 'Assoc. Prof. Dr. Sumardin, SE., M.Si', 'jabatan' => 'Wakil Rektor III', 'nidn' => '777 0816 626', 'unit' => 'REKTORAT'],
            ['name' => 'Dr. Sudianto, SE., M.Si', 'jabatan' => 'Ka. Senat Universitas Ibnu Sina', 'nidn' => '777 0812 538', 'unit' => 'SENAT UIS'],
            ['name' => 'Ir. Hanafi, S.Kom., M.Kom', 'jabatan' => 'Sekretaris Senat UIS', 'nidn' => '777 1107 447', 'unit' => 'SENAT UIS'],
            ['name' => 'Leni Utami, S.Si., M.KM', 'jabatan' => 'Ka. BAAK', 'nidn' => '777 0708 444', 'unit' => 'BAAK'],
            ['name' => 'Andi Hidayatul Fadlilah, SE., M.Si., AK', 'jabatan' => 'Ka. BAUK', 'nidn' => '777 1111 520', 'unit' => 'BAUK'],
            ['name' => 'dr. Hj. Elsusi Martha, MKM', 'jabatan' => 'Ka. BKAK', 'nidn' => '777 0108 427', 'unit' => 'BKAK'],
            ['name' => 'Muhammad Fadli Luran, SE., MM', 'jabatan' => 'Kabid Akademik', 'nidn' => '777 0808 437', 'unit' => 'BAAK'],
            ['name' => 'Muhamad Albar, S.Kom', 'jabatan' => 'Staf Akademik', 'nidn' => '777 1019 697', 'unit' => 'BAAK'],
            ['name' => 'Habibi, S.Kom', 'jabatan' => 'Staff Akademik', 'nidn' => '777 0724 859', 'unit' => 'BAAK'],
            ['name' => 'Meta Nila Sari', 'jabatan' => 'Staf Akademik', 'nidn' => '777 0124 832', 'unit' => 'BAAK'],
            ['name' => 'Adnan, SE., MM', 'jabatan' => 'Kabid Adm dan Layanan Kemahasiswaan', 'nidn' => '777 0816 625', 'unit' => 'BAAK'],
            ['name' => 'Andi Ricky Hamur, SE', 'jabatan' => 'Staf-Support Layanan Ijazah', 'nidn' => '777 0915 621', 'unit' => 'BAAK'],
            ['name' => 'Andi Amin Suryawan, SE', 'jabatan' => 'Staf-Support Layanan Nilai dan Perkuliahan', 'nidn' => '777 0816 633', 'unit' => 'BAAK'],
            ['name' => 'Hasan Husen, S.IP', 'jabatan' => 'Kepala Perpustakaan', 'nidn' => '777 1116 632', 'unit' => 'PERPUSTAKAAN'],
            ['name' => 'Nishfu Nurbayanti', 'jabatan' => 'Pustakawan', 'nidn' => '777 0816 687', 'unit' => 'PERPUSTAKAAN'],
            ['name' => 'Yusro Zamilatussyifa Siregar, S.E', 'jabatan' => 'Pustakawan', 'nidn' => '', 'unit' => 'PERPUSTAKAAN'],
            ['name' => 'Maisyita Risma Suryani, SKL', 'jabatan' => 'Kabid Keuangan', 'nidn' => '777 0817 658', 'unit' => 'BAUK'],
            ['name' => 'Andi Saidah, SE., MM', 'jabatan' => 'Kasir Rektorat', 'nidn' => '777 0593 174', 'unit' => 'BAUK'],
            ['name' => 'Shinta Wahyuni, SE., MM', 'jabatan' => 'Staf Keuangan - FEB', 'nidn' => '777 0313 559', 'unit' => 'BAUK'],
            ['name' => 'Zhalfa Putri Elisa, SE., MM', 'jabatan' => 'Staf Keuangan - FEB', 'nidn' => '777 1019 679', 'unit' => 'BAUK'],
            ['name' => 'Andi Humaimah, S.Kes', 'jabatan' => 'Staf Keuangan - FST', 'nidn' => '777 1111 546', 'unit' => 'BAUK'],
            ['name' => 'Maisarah Pertiwi, S.M', 'jabatan' => 'Staf Keuangan - FST', 'nidn' => '777 0221 717', 'unit' => 'BAUK'],
            ['name' => 'Andi Aulia Vitrizky, Amd., Ak', 'jabatan' => 'Staf Keuangan - FIKes', 'nidn' => '777 0120 712', 'unit' => 'BAUK'],
            ['name' => 'Salsabila Rivania, S.Ak', 'jabatan' => 'Staf Keuangan - FIKes', 'nidn' => '777 0523 813', 'unit' => 'BAUK'],
            ['name' => 'Nurmayunita, SE., MM', 'jabatan' => 'Kabid Kepegawaian', 'nidn' => '777 0307 398', 'unit' => 'BAUK'],
            ['name' => 'Ishak, SE., MM', 'jabatan' => 'Staf Kepegawaian Pengurusan Tenaga Pendidik', 'nidn' => '777 0221 720', 'unit' => 'BAUK'],
            ['name' => 'Rosalina, SE', 'jabatan' => 'Staf Kepegawaian Pengurusan Tenaga Kependidikan', 'nidn' => '777 0221 718', 'unit' => 'BAUK'],
            ['name' => 'dr. Andi Khairunnisa', 'jabatan' => 'Kabid Sarana Prasarana', 'nidn' => '777 0313 556', 'unit' => 'BAUK'],
            ['name' => 'Choirul Anam, S.Kom', 'jabatan' => 'Admin Umum Sarana Prasarana', 'nidn' => '777 0317 743', 'unit' => 'BAUK'],
            ['name' => 'Andi Taher, SE., MM', 'jabatan' => 'Staf Sarana Prasarana', 'nidn' => '777 0517 648', 'unit' => 'BAUK'],
            ['name' => 'Apriyadi', 'jabatan' => 'Staf Sarana Prasarana', 'nidn' => '777 0322 768', 'unit' => 'BAUK'],
            ['name' => 'Andi Awaluddin, S.Kom', 'jabatan' => 'Kepala Tata Usaha Rektorat', 'nidn' => '777 0312 564', 'unit' => 'BAUK'],
            ['name' => 'Dr. Muhammad Ropianto, S.Kom., M.Kom', 'jabatan' => 'Ka. Lembaga Pengembangan Teknologi Informasi', 'nidn' => '777 1106 639', 'unit' => 'LPTI'],
            ['name' => 'Andi Muamar, S.Kom', 'jabatan' => 'Staf Pengembangan Sistem Informasi dan Aplikasi', 'nidn' => '777 0517 650', 'unit' => 'LPTI'],
            ['name' => 'Dicky Ashrul Ibrahim, S.Kom', 'jabatan' => 'Staf LPTI - Infrastruktur, Jaringan, dan Layanan Troubleshooting', 'nidn' => '777 1019 698', 'unit' => 'LPTI'],
            ['name' => 'Rusdiyanto, S.Kom', 'jabatan' => 'Staff Help and Support LPTI', 'nidn' => '', 'unit' => 'LPTI'],
            ['name' => 'Dimas Pradipto, S.Kom., M.Kom', 'jabatan' => 'Programmer', 'nidn' => '3332409085', 'unit' => 'LPTI'],
            ['name' => 'Andi Akbar, SE., MM', 'jabatan' => 'Kabid Humas dan Publikasi', 'nidn' => '777 0707 688', 'unit' => 'BKAK'],
            ['name' => 'Nopan Aswandi, S.Kom', 'jabatan' => 'Staf Desain dan Photography', 'nidn' => '777 1019 680', 'unit' => 'BKAK'],
            ['name' => 'Raga Prasandi, SE', 'jabatan' => 'Staf Humas UIS', 'nidn' => '777 0823 817', 'unit' => 'BKAK'],
            ['name' => 'Taslimahudin, S.Sos., M.C.S', 'jabatan' => 'Staf Website UIS', 'nidn' => '777 0809 508', 'unit' => 'BKAK'],
            ['name' => 'Habib Armanda, S.Kom', 'jabatan' => 'Staf Desain dan Photography', 'nidn' => '', 'unit' => 'BKAK'],
            ['name' => 'Agus Sutiandi, S.Ak', 'jabatan' => 'Kabid Urusan Internasional', 'nidn' => '777 0322 770', 'unit' => 'BKAK'],
            ['name' => 'Intan Zatura', 'jabatan' => 'Staff Urusan Internasional', 'nidn' => '777 0626 891', 'unit' => 'BKAK'],
            ['name' => 'Amirullah, S.Kom., MM', 'jabatan' => 'Kabid Kerjasama UIS', 'nidn' => '777 0708 497', 'unit' => 'BKAK'],
            ['name' => 'Marda Lisa, S.Ak', 'jabatan' => 'Staf Kerjasama - Nasional', 'nidn' => '', 'unit' => 'BKAK'],
            ['name' => 'Andi Ruslan, SE., MM', 'jabatan' => 'Staf Kerjasama - Nasional', 'nidn' => '777 0468 689', 'unit' => 'BKAK'],
            ['name' => 'Dr. Ir. Abdul Rohmad Basar, S.Kom., M.Kom', 'jabatan' => 'Kabid Kemahasiswaan', 'nidn' => '777 1106 375', 'unit' => 'BKAK'],
            ['name' => 'Rasmin Nur Jading, S.KM., M.Kes', 'jabatan' => 'Staf Kemahasiswaan - Ormawa dan Pengelola Beasiswa Mahasiswa', 'nidn' => '777 0823 815', 'unit' => 'BKAK'],
            ['name' => 'Andi Mahdi Syahraini, SM', 'jabatan' => 'Staf Kemahasiswaan - Prestasi Olahraga', 'nidn' => '777 0323 800', 'unit' => 'BKAK'],
            ['name' => 'Azmil Fauzi Fariska, SH., MH', 'jabatan' => 'Staf Kemahasiswaan - Prestasi Seni', 'nidn' => '777 0221 721', 'unit' => 'BKAK'],
            ['name' => 'Ahmadi, M.Kes', 'jabatan' => 'Kabid Pusat Karir, Alumni dan Kewirausahaan', 'nidn' => '777 1215 617', 'unit' => 'BKAK'],
            ['name' => 'Lailatul Qadry, S.Kom', 'jabatan' => 'Staf Pusat Karir, Alumni dan Kewirausahaan', 'nidn' => '777 0122 754', 'unit' => 'BKAK'],
            ['name' => 'Agus Suryadi, M.Kom', 'jabatan' => 'Kabid Perencanaan dan Pengembangan', 'nidn' => '777 1120 711', 'unit' => 'BKAK'],
            ['name' => 'Dr. Ice Irawati, SKM., M.Kes', 'jabatan' => 'Ka. LPPM', 'nidn' => '777 0213 553', 'unit' => 'LPPM'],
            ['name' => 'Yandra Rivaldo, SE., MM', 'jabatan' => 'Kabid Penelitian', 'nidn' => '', 'unit' => 'LPPM'],
            ['name' => 'Khoerun Nisa Safitri, ST., MT', 'jabatan' => 'Kabid Pengabdian Kepada Masyarakat', 'nidn' => '777 0722 778', 'unit' => 'LPPM'],
            ['name' => 'Marlina Umar, S.Kom', 'jabatan' => 'Staf Adm Penelitian dan Pengabdian Kepada Masyarakat', 'nidn' => '777 0904 309', 'unit' => 'LPPM'],
            ['name' => 'Nanda Jarti, M.Kom', 'jabatan' => 'Kabid Haki dan Publikasi', 'nidn' => '777 0124 830', 'unit' => 'LPPM'],
            ['name' => 'Roni Saputra, S.Si., M.Si', 'jabatan' => 'Ka. LPMI', 'nidn' => '777 0116 613', 'unit' => 'LPMI'],
            ['name' => 'Dr. Novi Hendri Adi, S.Pd., M.Pd.T', 'jabatan' => 'Kabid Pengembangan SPMI dan Pegawai SPMI', 'nidn' => '777 1019 684', 'unit' => 'LPMI'],
            ['name' => 'Ir. Indah Kusuma Dewi, S.Kom., M.Kom', 'jabatan' => 'Kabid Dokumentasi Mutu dan Akreditasi', 'nidn' => '777 1019 693', 'unit' => 'LPMI'],
            ['name' => 'Chinta Yolanda Sari, SKM., M.KM', 'jabatan' => 'Kabid Monitoring dan Evaluasi', 'nidn' => '777 0722 777', 'unit' => 'LPMI'],
            ['name' => 'Wan Intan Parisma, S.ST., M.KM', 'jabatan' => 'Kabid Audit Mutu Internal', 'nidn' => '777 0322 769', 'unit' => 'LPMI'],

            // FAKULTAS EKONOMI DAN BISNIS (FEB)
            ['name' => 'M. Aras, SE., MM', 'jabatan' => 'Ketua Senat Fakultas Ekonomi dan Bisnis', 'nidn' => '', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Samad, SS., M.Pd', 'jabatan' => 'Sekretaris Senat Fakultas Ekonomi dan Bisnis', 'nidn' => '', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Dr. Sabri, SE., MM', 'jabatan' => 'Dekan Fakultas Ekonomi dan Bisnis', 'nidn' => '777 1107 446', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Dr. Mulyadi, SE., MM', 'jabatan' => 'Wakil Dekan I FEB', 'nidn' => '777 0816 660', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Dr. Ita Mustika, SE., M.Ak', 'jabatan' => 'Wakil Dekan II FEB', 'nidn' => '777 1019 686', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Dr. Septa Diana Nabella, SE., MM', 'jabatan' => 'Ka. Prodi S1 Manajemen', 'nidn' => '777 0418 690', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Ina Kurniati, SE., MM', 'jabatan' => 'Sekretaris Prodi S1 Manajemen', 'nidn' => '777 0703 281', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Maya Richmayati, SE., M.Ak', 'jabatan' => 'Ka. Prodi S1 Akuntansi', 'nidn' => '777 1019 687', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Khadijah, SE., M.Ak', 'jabatan' => 'Sekretaris Prodi S1 Akuntansi', 'nidn' => '777 0123 794', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Dr. Hendri Herman, SE., M.Si', 'jabatan' => 'Ka. Prodi Pascasarjana Magister Of Management', 'nidn' => '777 0321 726', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Dr. Dewi Permata Sari, SE., MM', 'jabatan' => 'Ka. UPMI FEB', 'nidn' => '', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Dr. Andika Prasetya Nugraha, SE., MM', 'jabatan' => 'Ka. UPPM FEB', 'nidn' => '777 0822 779', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Mohammad Firnanda, ST', 'jabatan' => 'Humas dan Publikasi Web FEB', 'nidn' => '777 1019 681', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'M. Tarmizi, S.E., M.M', 'jabatan' => 'Tata Usaha Pascasarjana', 'nidn' => '', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],
            ['name' => 'Rahman Syahputra, S.Sos., M.Si', 'jabatan' => 'Tata Usaha Sarjana', 'nidn' => '777 1019 688', 'unit' => 'FAKULTAS EKONOMI DAN BISNIS'],

            // FAKULTAS SAINS DAN TEKNOLOGI (FST)
            ['name' => 'Sabtu, S.Kom., M.Pd.T', 'jabatan' => 'Ketua Senat Fakultas Sains dan Teknologi', 'nidn' => '', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Ir. Sanusi, ST., M.Eng., Ph.D., IPM', 'jabatan' => 'Dekan Fakultas Sains dan Teknologi', 'nidn' => '777 0517 640', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Okta Vesa, S.Kom., M.Kom', 'jabatan' => 'Wakil Dekan I Sains dan Teknologi', 'nidn' => '777 0517 642', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Andi Hepy Susanti, SE., MM', 'jabatan' => 'Wakil Dekan II Sains dan Teknologi', 'nidn' => '777 0402 271', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Ir. Herman, ST., MT', 'jabatan' => 'Ka. Prodi Teknik Industri', 'nidn' => '777 0517 645', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Rizki Prakasa Hasibuan, ST., MT', 'jabatan' => 'Sekretaris Prodi Teknik Industri', 'nidn' => '', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Dr. Army Trilidia Devega, S.Kom., M.Pd', 'jabatan' => 'Ka. Prodi T Informatika dan Prodi Sistem Informasi', 'nidn' => '777 1019 694', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Atman Lucky F, S.Kom., M.Kom', 'jabatan' => 'Sekretaris Prodi T Informatika dan Prodi Sistem Informasi', 'nidn' => '777 1019 691', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Dr. Albertus Laurensius Setyabudhi, ST., M.MT., IPM', 'jabatan' => 'Ka. Prodi Teknik Logistik dan Perkapalan', 'nidn' => '777 0517 644', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Amelia Racman Nasution', 'jabatan' => 'Sekretaris Prodi Teknik Logistik dan Perkapalan', 'nidn' => '', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Afrina, S.Kom., M.Si', 'jabatan' => 'Ka. UPMI FST', 'nidn' => '777 1019 699', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Ir. Ery Sugito, ST., MT', 'jabatan' => 'Ka. UPPM FST', 'nidn' => '', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Nofri Yudi, S.Kom., M.Kom', 'jabatan' => 'Staf UPPM FST', 'nidn' => '777 0522 772', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Lutfia, ST', 'jabatan' => 'Ka. Laboratorium FST', 'nidn' => '777 0522 771', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Mardinur, S.Kom', 'jabatan' => 'Staf Lab Teknik Informatika', 'nidn' => '777 0315 739', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'M. Isra Nur Abdullah Yuzul, ST', 'jabatan' => 'Staf Lab Teknik Proses Produksi', 'nidn' => '777 1019 695', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Mutiara Ayu Mawaddah, S.Kom', 'jabatan' => 'Humas dan Publikasi FST', 'nidn' => '777 0522 773', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Andi Amin Amirul Mukminin, S.Kom', 'jabatan' => 'Humas dan Publikasi FST', 'nidn' => '777 1019 701', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],
            ['name' => 'Muhammad Ansar, SE., MM', 'jabatan' => 'TU FST', 'nidn' => '', 'unit' => 'FAKULTAS SAINS DAN TEKNOLOGI'],

            // FAKULTAS ILMU KESEHATAN (FIKes)
            ['name' => 'drg. Candra Rizal, M.Si', 'jabatan' => 'Ketua Senat FIKes', 'nidn' => '777 1021 749', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Dr. Hengky Oktarizal, SKM., MKM', 'jabatan' => 'Dekan FIKes', 'nidn' => '777 0213 552', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Dr. Herdianti, S.KM., M.Kes', 'jabatan' => 'Wakil Dekan I FIKes', 'nidn' => '777 0923 818', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Rizqi Ulla Amaliah, SKM., MKKK', 'jabatan' => 'Wakil Dekan II FIKes', 'nidn' => '777 0913 567', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Trisna Dewita, SKM., M.Kes', 'jabatan' => 'Ka. Prodi K3', 'nidn' => '777 1213 592', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Trisna Jayati, M.KM', 'jabatan' => 'Sekretaris Prodi K3', 'nidn' => '', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'M. Kafit, SKM., M.Kes', 'jabatan' => 'Ka. Prodi KESLING', 'nidn' => '777 1014 594', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Al Hafez Husein, SKM., M.KL', 'jabatan' => 'Sekretaris Prodi KESLING', 'nidn' => '777 1215 618', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Dr. Ardhi Arsala Rahmani, M.Si., M.Pp', 'jabatan' => 'Ka. Prodi KESMAS', 'nidn' => '', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Juhanda Kartika Wijaya, S.KL., M.KM', 'jabatan' => 'Sekretaris Prodi S2 KESMAS', 'nidn' => '777 0218 699', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Novela Sari, SKM., M.Kes', 'jabatan' => 'Ka. UPMI FIKes', 'nidn' => '777 0816 622', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Fajar, SKM., M.Kes', 'jabatan' => 'GKM FIKes', 'nidn' => '777 0708 442', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Anita Pramawati, SKM., M.Si', 'jabatan' => 'Ka. UPPM FIKes', 'nidn' => '777 1014 619', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Jamal, S.KL., M.KM', 'jabatan' => 'Kepala Laboratorium FIKes', 'nidn' => '777 0720 722', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Ujang Amir Hamzah, S.Tr.Kom', 'jabatan' => 'Humas dan Publikasi Web FIKes', 'nidn' => '777 0622 774', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
            ['name' => 'Perawaty Selfia Nasution, S.KL', 'jabatan' => 'Tata Usaha FIKes', 'nidn' => '777 0817 659', 'unit' => 'FAKULTAS ILMU KESEHATAN'],
        ];
    }
}
