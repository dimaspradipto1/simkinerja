<?php

namespace App\Console\Commands;

use App\Models\Kegiatan;
use App\Models\KepanitiaanPresensi;
use App\Models\KepanitiaanSesiAbsensi;
use App\Models\Lpj;
use App\Models\SkKepanitiaan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ResetKepanitiaanData extends Command
{
    protected $signature = 'kepanitiaan:reset-all {--force : Jalankan pembersihan tanpa konfirmasi}';

    protected $description = 'Bersihkan seluruh data Kepanitiaan, Sesi Absensi, Presensi, LPJ, SK Kepanitiaan (beserta file di storage), dan jabatan_kepanitiaan user agar mulai bersih dari awal. Master 14 Jenis Kepanitiaan tetap dipertahankan.';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Hapus SEMUA data kepanitiaan, sesi absensi, presensi, LPJ, dan file SK di storage? (Rutinitas & Master 14 Jenis tetap aman)')) {
            $this->info('Dibatalkan.');
            return self::SUCCESS;
        }

        // 1. Hapus file & data presensi kepanitiaan
        $presensiCount = KepanitiaanPresensi::count();
        KepanitiaanPresensi::whereNotNull('bukti_izin')->get()->each(function ($p) {
            if ($p->bukti_izin && Storage::disk('public')->exists($p->bukti_izin)) {
                Storage::disk('public')->delete($p->bukti_izin);
            }
        });
        KepanitiaanPresensi::query()->delete();

        // 2. Hapus sesi absensi kepanitiaan
        $sesiCount = KepanitiaanSesiAbsensi::count();
        KepanitiaanSesiAbsensi::query()->delete();

        // 3. Hapus LPJ & file LPJ di storage
        $lpjCount = Lpj::count();
        Lpj::whereNotNull('file_lpj')->get()->each(function ($lpj) {
            if ($lpj->file_lpj && Storage::disk('public')->exists($lpj->file_lpj)) {
                Storage::disk('public')->delete($lpj->file_lpj);
            }
        });
        Lpj::query()->delete();
        if (Storage::disk('public')->exists('lpj')) {
            foreach (Storage::disk('public')->allFiles('lpj') as $file) {
                Storage::disk('public')->delete($file);
            }
        }

        // 4. Hapus SK Kepanitiaan & semua file PDF SK di storage/app/public/sk_kepanitiaan
        $skCount = SkKepanitiaan::count();
        SkKepanitiaan::whereNotNull('file_sk')->get()->each(function ($sk) {
            if ($sk->file_sk && Storage::disk('public')->exists($sk->file_sk)) {
                Storage::disk('public')->delete($sk->file_sk);
            }
        });
        SkKepanitiaan::query()->delete();
        if (Storage::disk('public')->exists('sk_kepanitiaan')) {
            foreach (Storage::disk('public')->allFiles('sk_kepanitiaan') as $file) {
                Storage::disk('public')->delete($file);
            }
        }

        // 5. Hapus seluruh data kegiatan kategori Kepanitiaan (Rutinitas & Insidentil tetap aman)
        $kepanitiaanCount = Kegiatan::where('kategori', 'Kepanitiaan')->count();
        Kegiatan::where('kategori', 'Kepanitiaan')->delete();

        // 6. Reset jabatan_kepanitiaan pada seluruh user
        $usersReset = User::whereNotNull('jabatan_kepanitiaan')->update(['jabatan_kepanitiaan' => null]);

        $this->info("Pembersihan selesai:");
        $this->line("- Kepanitiaan dihapus : {$kepanitiaanCount}");
        $this->line("- SK Kepanitiaan & PDF: {$skCount}");
        $this->line("- Sesi Absensi        : {$sesiCount}");
        $this->line("- Presensi Kepanitiaan: {$presensiCount}");
        $this->line("- Laporan LPJ & File  : {$lpjCount}");
        $this->line("- Reset jabatan SK user: {$usersReset}");
        $this->info("Master 14 Jenis Kepanitiaan & seluruh data Rutinitas/Insidentil tetap aman.");

        return self::SUCCESS;
    }
}
