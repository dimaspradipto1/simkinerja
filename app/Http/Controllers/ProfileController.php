<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RealRashid\SweetAlert\Facades\Alert;

class ProfileController extends Controller
{
    /**
     * Display the user profile page.
     */
    public function index()
    {
        $user = Auth::user();
        return view('pages.profile.index', compact('user'));
    }

    /**
     * Update the user profile information.
     */
    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
            'hapus_foto' => ['nullable'],
            'nomor_wa' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{8,30}$/'],
            'nidn' => ['nullable', 'string', 'max:50'],
            'unit' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'jabatan_kepanitiaan' => ['nullable', 'array'],
            'jabatan_kepanitiaan.*.nama' => ['nullable', 'string', 'max:255'],
            'jabatan_kepanitiaan.*.jabatan' => ['nullable', 'string', 'max:255'],
        ];

        // Only allow admin or superadmin to change their own role from profile
        if ($user->isAdmin() || $user->isSuperAdmin()) {
            $rules['roles'] = ['nullable'];
        }

        $validated = $request->validate($rules, [
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau tanda hubung (-).',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus jpeg, png, jpg, webp, atau gif.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        $validated['username'] = strtolower(trim($validated['username']));

        if ($request->boolean('hapus_foto')) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $validated['foto'] = null;
        } elseif ($request->hasFile('foto')) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $path = $request->file('foto')->store('profile_photos', 'public');
            $validated['foto'] = $path;
        } else {
            unset($validated['foto']);
        }
        unset($validated['hapus_foto']);

        if (isset($validated['roles'])) {
            if (is_array($validated['roles'])) {
                $validated['roles'] = implode(', ', array_filter(array_map('trim', $validated['roles'])));
            } else {
                $validated['roles'] = trim((string) $validated['roles']);
            }
        }

        if (isset($validated['jabatan_kepanitiaan']) && is_array($validated['jabatan_kepanitiaan'])) {
            $cleanKepanitiaan = [];
            foreach ($validated['jabatan_kepanitiaan'] as $item) {
                $nama = trim($item['nama'] ?? '');
                $jabatan = trim($item['jabatan'] ?? '');
                if (!empty($nama) && !empty($jabatan)) {
                    $cleanKepanitiaan[] = [
                        'nama' => $nama,
                        'jabatan' => $jabatan,
                    ];
                }
            }
            $validated['jabatan_kepanitiaan'] = !empty($cleanKepanitiaan) ? $cleanKepanitiaan : null;
        }

        $user->update($validated);

        Alert::success('Berhasil', 'Profil Anda berhasil diperbarui.')
            ->toToast()
            ->autoClose(4000)
            ->timerProgressBar();

        return redirect()->route('profile');
    }

    /**
     * Display the separate change password page.
     */
    public function editPassword()
    {
        $user = Auth::user();
        return view('pages.profile.password', compact('user'));
    }

    /**
     * Update the user password directly without current password.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        Alert::success('Berhasil', 'Password akun Anda berhasil diperbarui.')
            ->toToast()
            ->autoClose(4000)
            ->timerProgressBar();

        return redirect()->back()->with('active_profile_tab', 'password');
    }

    /**
     * Reset user password to the default system password (password123).
     */
    public function resetPassword()
    {
        /** @var User $user */
        $user = Auth::user();
        $defaultPassword = 'password123';

        $user->update([
            'password' => Hash::make($defaultPassword),
        ]);

        Alert::success('Password Direset', "Password akun Anda berhasil direset ke default: {$defaultPassword}")
            ->toToast()
            ->autoClose(5000)
            ->timerProgressBar();

        return redirect()->route('profile')->with('active_profile_tab', 'password');
    }

    /**
     * Quick upload / remove profile photo directly from the profile avatar card.
     */
    public function updatePhoto(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->boolean('hapus_foto')) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $user->update(['foto' => null]);

            Alert::success('Berhasil', 'Foto profil berhasil dihapus.')
                ->toToast()
                ->autoClose(3000)
                ->timerProgressBar();

            return redirect()->route('profile');
        }

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
        ], [
            'foto.required' => 'Silakan pilih file foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, WEBP, atau GIF.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        if ($user->foto && Storage::disk('public')->exists($user->foto)) {
            Storage::disk('public')->delete($user->foto);
        }

        $path = $request->file('foto')->store('profile_photos', 'public');
        $user->update(['foto' => $path]);

        Alert::success('Berhasil', 'Foto profil berhasil diperbarui.')
            ->toToast()
            ->autoClose(3500)
            ->timerProgressBar();

        return redirect()->route('profile');
    }

    /**
     * Serve profile avatar directly from public storage (cPanel-safe fallback if storage symlink is unavailable).
     */
    public function avatar(User $user)
    {
        if (!$user->foto || !Storage::disk('public')->exists($user->foto)) {
            abort(404);
        }

        return Storage::disk('public')->response($user->foto, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
