@extends('layouts.console')
@section('content')
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @if ($canUsers)
        <a href="{{ route('console.members') }}" class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Pengguna</div><div class="font-display text-2xl font-semibold mt-1">{{ number_format($users) }}</div><div class="text-[11px] text-ink-400 mt-1">{{ number_format($readers) }} pembaca · {{ number_format($writers) }} penulis</div></a>
    @else
        <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Pengguna</div><div class="font-display text-2xl font-semibold mt-1">{{ number_format($users) }}</div></div>
    @endif
    <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Serial terbit</div><div class="font-display text-2xl font-semibold mt-1">{{ number_format($stories) }}</div></div>
    @if ($canEditorial)
        <a href="{{ route('console.editorial') }}" class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Naskah menunggu</div><div class="font-display text-2xl font-semibold mt-1">{{ number_format($submitted) }}</div></a>
    @endif
    @if ($canFinance)
        <a href="{{ route('console.payouts', ['status' => 'requested']) }}" class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Pencairan menunggu</div><div class="font-display text-2xl font-semibold mt-1">{{ number_format($requestedPayouts) }}</div><div class="text-[11px] text-ink-400 mt-1">{{ number_format($pendingPayments) }} pembayaran pending</div></a>
    @endif
</div>
@if ($canEditorial)
    <div class="bg-white rounded-xl border border-ink-100 p-5 mt-5">
        <div class="flex items-center justify-between mb-3">
            <div class="font-semibold text-sm">Naskah menunggu review</div>
            <a href="{{ route('console.editorial') }}" class="text-xs font-semibold text-gold-600">Lihat semua</a>
        </div>
        @forelse ($queue as $episode)
            <div class="flex justify-between py-2 border-t border-ink-50 text-sm">
                <div><b>{{ $episode->story?->title }} · Ep. {{ $episode->number }}</b><div class="text-xs text-ink-400">{{ $episode->story?->channel?->authorName() }}</div></div>
                <a href="{{ route('console.editorial', ['episode' => $episode->id]) }}" class="text-xs font-semibold text-gold-600">Review</a>
            </div>
        @empty
            <p class="text-sm text-ink-400">Antrean kosong.</p>
        @endforelse
    </div>
@endif
@endsection
