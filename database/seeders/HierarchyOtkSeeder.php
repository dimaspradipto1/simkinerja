<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HierarchyOtkSeeder extends Seeder
{
    public const ACCOUNT_NAME_ALIASES = [
        'ANDI AULIYA RAMADHANY' => ['ANDI AULYA RAMADHANY'],
        'META NILA SARI' => ['MEITA NILA SARI'],
        'NISHFU NURBAYANTI' => ['NISRUL NURBAYANTI', 'NISRUL NURHAYANTI'],
        'MUHAMAD ALBAR' => ['MUHAMMAD ALBAR'],
        'ANDI HIDAYATUL FADLILAH' => ['ANDI HIDAYATUL FADILAH', 'ANDI HIDAYATULLAH AZIZAH'],
        'NURMAYUNITA' => ['NURMAIYUNITA'],
        'RAGA PRASANDI' => ['BAGA PRASANDI'],
        'MARDA LISA' => ['MARDA USA'],
        'YANDRA RIVALDO' => ['YANDRA IRVIALDO'],
        'DEWI PERMATA SARI' => ['DEWI PERMASARI'],
        'OKTA VESA' => ['OKTA VEZA', 'OKTAVESA'],
        'RIZKI PRAKASA HASIBUAN' => ['RIZKY PRAKASA HASIBUAN'],
        'LUTFIA' => ['LUTHFI A', 'LUTHFIA'],
        'M ISRA NUR ABDULLAH YUZUL' => ['M. ISRA NUR ABDULLAH YUZUK', 'M ISRA NUR ABDULLAH YUZUK'],
        'ANDI AMIN AMIRUL MUKMININ' => ['ANDI AMIN AMRUL MUKMININ'],
        'ELSUSI MARTHA' => ['ELUSI MARTHA'],
        'TRISNA DEWITA' => ['IRISNA DEWITA'],
        'TRISNA JAYATI' => ['IRISNA JAYATI'],
        'ANITA PRAMAWATI' => ['ANITA PRAMAWARI'],
        'PERAWATY SELFIA NASUTION' => ['PURWANTY SELVIA NASUTION'],
        'UJANG AMIR HAMZAH' => ['UDANG AMIR HAMZAH'],
        'AL HAFEZ HUSEIN' => ['ALFIAN TRILESIN'],
        'MOHAMMAD FIRNANDA' => ['MUHAMMAD FIRNANDA'],
        'MUHAMMAD ANSAR' => ['ANSAR'],
    ];

    /**
     * Run the database seeds according to OTK UIS 2024-2029 (Update).
     */
    public function run(): void
    {
        $tree = self::getOtkTree();
        $users = User::query()->get(['id', 'name']);
        $assignments = [];
        $otkUserIds = [];
        $missingUsers = [];

        foreach ($tree as $group => $data) {
            $leader = self::findUniqueUser($data['leader'], $users, "{$group} (atasan)");
            if (!$leader) {
                $missingUsers[] = "{$group}: {$data['leader']}";
                continue;
            }
            $otkUserIds[$leader->id] = true;

            foreach ($data['subordinates'] as $subTerm) {
                $subordinate = self::findUniqueUser($subTerm, $users, "{$group} (bawahan)");
                if (!$subordinate) {
                    $missingUsers[] = "{$group}: {$subTerm}";
                    continue;
                }

                $otkUserIds[$subordinate->id] = true;
                if ($subordinate->is($leader)) {
                    throw new RuntimeException("Pemetaan OTK tidak valid: {$subTerm} menjadi atasan bagi dirinya sendiri.");
                }

                if (isset($assignments[$subordinate->id]) && $assignments[$subordinate->id] !== $leader->id) {
                    throw new RuntimeException("Pemetaan OTK ambigu: {$subTerm} tercantum di lebih dari satu atasan.");
                }

                $assignments[$subordinate->id] = $leader->id;
            }
        }

        if ($missingUsers !== []) {
            throw new RuntimeException('Sinkronisasi OTK dibatalkan karena nama akun tidak ditemukan atau tidak unik: ' . implode('; ', $missingUsers));
        }

        DB::transaction(function () use ($assignments, $otkUserIds): void {
            User::whereIn('id', array_keys($otkUserIds))->update(['supervisor_id' => null]);

            foreach ($assignments as $userId => $supervisorId) {
                User::whereKey($userId)->update(['supervisor_id' => $supervisorId]);
            }
        });
    }

    private static function findUniqueUser(string $term, EloquentCollection $users, string $context): ?User
    {
        try {
            return self::resolveUserByOtkName($term, $users);
        } catch (RuntimeException $exception) {
            throw new RuntimeException("Nama \"{$term}\" pada {$context} cocok dengan lebih dari satu akun. Pemetaan dihentikan agar tidak salah orang.", previous: $exception);
        }
    }

    public static function resolveUserByOtkName(string $name, EloquentCollection $users): ?User
    {
        $normalizedName = self::normalizeName($name);
        $acceptedNames = [$normalizedName];

        foreach (self::ACCOUNT_NAME_ALIASES as $canonicalName => $aliases) {
            $normalizedCanonical = self::normalizeName($canonicalName);
            $normalizedAliases = array_map(self::normalizeName(...), $aliases);
            if ($normalizedName === $normalizedCanonical || in_array($normalizedName, $normalizedAliases, true)) {
                $acceptedNames = array_merge([$normalizedCanonical], $normalizedAliases);
                break;
            }
        }

        $matches = $users->filter(fn (User $user): bool => in_array(
            self::normalizeName($user->name),
            $acceptedNames,
            true
        ));

        if ($matches->count() > 1) {
            throw new RuntimeException("Nama \"{$name}\" cocok dengan lebih dari satu akun.");
        }

        return $matches->first();
    }

    public static function normalizeName(string $name): string
    {
        $name = preg_split('/,/', $name, 2)[0] ?? $name;
        $name = mb_strtoupper(trim($name));
        // Hilangkan gelar belakang yang tidak memakai koma (misal: "Habibi S.Kom", "Rusdiyanto S.kom", "M.Tarmizi S.E.")
        $name = preg_replace('/\b(?:S\.?\s*KOM|S\.?\s*E|S\.?\s*T|S\.?\s*PD|S\.?\s*SI|S\.?\s*H|S\.?\s*KM|S\.?\s*KL|S\.?\s*M|S\.?\s*AK|S\.?\s*IP|S\.?\s*SOS|S\.?\s*TR\.?\s*KOM|M\.?\s*KOM|M\.?\s*M|M\.?\s*T|M\.?\s*SI|M\.?\s*PD|M\.?\s*AK|M\.?\s*KES|M\.?\s*KM|M\.?\s*KKK|M\.?\s*PP|M\.?\s*KL|M\.?\s*H|M\.?\s*ENG|PH\.?\s*D|IPU|IPM|AMD\.?\s*AK)\b\.?/u', '', $name) ?? $name;
        $name = preg_replace('/^(?:(?:ASSOC(?:IATE)?|PROF(?:ESSOR)?|DR|DRG|IR|HJ|H)\.?\s+)+/u', '', $name) ?? $name;

        return trim(preg_replace('/[^A-Z0-9]+/u', ' ', $name) ?? $name);
    }

    /**
     * Structure of OTK UIS 2024 - 2029 (Update).
     */
    public static function getOtkTree(): array
    {
        return [
            // === REKTORAT: REKTOR ===
            'REKTOR' => [
                'leader' => 'LARISANG',
                'subordinates' => [
                    'FITRI SARI DEWI',        // Wakil Rektor I
                    'ANDI AULIYA RAMADHANY',  // Wakil Rektor II
                    'SUMARDIN',               // Wakil Rektor III
                    'SUDIANTO',               // Ka. Senat Universitas Ibnu Sina
                ],
            ],
            'SENAT_UIS' => [
                'leader' => 'SUDIANTO',
                'subordinates' => [
                    'HANAFI',                 // Sekretaris Senat UIS
                ],
            ],

            // === WAKIL REKTOR I (FITRI SARI DEWI) ===
            'WR_I' => [
                'leader' => 'FITRI SARI DEWI',
                'subordinates' => [
                    'LENI UTAMI',             // Ka. BAAK
                    'HASAN HUSEN',            // Kepala Perpustakaan
                    'SABRI',                  // Dekan FEB
                    'SANUSI',                 // Dekan FST
                    'HENGKY OKTARIZAL',       // Dekan FIKes
                ],
            ],
            'BAAK' => [
                'leader' => 'LENI UTAMI',
                'subordinates' => [
                    'MUHAMMAD FADLI LURAN',   // Kabid Akademik
                    'ADNAN',                  // Kabid Adm dan Layanan Kemahasiswaan
                ],
            ],
            'KABID_AKADEMIK' => [
                'leader' => 'MUHAMMAD FADLI LURAN',
                'subordinates' => [
                    'MUHAMAD ALBAR',          // Staf Akademik
                    'HABIBI',                 // Staff Akademik
                    'META NILA SARI',         // Staf Akademik
                ],
            ],
            'KABID_LAYANAN_MHS' => [
                'leader' => 'ADNAN',
                'subordinates' => [
                    'ANDI RICKY HAMUR',       // Staf-Support Layanan Ijazah
                    'ANDI AMIN SURYAWAN',     // Staf-Support Layanan Nilai dan Perkuliahan
                ],
            ],
            'PERPUSTAKAAN' => [
                'leader' => 'HASAN HUSEN',
                'subordinates' => [
                    'NISHFU NURBAYANTI',           // Pustakawan
                    'YUSRO ZAMILATUSSYIFA SIREGAR',// Pustakawan
                ],
            ],

            // === WAKIL REKTOR II (ANDI AULIYA RAMADHANY) ===
            'WR_II' => [
                'leader' => 'ANDI AULIYA RAMADHANY',
                'subordinates' => [
                    'ANDI HIDAYATUL FADLILAH',// Ka. BAUK
                    'MUHAMMAD ROPIANTO',      // Ka. LPTI
                ],
            ],
            'BAUK' => [
                'leader' => 'ANDI HIDAYATUL FADLILAH',
                'subordinates' => [
                    'MAISYITA RISMA SURYANI', // Kabid Keuangan
                    'NURMAYUNITA',            // Kabid Kepegawaian
                    'ANDI KHAIRUNNISA',       // Kabid Sarana Prasarana
                    'ANDI AWALUDDIN',         // Kepala Tata Usaha Rektorat
                ],
            ],
            'KEUANGAN' => [
                'leader' => 'MAISYITA RISMA SURYANI',
                'subordinates' => [
                    'ANDI SAIDAH',            // Kasir Rektorat
                    'SHINTA WAHYUNI',         // Staf Keuangan- FEB
                    'ZHALFA PUTRI ELISA',     // Staf Keuangan- FEB
                    'ANDI HUMAIMAH',          // Staf Keuangan- FT
                    'MAISARAH PERTIWI',       // Staf Keuangan- FT
                    'ANDI AULIA VITRIZKY',    // Staf Keuangan- FIKes
                    'SALSABILA RIVANIA',      // Staf Keuangan- FIKes
                ],
            ],
            'KEPEGAWAIAN' => [
                'leader' => 'NURMAYUNITA',
                'subordinates' => [
                    'ISHAK',                  // Staf Kepegawaian Pengurusan Tenaga Pendidik
                    'ROSALINA',               // Staf Kepegawaian Pengurusan Tenaga Kependidikan
                ],
            ],
            'SARPRAS' => [
                'leader' => 'ANDI KHAIRUNNISA',
                'subordinates' => [
                    'CHOIRUL ANAM',           // Admin Umum Sarana Prasarana
                    'ANDI TAHER',             // Staf Sarana Prasarana
                    'APRIYADI',               // Staf Sarana Prasarana
                ],
            ],
            'LPTI' => [
                'leader' => 'MUHAMMAD ROPIANTO',
                'subordinates' => [
                    'ANDI MUAMAR',            // Staf Pengembangan Sistem Informasi dan Aplikasi
                    'DICKY ASHRUL IBRAHIM',   // Staf LPTI-Infrastruktur, Jaringan, dan Layanan Troubleshooting
                    'RUSDIYANTO',             // Staff Help and Support LPTI
                    'DIMAS PRADIPTO',         // Programmer
                ],
            ],

            // === WAKIL REKTOR III (SUMARDIN) ===
            'WR_III' => [
                'leader' => 'SUMARDIN',
                'subordinates' => [
                    'ELSUSI MARTHA',          // Ka. BKAK
                    'ICE IRAWATI',            // Ka. LPPM
                    'RONI SAPUTRA',           // Ka. LPMI
                ],
            ],
            'BKAK' => [
                'leader' => 'ELSUSI MARTHA',
                'subordinates' => [
                    'ANDI AKBAR',             // Kabid Humas dan Publikasi
                    'AGUS SUTIANDI',          // Kabid Urusan Internasional
                    'AMIRULLAH',              // Kabid Kerjasama UIS
                    'ABDUL ROHMAD BASAR',     // Kabid Kemahasiswaan
                    'AHMADI',                 // Kabid Pusat Karir, Alumni dan Kewirausahaan
                    'AGUS SURYADI',           // Kabid Perencanaan dan Pengembangan
                ],
            ],
            'HUMAS' => [
                'leader' => 'ANDI AKBAR',
                'subordinates' => [
                    'NOPAN ASWANDI',          // Staf Desain dan Photography
                    'RAGA PRASANDI',          // Staf Humas UIS
                    'TASLIMAHUDIN',           // Staf Website UIS
                    'HABIB ARMANDA',          // Staf Desain dan Photography
                ],
            ],
            'URUSAN_INTERNASIONAL' => [
                'leader' => 'AGUS SUTIANDI',
                'subordinates' => [
                    'INTAN ZATURA',           // Staff Urusan Internasional
                ],
            ],
            'KERJASAMA' => [
                'leader' => 'AMIRULLAH',
                'subordinates' => [
                    'MARDA LISA',             // Staf Kerjasama-Nasional
                    'ANDI RUSLAN',            // Staf Kerjasama-Nasional
                ],
            ],
            'KEMAHASISWAAN' => [
                'leader' => 'ABDUL ROHMAD BASAR',
                'subordinates' => [
                    'RASMIN NUR JADING',      // Staf Kemahasiswaan-Ormawa dan Pengelola Beasiswa Mahasiswa
                    'ANDI MAHDI SYAHRAINI',   // Staf Kemahasiswaan-Prestasi Olahraga
                    'AZMIL FAUZI FARISKA',    // Staf Kemahasiswaan-Prestasi Seni
                ],
            ],
            'PUSAT_KARIR' => [
                'leader' => 'AHMADI',
                'subordinates' => [
                    'LAILATUL QADRY',         // Staf Pusat Karir, Alumni dan Kewirausahaan
                ],
            ],

            // === LPPM (ICE IRAWATI) ===
            'LPPM' => [
                'leader' => 'ICE IRAWATI',
                'subordinates' => [
                    'YANDRA RIVALDO',         // Kabid Penelitian
                    'KHOERUN NISA SAFITRI',   // Kabid Pengabdian Kepada Masyarakat
                    'MARLINA UMAR',           // Staf Adm Penelitian dan Pengabdian Kepada Masyarakat
                    'NANDA JARTI',            // Kabid Haki dan Publikasi
                ],
            ],

            // === LPMI (RONI SAPUTRA) ===
            'LPMI' => [
                'leader' => 'RONI SAPUTRA',
                'subordinates' => [
                    'NOVI HENDRI ADI',        // Kabid Pengembangan SPMI dan pegawai SPMI
                    'INDAH KUSUMA DEWI',      // Kabid Dokumentasi Mutu dan Akreditasi
                    'CHINTA YOLANDA SARI',    // Kabid Monitoring dan Evaluasi
                    'WAN INTAN PARISMA',      // Kabid Audit Mutu Internal
                ],
            ],

            // === FAKULTAS EKONOMI DAN BISNIS (SABRI) ===
            'FEB' => [
                'leader' => 'SABRI',
                'subordinates' => [
                    'M ARAS',                 // Ketua Senat FEB
                    'MULYADI',                // Wakil Dekan I FEB
                    'ITA MUSTIKA',            // Wakil Dekan II FEB
                    'SEPTA DIANA NABELLA',    // Ka. Prodi S1 Manajemen
                    'MAYA RICHMAYATI',        // Ka. Prodi S1 Akutansi
                    'HENDRI HERMAN',          // Ka. Prodi Pascasarjana Magister Of Management
                    'DEWI PERMATA SARI',      // Ka. UPMI FEB
                    'ANDIKA PRASETYA NUGRAHA',// Ka. UPPM FEB
                    'MOHAMMAD FIRNANDA',      // Humas dan Publikasi Web UIS
                    'M TARMIZI',              // Tata Usaha Pascasarjana
                    'RAHMAN SYAHPUTRA',       // Tata Usaha Sarjana
                ],
            ],
            'SENAT_FEB' => [
                'leader' => 'M ARAS',
                'subordinates' => [
                    'SAMAD',                  // Sekretaris Senat FEB
                ],
            ],
            'PRODI_MANAJEMEN' => [
                'leader' => 'SEPTA DIANA NABELLA',
                'subordinates' => [
                    'INA KURNIATI',           // Sekretaris Prodi S1 Manajemen
                ],
            ],
            'PRODI_AKUNTANSI' => [
                'leader' => 'MAYA RICHMAYATI',
                'subordinates' => [
                    'KHADIJAH',               // Sekretaris Prodi S1 Akutansi
                ],
            ],

            // === FAKULTAS SAINS DAN TEKNOLOGI (SANUSI) ===
            'FST' => [
                'leader' => 'SANUSI',
                'subordinates' => [
                    'SABTU',                  // Ketua Senat FST
                    'OKTA VESA',              // Wakil Dekan I Sains dan Teknologi
                    'ANDI HEPY SUSANTI',      // Wakil Dekan II Sains dan Teknologi
                    'HERMAN',                 // Ka. Prodi Teknik Industri
                    'ARMY TRILIDIA DEVEGA',   // Ka. Prodi T Informatika dan Prodi Sistem Informasi
                    'ALBERTUS LAURENSIUS SETYABUDHI', // Ka. prodi Teknik Logistik dan Perkapalan
                    'AFRINA',                 // Ka. UPMI FST
                    'ERY SUGITO',             // Ka. UPPM FST
                    'LUTFIA',                 // Ka. Laboratorium FST
                    'MUTIARA AYU MAWADDAH',   // Humas dan Publikasi FST
                    'MUHAMMAD ANSAR',         // TU FST
                ],
            ],
            'PRODI_TI_INDUSTRI' => [
                'leader' => 'HERMAN',
                'subordinates' => [
                    'RIZKI PRAKASA HASIBUAN', // Sekretaris Prodi Teknik Industri
                ],
            ],
            'PRODI_TI_INFORMATIKA' => [
                'leader' => 'ARMY TRILIDIA DEVEGA',
                'subordinates' => [
                    'ATMAN LUCKY F',          // Sekretaris Prodi T Informatika dan Prodi Sistem Informasi
                ],
            ],
            'PRODI_LOGISTIK' => [
                'leader' => 'ALBERTUS LAURENSIUS SETYABUDHI',
                'subordinates' => [
                    'AMELIA RACMAN NASUTION', // Sekretaris prodi Teknik Logistik dan Perkapalan
                ],
            ],
            'UPPM_FST' => [
                'leader' => 'ERY SUGITO',
                'subordinates' => [
                    'NOFRI YUDI',             // Staf UPPM FST
                ],
            ],
            'LAB_FST' => [
                'leader' => 'LUTFIA',
                'subordinates' => [
                    'MARDINUR',               // Staf Lab Teknik Informatika
                    'M ISRA NUR ABDULLAH YUZUL', // Staf Lab Teknik Proses Produksi
                ],
            ],
            'HUMAS_FST' => [
                'leader' => 'MUTIARA AYU MAWADDAH',
                'subordinates' => [
                    'ANDI AMIN AMIRUL MUKMININ', // Humas dan Publikasi FST
                ],
            ],

            // === FAKULTAS ILMU KESEHATAN (HENGKY OKTARIZAL) ===
            'FIKES' => [
                'leader' => 'HENGKY OKTARIZAL',
                'subordinates' => [
                    'CANDRA RIZAL',           // Ketua Senat FIKes
                    'HERDIANTI',              // Wakil Dekan I FIKES
                    'RIZQI ULLA AMALIAH',     // Wakil Dekan II FIKES
                    'TRISNA DEWITA',          // Ka. Prodi K3
                    'M KAFIT',                // Ka. Prodi KESLING
                    'ARDHI ARSALA RAHMANI',   // Ka. Prodi KESMAS
                    'NOVELA SARI',            // Ka. UPMI
                    'FAJAR',                  // GKM FIKes
                    'ANITA PRAMAWATI',        // Ka. UPPM
                    'JAMAL',                  // Kepala Laboratorium FIKes
                    'UJANG AMIR HAMZAH',      // Humas dan Publikasi Web FIKes
                    'PERAWATY SELFIA NASUTION', // Tata Usaha FIKes
                ],
            ],
            'PRODI_K3' => [
                'leader' => 'TRISNA DEWITA',
                'subordinates' => [
                    'TRISNA JAYATI',          // Sekretaris Prodi K3
                ],
            ],
            'PRODI_KESLING' => [
                'leader' => 'M KAFIT',
                'subordinates' => [
                    'AL HAFEZ HUSEIN',        // Sekretaris Prodi KESLING
                ],
            ],
            'PRODI_KESMAS' => [
                'leader' => 'ARDHI ARSALA RAHMANI',
                'subordinates' => [
                    'JUHANDA KARTIKA WIJAYA', // Sekretaris Prodi S2 KESMAS
                ],
            ],
        ];
    }
}
