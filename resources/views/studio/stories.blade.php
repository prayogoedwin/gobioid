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
<div class="bg-white rounded-xl border border-ink-100 mt-5 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-xs text-ink-400 bg-paper"><tr><th class="text-left px-4 py-2">Serial</th><th class="text-left px-4 py-2">Kategori</th><th class="text-center px-4 py-2">Episode</th><th class="text-right px-4 py-2">Harga</th><th class="text-left px-4 py-2">Status</th></tr></thead>
        <tbody>
            @forelse ($stories as $story)
                <tr class="border-t border-ink-50">
                    <td class="px-4 py-3 font-semibold">{{ $story->title }}</td>
                    <td class="px-4 py-3">{{ $story->category?->name }}</td>
                    <td class="px-4 py-3 text-center">{{ $story->episodes_count }}</td>
                    <td class="px-4 py-3 text-right">{{ $story->price ? \App\Support\Money::rp($story->price) : 'Gratis' }}</td>
                    <td class="px-4 py-3">{{ $story->status === 'published' ? 'Terbit' : 'Draf' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-ink-400">Belum ada serial.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('partials.pager', ['paginator' => $stories])
@endsection
