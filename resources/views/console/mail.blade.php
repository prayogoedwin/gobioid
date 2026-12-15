@extends('layouts.console')
@section('content')
<div class="max-w-2xl bg-white rounded-xl border border-ink-100 p-6 text-sm space-y-4">
    <div>
        <h1 class="font-display text-2xl font-semibold">Email SMTP</h1>
        <p class="text-ink-500 mt-1">Pengaturan ini menggantikan nilai di berkas lingkungan ketika diaktifkan. Kata sandi disimpan terenkripsi dan tidak ditampilkan ulang.</p>
    </div>
    <form method="POST" action="{{ route('console.mail.update') }}" class="space-y-3">
        @csrf @method('PUT')
        <label class="block">Host
            <input name="host" value="{{ old('host', $setting->host) }}" placeholder="smtp.gmail.com" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        <div class="grid sm:grid-cols-2 gap-3">
            <label class="block">Port
                <input name="port" type="number" min="1" max="65535" value="{{ old('port', $setting->port ?: 587) }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
            </label>
            <label class="block">Enkripsi
                <select name="encryption" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
                    @php $enc = old('encryption', $setting->encryption ?: 'tls'); @endphp
                    <option value="tls" @selected($enc === 'tls')>TLS (587)</option>
                    <option value="ssl" @selected($enc === 'ssl')>SSL (465)</option>
                    <option value="none" @selected($enc === 'none' || $enc === null || $enc === '')>Tanpa enkripsi</option>
                </select>
            </label>
        </div>
        <label class="block">Username
            <input name="username" value="{{ old('username', $setting->username) }}" autocomplete="off" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        <label class="block">Kata sandi
            <input name="password" type="password" autocomplete="new-password" placeholder="{{ $setting->hasPassword() ? 'Tersimpan — kosongkan jika tidak diubah' : 'Kata sandi SMTP' }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        <label class="block">Alamat pengirim
            <input name="from_address" type="email" value="{{ old('from_address', $setting->from_address) }}" placeholder="noreply@contoh.id" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        <label class="block">Nama pengirim
            <input name="from_name" value="{{ old('from_name', $setting->from_name) }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        <label class="flex items-center gap-2"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))> Aktifkan SMTP dari panel ini</label>
        <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
    </form>
    <form method="POST" action="{{ route('console.mail.test') }}" class="space-y-2 pt-2 border-t border-ink-100">
        @csrf
        <p class="text-ink-500">Kirim tes ke mailbox yang sudah ada. Alamat {{ '@gobio.id' }} hanya sampai jika akunnya sudah dibuat di cPanel.</p>
        <label class="block">Kirim tes ke
            <input name="to" type="email" value="{{ $testTo }}" required class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        </label>
        @error('to')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        <button class="border border-ink-200 rounded-lg px-4 py-2 font-semibold">Kirim email tes</button>
    </form>
</div>
@endsection
