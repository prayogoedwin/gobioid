@extends('layouts.public')

@section('content')
<main>
    <section class="max-w-7xl mx-auto px-4 pt-10 pb-8 grid lg:grid-cols-5 gap-8 items-center">
        <div class="lg:col-span-2">
            <p class="text-xs font-semibold tracking-[.2em] text-gold-600 mb-3">PRESTASI · TELADAN · MOTIVASI</p>
            <h1 class="font-display text-4xl md:text-5xl font-semibold leading-[1.1] text-ink-900">Kisah nyata, ditulis berseri. Dibaca bab demi bab.</h1>
            <p class="mt-4 text-ink-500 leading-relaxed">Biografi, memoar, dan perjalanan hidup dari penulis nonfiksi. Baca episode gratis, berlangganan kanal, atau miliki serial selamanya.</p>
            <div class="mt-6 flex gap-3">
                <a href="{{ route('explore', absolute: false) }}" class="bg-ink-900 text-white px-5 py-3 rounded-full text-sm font-semibold">Mulai Menjelajah</a>
                @auth
                    @if (auth()->user()->isWriter())
                        <a href="{{ route('studio.dashboard') }}" class="border border-ink-200 px-5 py-3 rounded-full text-sm font-semibold">Studio Penulis</a>
                    @else
                        <a href="{{ route('studio.dashboard') }}" class="border border-ink-200 px-5 py-3 rounded-full text-sm font-semibold">Daftar jadi penulis</a>
                    @endif
                @else
                    <a href="{{ route('register') }}" class="border border-ink-200 px-5 py-3 rounded-full text-sm font-semibold">Daftar</a>
                @endauth
            </div>
        </div>
        @if ($featured)
            <div class="lg:col-span-3">
                <div class="relative rounded-2xl overflow-hidden bg-ink-900 text-white p-6 md:p-8 grid md:grid-cols-[180px_1fr] gap-6 items-center">
                    <x-story-cover :story="$featured" :author="$featured->channel->authorName()" class="w-40 md:w-full aspect-[2/3] rounded-md shadow-2xl" />
                    <div>
                        <span class="text-[11px] font-semibold bg-gold-400 text-ink-900 px-2 py-0.5 rounded">CERITA PILIHAN</span>
                        <h2 class="font-display text-3xl mt-3">{{ $featured->title }}</h2>
                        <p class="text-ink-200 text-sm mt-3 leading-relaxed">{{ $featured->synopsis }}</p>
                        <a href="{{ route('stories.show', $featured) }}" class="inline-block mt-5 bg-white text-ink-900 px-4 py-2 rounded-full text-sm font-semibold">Baca sekarang</a>
                    </div>
                </div>
            </div>
        @endif
    </section>

    <section id="kategori" class="max-w-7xl mx-auto px-4 py-6">
        <div class="flex gap-2 overflow-x-auto scroll-x">
            @foreach ($categories as $item)
                <a href="{{ route('explore', ['kategori' => $item->slug], false) }}" class="shrink-0 px-4 py-2 rounded-full bg-white border border-ink-100 text-sm hover:border-gold-300">{{ $item->name }}</a>
            @endforeach
        </div>
    </section>

    @foreach (['Terbaru' => $latest, 'Populer Minggu Ini' => $popular] as $heading => $list)
        <section class="max-w-7xl mx-auto px-4 py-6">
            <div class="flex items-end justify-between mb-4">
                <h2 class="font-display text-2xl font-semibold">{{ $heading }}</h2>
                <a href="{{ route('explore', absolute: false) }}" class="text-sm text-gold-600 font-medium">Lihat semua →</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5">
                @forelse ($list as $story)
                    @include('partials.story-card', ['story' => $story])
                @empty
                    <p class="text-sm text-ink-400">Belum ada serial.</p>
                @endforelse
            </div>
        </section>
    @endforeach

    <section class="max-w-7xl mx-auto px-4 py-8 pb-24">
        <h2 class="font-display text-2xl font-semibold mb-4">Penulis Pilihan</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse ($channels as $channel)
                <a href="{{ route('channels.show', $channel) }}" class="bg-white rounded-xl border border-ink-100 p-5 hover:shadow-md transition">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full grid place-items-center text-white font-semibold" style="background:{{ $channel->color }}">{{ \Illuminate\Support\Str::of($channel->authorName())->explode(' ')->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))->take(2)->implode('') }}</div>
                        <div>
                            <div class="font-semibold">{{ $channel->authorName() }}</div>
                            <div class="text-xs text-ink-400">Kanal {{ $channel->name }}</div>
                        </div>
                    </div>
                    <p class="text-sm text-ink-500 mt-3 line-clamp-2">{{ $channel->bio }}</p>
                    <div class="text-xs text-ink-400 mt-3">{{ $channel->subscribers_count }} pelanggan · {{ $channel->published_stories_count }} serial</div>
                </a>
            @empty
                <p class="text-sm text-ink-400">Belum ada penulis yang terbit.</p>
            @endforelse
        </div>
    </section>
</main>
@endsection
