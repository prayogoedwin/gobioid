@extends('layouts.public')
@section('content')
<main class="pb-24">
    <div class="h-40 md:h-52" style="background:linear-gradient(120deg,{{ $channel->color }},#111827)"></div>
    <div class="max-w-6xl mx-auto px-4 -mt-14">
        <div class="bg-white rounded-2xl border border-ink-100 p-6 md:flex gap-6 items-start">
            <div class="w-24 h-24 rounded-full border-4 border-white grid place-items-center text-white text-2xl font-semibold shrink-0" style="background:{{ $channel->color }}">{{ \Illuminate\Support\Str::substr($channel->authorName(), 0, 1) }}</div>
            <div class="flex-1">
                <p class="text-xs text-gold-600 font-semibold tracking-wider">KANAL</p>
                <h1 class="font-display text-3xl font-semibold">{{ $channel->name }}</h1>
                <p class="text-sm text-ink-500">oleh <b>{{ $channel->authorName() }}</b> · {{ $channel->subscribers_count }} pelanggan</p>
                <p class="text-ink-600 mt-3 max-w-2xl leading-relaxed">{{ $channel->bio }}</p>
            </div>
            <div class="mt-4 md:mt-0 md:w-64 bg-paper rounded-xl p-4 border border-ink-100">
                @if ($subscribed && $subscription)
                    <div class="text-green-700 font-semibold text-sm">Berlangganan aktif</div>
                    <p class="text-xs text-ink-500 mt-1">Berlaku sampai {{ $subscription->ends_at->translatedFormat('d M Y') }}</p>
                @else
                    <div class="text-sm text-ink-500">Langganan kanal</div>
                    <div class="font-display text-2xl font-semibold">@rp(\App\Support\SiteConfig::subscriptionPrice())</div>
                    <div class="text-xs text-ink-400">per {{ \App\Support\SiteConfig::subscriptionDays() }} hari · semua serial premium di kanal ini</div>
                @endif
                @auth
                    <a href="{{ route('checkout.channel', $channel) }}" class="mt-3 block text-center w-full bg-gold-400 text-ink-900 rounded-lg py-2 text-sm font-semibold">{{ $subscribed ? 'Perpanjang' : 'Berlangganan' }}</a>
                @else
                    <a href="{{ route('login') }}" class="mt-3 block text-center w-full bg-gold-400 text-ink-900 rounded-lg py-2 text-sm font-semibold">Masuk untuk berlangganan</a>
                @endauth
            </div>
        </div>
        <h2 class="font-display text-2xl font-semibold mt-10 mb-4">Serial di kanal ini</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5">
            @foreach ($stories as $story)
                @include('partials.story-card', ['story' => $story])
            @endforeach
        </div>
    </div>
</main>
@endsection
