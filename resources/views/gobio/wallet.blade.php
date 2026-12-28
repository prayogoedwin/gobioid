@extends('layouts.public')
@section('content')
<main class="max-w-5xl mx-auto px-4 py-8 pb-24">
    <h1 class="font-display text-3xl font-semibold">Wallet</h1>
    <div class="grid md:grid-cols-[1fr_1.3fr] gap-5 mt-6">
        <div class="bg-ink-900 text-white rounded-2xl p-6">
            <div class="text-xs text-ink-300 tracking-wider">SALDO RUPIAH</div>
            <div class="font-display text-4xl font-semibold mt-2">@rp(auth()->user()->balance())</div>
            <p class="text-xs text-ink-300 mt-3">Saldo dipakai untuk langganan penulis dan pembelian serial. Isi saldo lewat Mayar.</p>
        </div>
        <div class="bg-white rounded-2xl border border-ink-100 p-6">
            @if ($mayarReady)
                <h2 class="font-semibold">Isi saldo</h2>
                <p class="text-xs text-ink-400">Anda akan diarahkan ke halaman pembayaran Mayar. Saldo masuk setelah pembayaran terkonfirmasi.</p>
                <div class="mt-4 space-y-3">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach ($options as $option)
                            <form method="POST" action="{{ route('wallet.topup') }}">
                                @csrf
                                <input type="hidden" name="amount" value="{{ $option }}">
                                <input type="hidden" name="phone" value="{{ auth()->user()->phone }}">
                                <button class="w-full border border-ink-100 rounded-lg py-2 text-sm font-semibold hover:border-gold-400">@rp($option)</button>
                            </form>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('wallet.topup') }}" class="space-y-3">
                        @csrf
                        <input type="number" name="amount" min="{{ $minTopup }}" max="{{ $maxTopup }}" placeholder="Nominal lain" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm" required>
                        <input name="phone" value="{{ auth()->user()->phone }}" placeholder="Nomor HP, contoh 081234567890" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm" required>
                        <p class="text-[11px] text-ink-400">Minimum @rp($minTopup). Maksimum @rp($maxTopup).</p>
                        <button class="w-full bg-ink-900 text-white rounded-lg py-2.5 text-sm font-semibold">Bayar dengan Mayar</button>
                    </form>
                </div>
            @else
                <p class="text-sm text-ink-500">Pembayaran belum diaktifkan. Super Admin perlu mengisi pengaturan Mayar.</p>
            @endif
        </div>
    </div>

    <h2 class="font-semibold mt-10 mb-3">Pembayaran Mayar</h2>
    <div class="bg-white rounded-xl border border-ink-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-xs text-ink-400 bg-paper"><tr><th class="text-left px-4 py-2">Tanggal</th><th class="text-right px-4 py-2">Nominal</th><th class="text-left px-4 py-2">Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr class="border-t border-ink-50">
                        <td class="px-4 py-2.5">{{ $payment->created_at->format('d M Y H:i') }}</td>
                        <td class="px-4 py-2.5 text-right">@rp($payment->amount)</td>
                        <td class="px-4 py-2.5">{{ $payment->status }}</td>
                        <td class="px-4 py-2.5 text-right">
                            @if ($payment->status === 'pending')
                                <form method="POST" action="{{ route('wallet.refresh', $payment) }}">@csrf<button class="text-xs font-semibold text-gold-600">Cek status</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-ink-400">Belum ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $payments])

    <h2 class="font-semibold mt-8 mb-3">Mutasi saldo</h2>
    <div class="bg-white rounded-xl border border-ink-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-xs text-ink-400 bg-paper"><tr><th class="text-left px-4 py-2">Tanggal</th><th class="text-left px-4 py-2">Keterangan</th><th class="text-right px-4 py-2">Mutasi</th><th class="text-right px-4 py-2">Saldo</th></tr></thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr class="border-t border-ink-50">
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ $entry->created_at->format('d M Y H:i') }}</td>
                        <td class="px-4 py-2.5">{{ $entry->description }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold {{ $entry->direction === 'credit' ? 'text-green-700' : 'text-red-600' }}">{{ $entry->direction === 'credit' ? '+' : '−' }}@rp($entry->amount)</td>
                        <td class="px-4 py-2.5 text-right">@rp($entry->balance_after)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $entries])
</main>
@endsection
