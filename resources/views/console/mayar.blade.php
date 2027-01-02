@extends('layouts.console')
@section('content')
<div class="max-w-2xl bg-white rounded-xl border border-ink-100 p-6 text-sm space-y-4">
    <div>
        <h1 class="font-display text-2xl font-semibold">Mayar</h1>
        <p class="text-ink-500 mt-1">Hanya Super Admin yang dapat melihat dan mengubah kunci ini. API key serta token disimpan terenkripsi dan tidak ditampilkan ulang.</p>
    </div>
    <ol class="text-xs text-ink-500 list-decimal pl-4 space-y-1">
        <li>Akun uji: web.mayar.io. Produksi: mayar.id.</li>
        <li>Buat API key dengan akses Read &amp; Write di dashboard Mayar (Integration → API Keys), lalu tempel di bawah.</li>
        <li>Tempel Web Token dari Mayar di kolom token webhook, atau kosongkan agar dibuat otomatis.</li>
        <li>Aktifkan pembayaran, simpan, lalu uji koneksi.</li>
        <li>Daftarkan URL rahasia di Mayar (Integration → Webhook), lalu klik Test URL.</li>
    </ol>
    <form method="POST" action="{{ route('console.mayar.update') }}" class="space-y-3">
        @csrf @method('PUT')
        <label class="block">Environment
            <select name="environment" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
                <option value="sandbox" @selected($setting->environment === 'sandbox')>Sandbox (api.mayar.io)</option>
                <option value="production" @selected($setting->environment === 'production')>Produksi (api.mayar.id)</option>
            </select>
        </label>
        <label class="block">API key
            <input name="api_key" type="password" autocomplete="off" placeholder="{{ $setting->hasApiKey() ? 'Tersimpan — kosongkan jika tidak diubah' : 'Tempel API key' }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        <label class="block">Token webhook
            <input name="webhook_token" type="password" autocomplete="off" placeholder="{{ $setting->hasWebhookToken() ? 'Tersimpan — kosongkan jika tidak diubah' : 'Akan dibuat otomatis' }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="rotate_token" value="1"> Buat token webhook baru (URL rahasia lama berhenti berlaku)</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="is_enabled" value="1" @checked($setting->is_enabled)> Aktifkan pembayaran</label>
        <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
    </form>
    <form method="POST" action="{{ route('console.mayar.ping') }}">@csrf<button class="border border-ink-200 rounded-lg px-4 py-2 font-semibold">Uji koneksi API</button></form>
    <div class="bg-paper rounded-lg p-3 text-xs space-y-2">
        <div>URL webhook: <code class="break-all">{{ $webhookUrl }}</code></div>
        @if ($secretWebhookUrl)
            <div>URL rahasia (berisi token, jangan dibagikan): <code class="break-all">{{ $secretWebhookUrl }}</code></div>
        @endif
    </div>
</div>
@endsection
