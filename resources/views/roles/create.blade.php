@extends('layouts.console')
@section('content')
<a href="{{ route('roles.index') }}" class="text-sm text-ink-400 hover:text-ink-800">← Role</a>
<h1 class="font-display text-2xl font-semibold mt-2">Tambah role</h1>
<form method="POST" action="{{ route('roles.store') }}" class="bg-white rounded-2xl border border-ink-100 p-6 mt-5 max-w-3xl space-y-4 text-sm">
    @csrf
    <label class="block">Nama
        <input name="name" value="{{ old('name') }}" required class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2" placeholder="contoh: editor-senior">
        @error('name')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
    </label>
    @include('partials.permission-groups', ['groupedPermissions' => $groupedPermissions, 'selectedIds' => old('permissions', [])])
    <div class="flex gap-2">
        <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
        <a href="{{ route('roles.index') }}" class="border border-ink-100 rounded-lg px-4 py-2">Batal</a>
    </div>
</form>
@endsection
