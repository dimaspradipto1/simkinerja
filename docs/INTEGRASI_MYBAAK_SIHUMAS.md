# Panduan Integrasi SIM Kinerja UIS ↔ MyBAAK & SIHUMAS

Integrasi ini mendukung **2 arah** sekaligus:
1. **SSO (SIM Kinerja → MyBAAK / SIHUMAS)**: Login sekali di SIM Kinerja, klik kartu `MyBAAK` atau `SIHUMAS` di Portal Modul / ikon 9-titik, langsung masuk tanpa ketik password lagi.
2. **Auto-Catat Kinerja Harian (MyBAAK / SIHUMAS → SIM Kinerja)**: Setiap layanan/pekerjaan yang diselesaikan staf di MyBAAK atau SIHUMAS otomatis tercatat sebagai **Induk Harian → Sub-Kegiatan** di SIM Kinerja.

---

## 1. Pengaturan `.env`

### Di `.env` SIM Kinerja (Server cPanel)
```env
UIS_SSO_TTL_SECONDS=60
UIS_SSO_SECRET=GANTI_DENGAN_KUNCI_ACAK_64_KARAKTER
UIS_INTEGRATION_API_KEY=GANTI_DENGAN_API_KEY_ACAK_64_KARAKTER

MYBAAK_ENABLED=true
MYBAAK_URL=https://mybaak.uisbatam.com
# Opsional jika ingin secret/key berbeda khusus MyBAAK:
# MYBAAK_SSO_SECRET=...
# MYBAAK_API_KEY=...

SIHUMAS_ENABLED=true
SIHUMAS_URL=https://sihumas.uisbatam.com
# Opsional jika ingin secret/key berbeda khusus SIHUMAS:
# SIHUMAS_SSO_SECRET=...
# SIHUMAS_API_KEY=...
```

### Di `.env` MyBAAK & SIHUMAS
```env
SIMKINERJA_URL=https://simkinerja.uisbatam.com
UIS_SSO_SECRET=GANTI_DENGAN_KUNCI_ACAK_64_KARAKTER
SIMKINERJA_API_KEY=GANTI_DENGAN_API_KEY_ACAK_64_KARAKTER
```

---

## 2. Pasang SSO Callback di MyBAAK & SIHUMAS (Copy-Paste)

### Route (`routes/web.php` di MyBAAK / SIHUMAS)
```php
Route::get('/sso/callback', [\App\Http\Controllers\SsoCallbackController::class, 'handle'])
    ->name('sso.callback');
```

### Controller (`app/Http/Controllers/SsoCallbackController.php`)
```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SsoCallbackController extends Controller
{
    public function handle(Request $request)
    {
        $token = (string) $request->query('token', '');
        $secret = (string) env('UIS_SSO_SECRET', '');

        if ($token === '' || $secret === '' || !str_contains($token, '.')) {
            return redirect('/login')->with('error', 'Token SSO tidak valid.');
        }

        [$encodedPayload, $signature] = explode('.', $token, 2);
        $expectedSig = rtrim(strtr(base64_encode(hash_hmac('sha256', $encodedPayload, $secret, true)), '+/', '-_'), '=');

        if (!hash_equals($expectedSig, $signature)) {
            return redirect('/login')->with('error', 'Tanda tangan SSO tidak cocok.');
        }

        $payload = json_decode(base64_decode(strtr($encodedPayload, '-_', '+/')), true);
        if (!is_array($payload) || empty($payload['exp']) || time() > (int) $payload['exp']) {
            return redirect('/login')->with('error', 'Sesi SSO sudah kadaluarsa. Silakan coba lagi.');
        }

        // Cegah replay attack (token hanya boleh dipakai 1 kali)
        $nonce = $payload['nonce'] ?? null;
        if (!$nonce || !Cache::add('uis_sso_nonce_' . $nonce, true, 120)) {
            return redirect('/login')->with('error', 'Token SSO sudah pernah digunakan.');
        }

        $user = User::where('email', $payload['email'] ?? '')
            ->when(!empty($payload['username']), fn ($q) => $q->orWhere('username', $payload['username']))
            ->first();

        if (!$user) {
            return redirect('/login')->with('error', 'Akun Anda belum terdaftar pada modul ini. Hubungi LPTI UIS.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }
}
```

---

## 3. Kirim Log Kinerja Harian dari MyBAAK / SIHUMAS ke SIM Kinerja

### Contoh Pemanggilan (Laravel `Http` Facade)
```php
use Illuminate\Support\Facades\Http;

Http::timeout(5)
    ->withHeaders([
        'X-API-Key' => env('SIMKINERJA_API_KEY'),
        'Accept' => 'application/json',
        'User-Agent' => 'UIS-Integration-Client/1.0',
    ])
    ->post(rtrim(env('SIMKINERJA_URL'), '/') . '/api/v1/integrations/kegiatan-harian', [
        'source_app' => 'mybaak', // atau 'sihumas'
        'user_identifier' => auth()->user()->email, // email atau username
        'uraian_tugas' => 'Verifikasi Surat Aktif Kuliah - Ahmad Fauzi',
        'external_ref' => 'surat-1042', // unik agar tidak duplikat jika retry
        'kategori' => 'Rutinitas',
        'tanggal' => now()->format('Y-m-d'),
        'waktu_mulai' => '09:00',
        'waktu_selesai' => '09:20',
        'url_external' => url('/surat/1042'),
    ]);
```

### Cek Koneksi API
```text
GET https://simkinerja.uisbatam.com/api/v1/integrations/health
```
