<?php

namespace App\Http\Controllers;

use App\Models\Kepanitiaan;
use App\Models\PeriodeAkademik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MasterKegiatanKepanitiaanController extends Controller
{
    private function checkAdmin(): void
    {
        $user = Auth::user();
        if (!$user || !($user->isAdmin() || $user->isSuperAdmin())) {
            abort(403, 'Hanya Admin/Superadmin yang dapat mengakses Master Kegiatan Kepanitiaan.');
        }
    }

    public function index()
    {
        $this->checkAdmin();

        $kegiatans = Kepanitiaan::with(['periodeAkademik'])
            ->withCount('sesiAbsensis')
            ->orderByDesc('id')
            ->get();

        $periodeAkademiks = PeriodeAkademik::getAllOrdered();
        $activePeriode = $periodeAkademiks->firstWhere('is_active', true) ?? $periodeAkademiks->first();

        return view('pages.master-kegiatan-kepanitiaan.index', compact(
            'kegiatans',
            'periodeAkademiks',
            'activePeriode'
        ));
    }

    public function store(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'uraian_tugas' => ['required', 'string', 'min:3', 'max:255'],
            'periode_akademik_id' => ['nullable', 'integer', 'exists:periode_akademiks,id'],
            'estimasi_tanggal_mulai' => ['nullable', 'date'],
            'estimasi_tanggal_selesai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:Proses,Selesai,Belum'],
        ]);

        $periodeId = $validated['periode_akademik_id']
            ?? (PeriodeAkademik::where('is_active', true)->value('id') ?? PeriodeAkademik::orderByDesc('id')->value('id'));

        $mulai = $validated['estimasi_tanggal_mulai'] ?? now()->toDateString();
        $selesai = $validated['estimasi_tanggal_selesai'] ?? now()->addDays(7)->toDateString();

        Kepanitiaan::create([
            'user_id' => Auth::id(),
            'periode_akademik_id' => $periodeId,
            'kategori' => 'Kepanitiaan',
            'uraian_tugas' => trim($validated['uraian_tugas']),
            'estimasi_tanggal_mulai' => $mulai,
            'estimasi_tanggal_selesai' => $selesai,
            'status' => $validated['status'] ?? 'Proses',
        ]);

        return redirect()->route('master-kegiatan-kepanitiaan.index')
            ->with('success', 'Kegiatan kepanitiaan "' . trim($validated['uraian_tugas']) . '" berhasil ditambahkan dan disinkronkan ke Form Buat Sesi Absensi.');
    }

    public function update(Request $request, $id)
    {
        $this->checkAdmin();

        $kepanitiaan = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'uraian_tugas' => ['required', 'string', 'min:3', 'max:255'],
            'periode_akademik_id' => ['nullable', 'integer', 'exists:periode_akademiks,id'],
            'estimasi_tanggal_mulai' => ['nullable', 'date'],
            'estimasi_tanggal_selesai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:Proses,Selesai,Belum'],
        ]);

        $kepanitiaan->update([
            'uraian_tugas' => trim($validated['uraian_tugas']),
            'periode_akademik_id' => $validated['periode_akademik_id'] ?? $kepanitiaan->periode_akademik_id,
            'estimasi_tanggal_mulai' => $validated['estimasi_tanggal_mulai'] ?? $kepanitiaan->estimasi_tanggal_mulai,
            'estimasi_tanggal_selesai' => $validated['estimasi_tanggal_selesai'] ?? $kepanitiaan->estimasi_tanggal_selesai,
            'status' => $validated['status'] ?? $kepanitiaan->status,
        ]);

        return redirect()->route('master-kegiatan-kepanitiaan.index')
            ->with('success', 'Kegiatan kepanitiaan "' . $kepanitiaan->uraian_tugas . '" berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $this->checkAdmin();

        $kepanitiaan = Kepanitiaan::with('sesiAbsensis')->findOrFail($id);
        $nama = $kepanitiaan->uraian_tugas;

        foreach ($kepanitiaan->sesiAbsensis as $sesi) {
            $sesi->delete();
        }
        $kepanitiaan->delete();

        return redirect()->route('master-kegiatan-kepanitiaan.index')
            ->with('success', 'Kegiatan kepanitiaan "' . $nama . '" beserta sesi terkait berhasil dihapus.');
    }
}
