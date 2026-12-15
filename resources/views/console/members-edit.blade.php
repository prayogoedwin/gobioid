@extends('layouts.console')
@section('content')
<a href="{{ route('console.members') }}" class="text-sm text-ink-400 hover:text-ink-800">← Pengguna</a>
<h1 class="font-display text-2xl font-semibold mt-2">Edit pengguna</h1>
<form method="POST" action="{{ route('console.members.update', $member) }}" class="bg-white rounded-2xl border border-ink-100 p-6 mt-5 max-w-xl space-y-3 text-sm">
    @csrf @method('PUT')
    <label class="block">Nama<input name="name" value="{{ old('name', $member->name) }}" required class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <label class="block">Email<input name="email" type="email" value="{{ old('email', $member->email) }}" required class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <div class="flex flex-wrap items-center gap-2">
        @if ($member->hasVerifiedEmail())
            <span class="dt-badge dt-badge-ok">Terverifikasi</span>
            <span class="text-ink-400 text-xs">{{ $member->email_verified_at?->format('d M Y H:i') }}</span>
        @else
            <span class="dt-badge dt-badge-warn">Belum verifikasi</span>
            <button form="send-verify-email" class="dt-btn">Kirim ulang email verifikasi</button>
        @endif
    </div>
    <label class="block">Nomor HP<input name="phone" value="{{ old('phone', $member->phone) }}" placeholder="08…" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <label class="block">Role
        <select name="role" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
            @foreach ($member->roles as $role)
                @if (! $assignable->has($role->name))
                    <option value="{{ $role->name }}" selected>{{ \App\Support\GobioRoles::label($role->name) }}</option>
                @endif
            @endforeach
            @foreach ($assignable as $role => $label)
                <option value="{{ $role }}" @selected($member->hasRole($role))>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="block">Kata sandi baru <span class="text-ink-400 font-normal">(kosongkan jika tidak diubah)</span><input name="password" type="password" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <label class="block">Ulangi kata sandi<input name="password_confirmation" type="password" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_suspended" value="1" @checked(old('is_suspended', $member->is_suspended))> Tangguhkan akun</label>
    @if ($member->hasRole(\App\Support\GobioRoles::UMUM))
        <p class="text-xs text-ink-400">Jenis: {{ $member->isWriter() ? 'Penulis' : 'Pembaca' }}{{ $member->authorProfile?->pen_name ? ' · '.$member->authorProfile->pen_name : '' }}</p>
    @endif
    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
</form>
@if (! $member->hasVerifiedEmail())
    <form id="send-verify-email" method="POST" action="{{ route('console.members.verify.send', $member) }}" class="hidden">@csrf</form>
@endif
@endsection
