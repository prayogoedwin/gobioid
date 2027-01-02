@extends('layouts.public')
@section('meta')
    @include('partials.share-meta', ['shareTitle' => $story->title, 'shareUrl' => route('stories.show', $story)])
@endsection
@section('content')
<main class="max-w-6xl mx-auto px-4 py-8 pb-24">
    <div class="grid md:grid-cols-[240px_1fr] gap-8">
        <x-story-cover :story="$story" :author="$story->channel->authorName()" class="w-48 md:w-full aspect-[2/3] rounded-lg shadow-xl mx-auto">
            @if ($story->usesImageCover())
                <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
            @endif
        </x-story-cover>
        <div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="bg-ink-50 px-2 py-1 rounded">{{ $story->category?->name }}</span>
                @if ($story->price === 0)
                    <span class="bg-green-50 text-green-700 px-2 py-1 rounded font-semibold">GRATIS</span>
                @else
                    <span class="bg-gold-50 text-gold-700 px-2 py-1 rounded font-semibold">PREMIUM</span>
                @endif
                @if ($owned)<span class="bg-green-50 text-green-700 px-2 py-1 rounded font-semibold">SUDAH DIBELI</span>@endif
                @if ($subscribed)<span class="bg-green-50 text-green-700 px-2 py-1 rounded font-semibold">VIA LANGGANAN</span>@endif
            </div>
            <h1 class="font-display text-4xl font-semibold mt-3">{{ $story->title }}</h1>
            <p class="text-sm text-ink-500 mt-1">oleh <a href="{{ route('channels.show', $story->channel) }}" class="font-semibold text-ink-800 underline decoration-gold-300">{{ $story->channel->authorName() }}</a></p>
            <p class="text-ink-600 mt-4 leading-relaxed max-w-2xl">{{ $story->synopsis }}</p>
            <div class="flex gap-6 mt-4 text-sm text-ink-500">
                <span><b class="text-ink-800">{{ $story->episodes->count() }}</b> episode</span>
                <span><b class="text-ink-800">{{ $story->episodes->filter(fn ($episode) => $episode->isFree($story))->count() }}</b> gratis</span>
                <span><b class="text-ink-800">{{ number_format($story->reads_count, 0, ',', '.') }}</b> pembaca</span>
            </div>
            <div class="flex flex-wrap gap-3 mt-5">
                @if ($story->episodes->first())
                    <a href="{{ route('stories.read', [$story, $progress ?: $story->episodes->first()->number]) }}" class="bg-ink-900 text-white px-5 py-2.5 rounded-full text-sm font-semibold">{{ $progress ? 'Lanjutkan Ep. '.$progress : 'Baca Episode 1' }}</a>
                @endif
                @auth
                    <form method="POST" action="{{ route('stories.bookmark', $story) }}">@csrf<button class="border border-ink-200 px-4 py-2.5 rounded-full text-sm font-semibold">{{ $bookmarked ? 'Tersimpan' : 'Simpan' }}</button></form>
                @endauth
                @include('partials.story-actions', ['shareTitle' => $story->title, 'shareUrl' => route('stories.show', $story)])
            </div>
            @if ($story->price > 0 && ! $owned && ! $subscribed)
                <div class="grid sm:grid-cols-2 gap-3 mt-6 max-w-2xl">
                    <div class="bg-white rounded-xl border border-ink-100 p-4">
                        <div class="text-xs text-ink-400 font-semibold">LANGGANAN PENULIS</div>
                        <div class="font-display text-2xl font-semibold mt-1">@rp(\App\Support\SiteConfig::subscriptionPrice())</div>
                        <div class="text-xs text-ink-500">{{ \App\Support\SiteConfig::subscriptionDays() }} hari · semua tulisan {{ $story->channel->authorName() }}, termasuk serial premium</div>
                        <a href="{{ auth()->check() ? route('checkout.channel', $story->channel) : route('login') }}" class="mt-3 block text-center bg-gold-400 text-ink-900 rounded-lg py-2 text-sm font-semibold">Berlangganan</a>
                    </div>
                    <div class="bg-white rounded-xl border border-ink-100 p-4">
                        <div class="text-xs text-ink-400 font-semibold">BELI SERIAL INI</div>
                        <div class="font-display text-2xl font-semibold mt-1">@rp($story->price)</div>
                        <div class="text-xs text-ink-500">Akses permanen</div>
                        <a href="{{ auth()->check() ? route('checkout.story', $story) : route('login') }}" class="mt-3 block text-center bg-ink-900 text-white rounded-lg py-2 text-sm font-semibold">Beli Serial</a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <h2 class="font-display text-2xl font-semibold mt-12 mb-3">Daftar Episode</h2>
    <div class="bg-white rounded-xl border border-ink-100 divide-y divide-ink-50">
        @foreach ($story->episodes as $episode)
            <a href="{{ route('stories.read', [$story, $episode->number]) }}" class="flex items-center gap-4 px-5 py-4 hover:bg-paper">
                <span class="font-display text-xl text-ink-300 w-8">{{ str_pad((string) $episode->number, 2, '0', STR_PAD_LEFT) }}</span>
                <div class="flex-1">
                    <div class="font-medium">{{ $episode->title }}</div>
                    <div class="text-xs text-ink-400">{{ $episode->readingMinutes() }} menit baca</div>
                </div>
                @if ($progress === $episode->number)<span class="text-[11px] text-gold-600 font-semibold">TERAKHIR DIBACA</span>@endif
                @if ($episode->isFree($story))
                    <span class="text-[11px] font-semibold text-green-700 bg-green-50 px-2 py-0.5 rounded">GRATIS</span>
                @else
                    <span class="text-[11px] font-semibold text-gold-600">TERKUNCI</span>
                @endif
            </a>
        @endforeach
    </div>
</main>
@endsection
