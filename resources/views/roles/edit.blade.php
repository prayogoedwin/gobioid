@extends('layouts.console')
@section('content')
<a href="{{ route('roles.index') }}" class="text-sm text-ink-400 hover:text-ink-800">← Role</a>
<h1 class="font-display text-2xl font-semibold mt-2">Edit role</h1>
<form method="POST" action="{{ route('roles.update', $role) }}" class="bg-white rounded-2xl border border-ink-100 p-6 mt-5 max-w-3xl space-y-4 text-sm">
    @csrf @method('PUT')
    <label class="block">Nama
        <input name="name" value="{{ old('name', $role->name) }}" required @disabled($role->name === \App\Support\GobioRoles::SUPER_ADMIN) class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        @if ($role->name === \App\Support\GobioRoles::SUPER_ADMIN)
            <input type="hidden" name="name" value="{{ \App\Support\GobioRoles::SUPER_ADMIN }}">
            <p class="mt-1 text-xs text-ink-400">Nama Super Admin tidak dapat diubah.</p>
        @endif
        @error('name')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
    </label>
    @include('partials.permission-groups', ['groupedPermissions' => $groupedPermissions, 'selectedIds' => old('permissions', $role->permissions->pluck('id'))])
    <div class="flex gap-2">
        <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
        <a href="{{ route('roles.index') }}" class="border border-ink-100 rounded-lg px-4 py-2">Batal</a>
    </div>
</form>
@endsection
