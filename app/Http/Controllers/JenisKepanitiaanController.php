<?php

namespace App\Http\Controllers;

use App\Models\JenisKepanitiaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class JenisKepanitiaanController extends Controller
{
    private function checkAdmin(): void
    {
        $user = Auth::user();
        if (!$user || !($user->isAdmin() || $user->isSuperAdmin())) {
            abort(403, 'Hanya Admin/Superadmin yang dapat mengelola Master Jenis Kepanitiaan.');
        }
    }

    public function index()
    {
        $this->checkAdmin();
        session(['active_module' => 'kepanitiaan']);

        $jenisList = JenisKepanitiaan::withCount('kepanitiaans')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return view('pages.kepanitiaan.master-jenis', compact('jenisList'));
    }

    public function store(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'siklus' => ['required', 'in:semester,tahunan'],
            'tingkat_default' => ['required', 'string', 'max:50'],
        ]);

        $kode = Str::upper(Str::slug($validated['nama'], '_'));
        $baseKode = Str::substr($kode, 0, 42);
        $finalKode = $baseKode;
        $suffix = 1;
        while (JenisKepanitiaan::where('kode', $finalKode)->exists()) {
            $finalKode = $baseKode . '_' . $suffix++;
        }

        $nextUrutan = (int) JenisKepanitiaan::max('urutan') + 1;

        JenisKepanitiaan::create([
            'kode' => $finalKode,
            'nama' => trim($validated['nama']),
            'siklus' => $validated['siklus'],
            'tingkat_default' => $validated['tingkat_default'],
            'urutan' => $nextUrutan,
            'is_active' => true,
        ]);

        return redirect()->route('kepanitiaan.master-jenis.index')
            ->with('success', 'Master jenis "' . trim($validated['nama']) . '" berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $this->checkAdmin();

        $jenis = JenisKepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'siklus' => ['required', 'in:semester,tahunan'],
            'tingkat_default' => ['required', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $jenis->update([
            'nama' => trim($validated['nama']),
            'siklus' => $validated['siklus'],
            'tingkat_default' => $validated['tingkat_default'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('kepanitiaan.master-jenis.index')
            ->with('success', 'Master jenis "' . $jenis->nama . '" berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $this->checkAdmin();

        $jenis = JenisKepanitiaan::findOrFail($id);
        $nama = $jenis->nama;
        $jenis->delete();

        return redirect()->route('kepanitiaan.master-jenis.index')
            ->with('success', 'Master jenis "' . $nama . '" berhasil dihapus.');
    }
}
