@extends('layouts.studio')
@section('content')
<h1 class="font-display text-2xl font-semibold">Kanal Saya</h1>
<p class="text-sm text-ink-500 mt-1">Setiap penulis memiliki satu kanal. Pembaca yang berlangganan bisa membaca semua tulisan Anda.</p>
@if (! $primary)
    <form method="POST" action="{{ route('studio.channels.store') }}" class="bg-white rounded-xl border border-ink-100 p-5 mt-5 grid md:grid-cols-4 gap-3 text-sm">
        @csrf
        <input name="name" value="{{ old('name') }}" placeholder="Nama kanal" class="border border-ink-100 rounded-lg px-3 py-2" required>
        <input name="bio" value="{{ old('bio') }}" placeholder="Bio singkat" class="border border-ink-100 rounded-lg px-3 py-2">
        <input name="color" type="color" value="#8A5A2B" class="h-10 border border-ink-100 rounded-lg">
        <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Buat kanal</button>
    </form>
@else
    <form method="POST" action="{{ route('studio.channels.update', $primary) }}" class="bg-white rounded-xl border border-ink-100 p-5 mt-5 text-sm space-y-3 max-w-2xl">
        @csrf @method('PUT')
        <div class="h-16 rounded-lg" style="background:linear-gradient(120deg,{{ $primary->color }},#111827)"></div>
        <input name="name" value="{{ $primary->name }}" class="w-full border border-ink-100 rounded-lg px-3 py-2">
        <textarea name="bio" rows="2" class="w-full border border-ink-100 rounded-lg px-3 py-2">{{ $primary->bio }}</textarea>
        <input name="color" value="{{ $primary->color }}" class="w-full border border-ink-100 rounded-lg px-3 py-2">
        @if ($primary->status === 'suspended')
            <p class="text-xs text-red-600">Kanal ditangguhkan admin. Status ini tidak bisa diubah dari studio.</p>
            <input type="hidden" name="status" value="draft">
        @else
            <select name="status" class="w-full border border-ink-100 rounded-lg px-3 py-2">
                <option value="draft" @selected($primary->status === 'draft')>Draf</option>
                <option value="published" @selected($primary->status === 'published')>Terbit</option>
            </select>
        @endif
        <div class="text-xs text-ink-400">{{ $primary->stories_count }} serial</div>
        <button class="border border-ink-200 rounded-lg px-3 py-1.5 text-xs font-semibold">Simpan</button>
        @if ($primary->status === 'published')
            <a href="{{ route('channels.show', $primary) }}" class="text-xs font-semibold text-gold-600 ml-2">Lihat publik</a>
        @endif
    </form>
@endif
@if ($limited->isNotEmpty())
    <h2 class="font-semibold mt-8">Kanal lama (dibatasi)</h2>
    <p class="text-sm text-ink-500 mt-1">Kanal ini tetap disimpan, tetapi tidak bisa diubah atau diisi serial baru. Serial di dalamnya tampil di halaman kanal utama selama masih terbit.</p>
    <div class="grid sm:grid-cols-2 gap-4 mt-4 max-w-2xl">
        @foreach ($limited as $channel)
            <div class="bg-white rounded-xl border border-ink-100 p-4 text-sm">
                <div class="font-semibold">{{ $channel->name }}</div>
                <div class="text-xs text-ink-400 mt-1">{{ $channel->stories_count }} serial · {{ ['draft' => 'Draf', 'published' => 'Terbit', 'suspended' => 'Ditangguhkan'][$channel->status] ?? $channel->status }}</div>
            </div>
        @endforeach
    </div>
@endif
@endsection
