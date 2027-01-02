<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\MayarSetting;
use App\Services\AuditLogger;
use App\Services\Mayar\MayarClient;
use App\Support\GobioRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MayarSettingController extends Controller
{
    public function __construct(
        private AuditLogger $audit,
        private MayarClient $mayar,
    ) {}

    public function edit(Request $request): View
    {
        $this->allows($request);
        $setting = MayarSetting::current();

        return view('console.mayar', [
            'setting' => $setting,
            'webhookUrl' => route('webhooks.mayar'),
            'secretWebhookUrl' => $setting->hasWebhookToken()
                ? route('webhooks.mayar.secret', ['token' => $setting->webhook_token])
                : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->allows($request);

        $validated = $request->validate([
            'environment' => ['required', Rule::in(['sandbox', 'production'])],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'webhook_token' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{32,255}$/'],
            'rotate_token' => ['nullable', 'boolean'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $setting = MayarSetting::current();
        $setting->environment = $validated['environment'];

        if (filled($validated['api_key'] ?? null)) {
            $setting->api_key = trim($validated['api_key']);
        }

        if ($request->boolean('rotate_token')) {
            $setting->webhook_token = Str::random(48);
        } elseif (filled($validated['webhook_token'] ?? null)) {
            $setting->webhook_token = trim($validated['webhook_token']);
        } elseif (! $setting->hasWebhookToken()) {
            $setting->webhook_token = Str::random(48);
        }

        $enabled = $request->boolean('is_enabled');

        if ($enabled && (! $setting->hasApiKey() || ! $setting->hasWebhookToken())) {
            return back()->withErrors([
                'is_enabled' => 'Isi API key dan token webhook sebelum mengaktifkan Mayar.',
            ])->withInput($request->except(['api_key', 'webhook_token']));
        }

        $setting->is_enabled = $enabled;
        $setting->save();

        $this->audit->log(
            $request->user(),
            'Ubah pengaturan Mayar',
            MayarSetting::class,
            $setting->id,
            null,
            $setting->environment.($setting->is_enabled ? ' aktif' : ' nonaktif'),
            'Rahasia tidak dicatat.',
            $request,
        );

        return back()->with('status', 'Pengaturan Mayar disimpan. Rahasia tidak ditampilkan ulang.');
    }

    public function ping(Request $request): RedirectResponse
    {
        $this->allows($request);
        $ok = $this->mayar->ping(MayarSetting::current());

        return back()->with('status', $ok
            ? 'Koneksi ke API Mayar berhasil.'
            : 'Koneksi gagal. Periksa environment dan API key.');
    }

    private function allows(Request $request): void
    {
        if (! GobioRoles::isSuperAdmin($request->user())) {
            abort(403);
        }
    }
}
