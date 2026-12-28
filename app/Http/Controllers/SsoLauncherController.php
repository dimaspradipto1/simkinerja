<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SsoLauncherController extends Controller
{
    /**
     * Redirect authenticated user to a registered UIS ecosystem app (MyBAAK, SIHUMAS, etc.)
     * using a short-lived HMAC-SHA256 signed SSO token.
     */
    public function launch(string $app): RedirectResponse
    {
        $appKey = strtolower(trim($app));
        $appConfig = \App\Models\ExternalApp::findActiveByCode($appKey);

        if (!$appConfig) {
            abort(404, 'Aplikasi eksternal tidak ditemukan atau sedang nonaktif.');
        }

        if (!\App\Models\ModuleAccess::userCanAccess(Auth::user(), $appKey)) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka modul ini.');
        }
        $baseUrl = rtrim((string) ($appConfig['url'] ?? ''), '/');
        if ($baseUrl === '') {
            abort(404, 'URL aplikasi belum dikonfigurasi.');
        }

        $secret = (string) ($appConfig['sso_secret'] ?? '');

        // Jika SSO secret belum dipasang di .env, arahkan langsung ke URL aplikasi
        if ($secret === '') {
            return redirect()->away($baseUrl);
        }

        $user = Auth::user();
        $ttl = max(30, (int) config('uis_integrations.sso_ttl_seconds', 60));

        $payload = [
            'iss' => 'simkinerja',
            'aud' => $appKey,
            'email' => $user->email,
            'username' => $user->username,
            'name' => $user->name,
            'role' => $user->role,
            'unit' => $user->unit,
            'jabatan' => $user->jabatan,
            'iat' => time(),
            'exp' => time() + $ttl,
            'nonce' => Str::random(24),
        ];

        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $encodedPayload, $secret, true));
        $token = $encodedPayload . '.' . $signature;

        $callbackPath = '/' . ltrim((string) ($appConfig['sso_callback_path'] ?? '/sso/callback'), '/');
        $targetUrl = $baseUrl . $callbackPath . '?token=' . urlencode($token);

        return redirect()->away($targetUrl);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
