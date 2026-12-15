<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\MailSetting;
use App\Services\AuditLogger;
use App\Services\Mail\MailConfigurator;
use App\Support\GobioRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class MailSettingController extends Controller
{
    public function __construct(
        private AuditLogger $audit,
        private MailConfigurator $mail,
    ) {}

    public function edit(Request $request): View
    {
        $this->allows($request);

        return view('console.mail', [
            'setting' => MailSetting::current(),
            'testTo' => old('to', $request->user()?->email),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->allows($request);

        $validated = $request->validate([
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', Rule::in(['tls', 'ssl', 'none'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $setting = MailSetting::current();
        $setting->host = trim((string) ($validated['host'] ?? ''));
        $setting->port = (int) $validated['port'];
        $setting->encryption = ($validated['encryption'] ?? 'tls') === 'none' ? null : ($validated['encryption'] ?? 'tls');
        $setting->username = trim((string) ($validated['username'] ?? '')) ?: null;
        $setting->from_address = trim((string) ($validated['from_address'] ?? '')) ?: null;
        $setting->from_name = trim((string) ($validated['from_name'] ?? '')) ?: null;

        if (filled($validated['password'] ?? null)) {
            $setting->password = $validated['password'];
        }

        $enabled = $request->boolean('is_enabled');

        if ($enabled && (blank($setting->host) || blank($setting->from_address))) {
            return back()->withErrors([
                'is_enabled' => 'Isi host SMTP dan alamat pengirim sebelum mengaktifkan.',
            ])->withInput();
        }

        $setting->is_enabled = $enabled;
        $setting->save();
        $this->mail->apply();

        $this->audit->log(
            $request->user(),
            'Ubah pengaturan SMTP',
            MailSetting::class,
            $setting->id,
            null,
            $setting->host.':'.$setting->port.($setting->is_enabled ? ' aktif' : ' nonaktif'),
            'Kata sandi tidak dicatat.',
            $request,
        );

        return back()->with('status', 'Pengaturan email disimpan.');
    }

    public function test(Request $request): RedirectResponse
    {
        $this->allows($request);
        $this->mail->apply();

        $to = $request->validate([
            'to' => ['required', 'email', 'max:255'],
        ])['to'];

        try {
            Mail::raw('Ini tes kirim email dari GOBIO Story. SMTP berfungsi.', function ($message) use ($to): void {
                $message->to($to)->subject('Tes SMTP GOBIO Story');
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'to' => $this->describeMailFailure($exception, $to),
            ]);
        }

        $this->audit->log($request->user(), 'Tes SMTP', MailSetting::class, MailSetting::current()->id, null, 'terkirim ke '.$to, null, $request);

        return back()->with('status', 'Email tes dikirim ke '.$to.'.');
    }

    private function describeMailFailure(Throwable $exception, string $to): string
    {
        $raw = $exception->getMessage();

        if (str_contains($raw, '550') && str_contains(strtolower($raw), 'no such user')) {
            return "Server mail menolak {$to}: mailbox itu tidak ada di hosting. Buat akun email tersebut di cPanel, atau kirim tes ke alamat yang sudah ada (misalnya noreply@gobio.id).";
        }

        return 'Gagal mengirim tes: '.$raw;
    }

    private function allows(Request $request): void
    {
        if (! GobioRoles::isSuperAdmin($request->user())) {
            abort(403);
        }
    }
}
