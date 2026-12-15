@extends('layouts.studio')
@section('content')
<div class="flex items-center justify-between"><h1 class="font-display text-2xl font-semibold">Kanal Saya</h1></div>
<form method="POST" action="{{ route('studio.channels.store') }}" class="bg-white rounded-xl border border-ink-100 p-5 mt-5 grid md:grid-cols-4 gap-3 text-sm">
    @csrf
    <input name="name" placeholder="Nama kanal" class="border border-ink-100 rounded-lg px-3 py-2" required>
    <input name="bio" placeholder="Bio singkat" class="border border-ink-100 rounded-lg px-3 py-2">
    <input name="color" type="color" value="#8A5A2B" class="h-10 border border-ink-100 rounded-lg">
    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Kanal baru</button>
</form>
<div class="grid sm:grid-cols-2 gap-4 mt-5">
    @foreach ($channels as $channel)
        <form method="POST" action="{{ route('studio.channels.update', $channel) }}" class="bg-white rounded-xl border border-ink-100 p-5 text-sm space-y-3">
            @csrf @method('PUT')
            <div class="h-16 rounded-lg" style="background:linear-gradient(120deg,{{ $channel->color }},#111827)"></div>
            <input name="name" value="{{ $channel->name }}" class="w-full border border-ink-100 rounded-lg px-3 py-2">
            <textarea name="bio" rows="2" class="w-full border border-ink-100 rounded-lg px-3 py-2">{{ $channel->bio }}</textarea>
            <input name="color" value="{{ $channel->color }}" class="w-full border border-ink-100 rounded-lg px-3 py-2">
            @if ($channel->status === 'suspended')
                <p class="text-xs text-red-600">Kanal ditangguhkan admin. Status ini tidak bisa diubah dari studio.</p>
                <input type="hidden" name="status" value="draft">
            @else
                <select name="status" class="w-full border border-ink-100 rounded-lg px-3 py-2">
                    <option value="draft" @selected($channel->status === 'draft')>Draf</option>
                    <option value="published" @selected($channel->status === 'published')>Terbit</option>
                </select>
            @endif
            <div class="text-xs text-ink-400">{{ $channel->stories_count }} serial</div>
            <button class="border border-ink-200 rounded-lg px-3 py-1.5 text-xs font-semibold">Simpan</button>
            @if ($channel->status === 'published')
                <a href="{{ route('channels.show', $channel) }}" class="text-xs font-semibold text-gold-600 ml-2">Lihat publik</a>
            @endif
        </form>
    @endforeach
</div>
@include('partials.pager', ['paginator' => $channels])
@endsection
