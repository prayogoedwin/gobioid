@extends('layouts.public')
@section('content')
<main class="max-w-7xl mx-auto px-4 py-8 pb-24">
    <h1 class="font-display text-3xl font-semibold">Jelajah Cerita</h1>
    <form id="kategori" method="GET" action="{{ route('explore', absolute: false) }}" class="mt-5 grid md:grid-cols-[1fr_auto_auto] gap-3">
        <input name="q" value="{{ $search }}" placeholder="Cari judul, penulis, kata kunci…" class="bg-white border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
        <select name="kategori" class="bg-white border border-ink-100 rounded-lg px-3 py-2.5 text-sm">
            <option value="">Semua kategori</option>
            @foreach ($categories as $item)
                <option value="{{ $item->slug }}" @selected($category === $item->slug)>{{ $item->name }}</option>
            @endforeach
        </select>
        <select name="akses" class="bg-white border border-ink-100 rounded-lg px-3 py-2.5 text-sm">
            <option value="">Semua akses</option>
            <option value="gratis" @selected($access === 'gratis')>Gratis</option>
            <option value="premium" @selected($access === 'premium')>Premium</option>
        </select>
        <button type="submit" class="md:col-span-3 justify-self-start bg-ink-900 text-white rounded-lg px-4 py-2 text-sm font-semibold">Terapkan</button>
    </form>
    <p class="text-sm text-ink-400 mt-4">{{ $stories->total() }} serial ditemukan</p>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5 mt-4">
        @forelse ($stories as $story)
            @include('partials.story-card', ['story' => $story])
        @empty
            <p class="col-span-full text-sm text-ink-400">Belum ada serial yang cocok. Coba kata kunci atau kategori lain.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $stories->links() }}</div>
</main>
@endsection
