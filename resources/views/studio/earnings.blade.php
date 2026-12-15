@extends('layouts.studio')
@section('content')
<h1 class="font-display text-2xl font-semibold">Pendapatan</h1>
<div class="grid sm:grid-cols-3 gap-4 mt-5">
    <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Masih ditahan</div><div class="font-display text-2xl font-semibold">@rp($pending)</div></div>
    <div class="bg-ink-900 text-white rounded-xl p-5"><div class="text-xs text-ink-300">Siap dicairkan</div><div class="font-display text-2xl font-semibold">@rp($available)</div></div>
    <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Sudah dibayar</div><div class="font-display text-2xl font-semibold">@rp($paid)</div></div>
</div>
<form method="POST" action="{{ route('studio.payouts.store') }}" class="bg-white rounded-xl border border-ink-100 p-5 mt-5 text-sm max-w-md space-y-3">
    @csrf
    <label class="block">Nominal pencairan<input type="number" name="amount" min="{{ $minPayout }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <div class="bg-paper rounded-lg p-3 text-xs">Ke rekening: {{ $profile?->maskedAccount() }}</div>
    <p class="text-[11px] text-ink-400">Minimum @rp($minPayout). Transfer diproses oleh admin.</p>
    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Ajukan pencairan</button>
</form>
<div class="bg-white rounded-xl border border-ink-100 mt-5 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-xs text-ink-400 bg-paper"><tr><th class="text-left px-4 py-2">Item</th><th class="text-right px-4 py-2">Nilai</th><th class="text-right px-4 py-2">Bagian Anda</th><th class="text-left px-4 py-2">Status</th></tr></thead>
        <tbody>
            @forelse ($shares as $share)
                <tr class="border-t border-ink-50">
                    <td class="px-4 py-2.5">{{ $share->description }}</td>
                    <td class="px-4 py-2.5 text-right">@rp($share->gross)</td>
                    <td class="px-4 py-2.5 text-right font-semibold">@rp($share->author_amount)</td>
                    <td class="px-4 py-2.5">{{ $share->payout_id ? 'Dalam pencairan' : ($share->available_at->isFuture() ? 'Ditahan' : 'Tersedia') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-ink-400">Belum ada pendapatan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('partials.pager', ['paginator' => $shares])
@endsection
