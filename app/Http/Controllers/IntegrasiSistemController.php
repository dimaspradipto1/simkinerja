<?php

namespace App\Http\Controllers;

use App\Models\ExternalApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class IntegrasiSistemController extends Controller
{
    public function index(): View
    {
        $tableReady = Schema::hasTable('external_apps');
        $apps = $tableReady
            ? ExternalApp::orderBy('sort_order')->orderBy('id')->get()
            : collect();

        $apiEndpoint = url('/api/v1/integrations/kegiatan-harian');
        $healthEndpoint = url('/api/v1/integrations/health');

        return view('pages.integrasi-sistem.index', compact('tableReady', 'apps', 'apiEndpoint', 'healthEndpoint'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:external_apps,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255'],
            'sso_callback_path' => ['nullable', 'string', 'max:150'],
            'default_parent_title' => ['nullable', 'string', 'max:200'],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        ExternalApp::create([
            'code' => strtolower(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? '')),
            'url' => rtrim(trim($validated['url']), '/'),
            'sso_callback_path' => '/' . ltrim(trim((string) ($validated['sso_callback_path'] ?: '/sso/callback')), '/'),
            'sso_secret' => Str::random(48),
            'api_key' => Str::random(48),
            'default_parent_title' => trim((string) ($validated['default_parent_title'] ?: ('Layanan Operasional ' . trim($validated['name'])))),
            'icon' => trim((string) ($validated['icon'] ?: 'bi-box-arrow-up-right')),
            'icon_bg' => '#e6f6ec',
            'icon_color' => '#046B26',
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) (ExternalApp::max('sort_order') ?? 0) + 1,
        ]);

        Alert::success('Berhasil', 'Aplikasi integrasi berhasil ditambahkan beserta SSO Secret & API Key otomatis.')->toToast();
        return redirect()->route('integrasi-sistem.index');
    }

    public function update(Request $request, ExternalApp $integrasiSistem): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255'],
            'sso_callback_path' => ['nullable', 'string', 'max:150'],
            'default_parent_title' => ['nullable', 'string', 'max:200'],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $integrasiSistem->update([
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? '')),
            'url' => rtrim(trim($validated['url']), '/'),
            'sso_callback_path' => '/' . ltrim(trim((string) ($validated['sso_callback_path'] ?: '/sso/callback')), '/'),
            'default_parent_title' => trim((string) ($validated['default_parent_title'] ?: ('Layanan Operasional ' . trim($validated['name'])))),
            'icon' => trim((string) ($validated['icon'] ?: $integrasiSistem->icon)),
            'is_active' => $request->boolean('is_active'),
        ]);

        Alert::success('Berhasil', "Pengaturan integrasi {$integrasiSistem->name} berhasil diperbarui.")->toToast();
        return redirect()->route('integrasi-sistem.index');
    }

    public function toggle(ExternalApp $integrasiSistem): RedirectResponse
    {
        $integrasiSistem->update(['is_active' => !$integrasiSistem->is_active]);
        $status = $integrasiSistem->is_active ? 'diaktifkan' : 'dinonaktifkan';
        Alert::success('Berhasil', "Integrasi {$integrasiSistem->name} berhasil {$status}.")->toToast();
        return redirect()->route('integrasi-sistem.index');
    }

    public function regenerateKeys(ExternalApp $integrasiSistem): RedirectResponse
    {
        $integrasiSistem->update([
            'sso_secret' => Str::random(48),
            'api_key' => Str::random(48),
        ]);

        Alert::success('Berhasil', "SSO Secret & API Key baru untuk {$integrasiSistem->name} telah dibuat. Pastikan untuk memperbarui .env di aplikasi tujuan.")->toToast();
        return redirect()->route('integrasi-sistem.index');
    }

    public function destroy(ExternalApp $integrasiSistem): RedirectResponse
    {
        $name = $integrasiSistem->name;
        $integrasiSistem->delete();

        Alert::success('Berhasil', "Integrasi {$name} telah dihapus.")->toToast();
        return redirect()->route('integrasi-sistem.index');
    }
}
