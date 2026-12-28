@extends('layouts.public')
@section('content')
<main class="max-w-md mx-auto px-4 py-12 pb-24">
    <div class="bg-white rounded-2xl border border-ink-100 p-6">
        <h1 class="font-display text-2xl font-semibold">{{ $type === 'channel' ? 'Langganan penulis' : 'Beli serial' }}</h1>
        <p class="text-sm text-ink-500 mt-1">
            @if ($type === 'channel')
                Semua tulisan {{ $channel->authorName() }} · {{ \App\Support\SiteConfig::subscriptionDays() }} hari
            @else
                “{{ $story->title }}” · akses permanen
            @endif
        </p>
        @if ($already)
            <div class="mt-4 bg-green-50 text-green-800 text-sm rounded-lg p-3">Anda sudah memiliki akses ini. Saldo tidak akan dipotong.</div>
        @endif
        <div class="bg-paper rounded-xl p-4 mt-4 text-sm space-y-1.5">
            <div class="flex justify-between"><span class="text-ink-500">Harga</span><b>@rp($price)</b></div>
            <div class="flex justify-between"><span class="text-ink-500">Saldo Anda</span><span>@rp($balance)</span></div>
            <div class="flex justify-between border-t border-ink-100 pt-1.5"><span class="text-ink-500">Saldo setelah</span><b class="{{ $balance < $price ? 'text-red-600' : '' }}">@rp($balance - $price)</b></div>
        </div>
        @if (! $already && $balance < $price)
            <p class="text-sm text-red-600 mt-4">Saldo tidak cukup. Isi saldo lewat Mayar terlebih dahulu.</p>
            <a href="{{ route('wallet.index') }}" class="mt-3 block text-center bg-ink-900 text-white rounded-lg py-2.5 text-sm font-semibold">Ke halaman saldo</a>
        @elseif (! $already)
            <form method="POST" action="{{ $type === 'channel' ? route('checkout.channel.store', $channel) : route('checkout.story.store', $story) }}">
                @csrf
                <button class="mt-5 w-full bg-gold-400 text-ink-900 rounded-lg py-2.5 text-sm font-semibold">Konfirmasi & bayar dengan saldo</button>
            </form>
        @endif
    </div>
</main>
@endsection
