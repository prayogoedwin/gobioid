@extends('layouts.public')
@php
    $shareTitle = $story->title.' · Episode '.$episode->number.': '.$episode->title;
    $shareUrl = route('stories.read', [$story, $episode->number]);
@endphp
@section('meta')
    @include('partials.share-meta', ['shareTitle' => $shareTitle, 'shareUrl' => $shareUrl])
@endsection
@section('content')
<main class="bg-[#FFFDF8] min-h-screen pb-24">
    <div class="border-b border-ink-100 bg-white/80 sticky top-16 z-30">
        <div class="max-w-3xl mx-auto px-4 h-12 flex items-center gap-3 text-sm">
            <a href="{{ route('stories.show', $story) }}" class="text-ink-500">{{ $story->title }}</a>
            <span class="mx-auto font-medium">Episode {{ $episode->number }} / {{ $total }}</span>
        </div>
        <div class="h-0.5 bg-ink-50"><div class="h-full bg-gold-400" style="width:{{ $total ? ($episode->number / $total * 100) : 0 }}%"></div></div>
    </div>
    <article class="max-w-2xl mx-auto px-5 py-12">
        <p class="text-xs tracking-[.2em] text-gold-600 font-semibold">EPISODE {{ $episode->number }}</p>
        <h1 class="font-display text-3xl md:text-4xl font-semibold mt-2">{{ $episode->title }}</h1>
        <p class="text-sm text-ink-400 mt-2">
            {{ $story->channel->authorName() }} · {{ $episode->readingMinutes() }} menit baca
            @if ($episode->editor)
                · Editor {{ $episode->editor->name }}
            @endif
        </p>
        @if ($unlocked)
            <div class="episode-body font-read text-ink-800 leading-[1.85] mt-8 text-[19px]">{!! \App\Support\EpisodeHtml::render($body) !!}</div>
        @else
            <div class="font-read text-ink-800 leading-[1.85] mt-8 fade-lock max-h-64 overflow-hidden text-[19px]">{!! nl2br(e($episode->teaser()), false) !!}</div>
            <div class="mt-2 bg-white border border-gold-200 rounded-2xl p-6 text-center shadow-sm">
                <h2 class="font-display text-2xl font-semibold mt-1">Episode premium</h2>
                <p class="text-sm text-ink-500 mt-1">Lanjutkan membaca dengan berlangganan penulis ini atau membeli serial ini.</p>
                @guest
                    <a href="{{ route('login') }}" class="inline-block mt-4 bg-ink-900 text-white px-5 py-2.5 rounded-full text-sm font-semibold">Masuk untuk melanjutkan</a>
                @else
                    <div class="grid sm:grid-cols-2 gap-3 mt-5 text-left">
                        <a href="{{ route('checkout.channel', $story->channel) }}" class="border border-ink-100 rounded-xl p-4 hover:border-gold-400"><div class="text-xs text-ink-400 font-semibold">LANGGANAN PENULIS</div><div class="font-display text-xl font-semibold">@rp(\App\Support\SiteConfig::subscriptionPrice())</div></a>
                        <a href="{{ route('checkout.story', $story) }}" class="border border-ink-100 rounded-xl p-4 hover:border-gold-400"><div class="text-xs text-ink-400 font-semibold">BELI SERIAL</div><div class="font-display text-xl font-semibold">@rp($story->price)</div></a>
                    </div>
                    <p class="text-xs text-ink-400 mt-3">Saldo Anda: @rp(auth()->user()->balance())</p>
                @endguest
            </div>
        @endif
        <div class="flex justify-center mt-12">
            @include('partials.story-actions', ['shareTitle' => $shareTitle, 'shareUrl' => $shareUrl])
        </div>
        <div class="flex justify-between mt-8 pt-6 border-t border-ink-100 text-sm font-semibold">
            @if ($episode->number > 1)
                <a href="{{ route('stories.read', [$story, $episode->number - 1]) }}">Sebelumnya</a>
            @else
                <span></span>
            @endif
            @if ($episode->number < $total)
                <a href="{{ route('stories.read', [$story, $episode->number + 1]) }}">Berikutnya</a>
            @endif
        </div>
    </article>
</main>
@endsection
