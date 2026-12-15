@extends('layouts.console')
@section('content')
<a href="{{ route('permissions.index') }}" class="text-sm text-ink-400 hover:text-ink-800">← Permission</a>
<h1 class="font-display text-2xl font-semibold mt-2">Tambah permission</h1>
<form method="POST" action="{{ route('permissions.store') }}" class="bg-white rounded-2xl border border-ink-100 p-6 mt-5 max-w-xl space-y-4 text-sm">
    @csrf
    <label class="block">Nama
        <input name="name" value="{{ old('name') }}" required class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2" placeholder="contoh: manage-komentar">
        <p class="mt-1 text-xs text-ink-400">Gunakan huruf kecil dan tanda hubung, misalnya view-roles.</p>
        @error('name')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
    </label>
    <div class="flex gap-2">
        <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
        <a href="{{ route('permissions.index') }}" class="border border-ink-100 rounded-lg px-4 py-2">Batal</a>
    </div>
</form>
@endsection
