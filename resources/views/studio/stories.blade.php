@extends('layouts.studio')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="font-display text-2xl font-semibold">Serial</h1>
    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ $search }}" placeholder="Cari judul" class="border border-ink-100 rounded-lg px-3 py-2 text-sm bg-white">
        <button class="bg-ink-900 text-white rounded-lg px-4 text-sm font-semibold">Cari</button>
    </form>
</div>
@if ($channels->isEmpty())
    <p class="text-sm text-ink-500 mt-4">Buat kanal terlebih dahulu.</p>
@else
<form method="POST" action="{{ route('studio.stories.store') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-ink-100 p-5 mt-5 grid md:grid-cols-2 gap-3 text-sm">
    @csrf
    <input name="title" placeholder="Judul serial" class="border border-ink-100 rounded-lg px-3 py-2" required>
    <textarea name="synopsis" placeholder="Sinopsis" rows="3" class="md:col-span-2 border border-ink-100 rounded-lg px-3 py-2" required></textarea>
    <select name="channel_id" class="border border-ink-100 rounded-lg px-3 py-2">@foreach ($channels as $channel)<option value="{{ $channel->id }}">{{ $channel->name }}</option>@endforeach</select>
    <select name="category_id" class="border border-ink-100 rounded-lg px-3 py-2">@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
    <select name="price" class="border border-ink-100 rounded-lg px-3 py-2"><option value="0">Gratis</option>@foreach ($prices as $price)<option value="{{ $price }}">@rp($price)</option>@endforeach</select>
    <input name="free_episode_count" type="number" min="0" value="1" class="border border-ink-100 rounded-lg px-3 py-2" placeholder="Episode gratis">
    @include('partials.cover-fields')
    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan draf</button>
</form>
@endif
<div class="space-y-4 mt-5">
    @forelse ($stories as $story)
        <form method="POST" action="{{ route('studio.stories.update', $story) }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-ink-100 p-5 grid md:grid-cols-2 gap-3 text-sm">
            @csrf @method('PUT')
            <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="font-semibold">{{ $story->title }}</div>
                    <div class="text-xs text-ink-400">{{ $story->episodes_count }} episode · {{ $story->status === 'published' ? 'Terbit' : 'Draf' }}</div>
                </div>
                <select name="status" class="border border-ink-100 rounded-lg px-3 py-2">
                    <option value="draft" @selected($story->status === 'draft')>Draf</option>
                    <option value="published" @selected($story->status === 'published')>Terbit</option>
                </select>
            </div>
            <input name="title" value="{{ $story->title }}" class="border border-ink-100 rounded-lg px-3 py-2" required>
            <textarea name="synopsis" rows="3" class="md:col-span-2 border border-ink-100 rounded-lg px-3 py-2" required>{{ $story->synopsis }}</textarea>
            <select name="channel_id" class="border border-ink-100 rounded-lg px-3 py-2">@foreach ($channels as $channel)<option value="{{ $channel->id }}" @selected($story->channel_id === $channel->id)>{{ $channel->name }}</option>@endforeach</select>
            <select name="category_id" class="border border-ink-100 rounded-lg px-3 py-2">@foreach ($categories as $category)<option value="{{ $category->id }}" @selected($story->category_id === $category->id)>{{ $category->name }}</option>@endforeach</select>
            <select name="price" class="border border-ink-100 rounded-lg px-3 py-2"><option value="0" @selected($story->price === 0)>Gratis</option>@foreach ($prices as $price)<option value="{{ $price }}" @selected($story->price === $price)>@rp($price)</option>@endforeach</select>
            <input name="free_episode_count" type="number" min="0" value="{{ $story->free_episode_count }}" class="border border-ink-100 rounded-lg px-3 py-2" placeholder="Episode gratis">
            @include('partials.cover-fields', ['story' => $story])
            <div class="md:col-span-2 flex items-center justify-between gap-3">
                <p class="text-xs text-ink-400">Serial tampil di beranda jika status Terbit dan kanal juga terbit. Menerbitkan serial akan menerbitkan kanal draf.</p>
                <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
            </div>
        </form>
    @empty
        <div class="bg-white rounded-xl border border-ink-100 px-4 py-8 text-center text-ink-400 text-sm">Belum ada serial.</div>
    @endforelse
</div>
@include('partials.pager', ['paginator' => $stories])
@endsection
