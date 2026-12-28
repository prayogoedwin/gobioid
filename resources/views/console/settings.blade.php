@extends('layouts.console')
@section('content')
<form method="POST" action="{{ route('console.settings.update') }}" class="grid md:grid-cols-2 gap-5 text-sm max-w-4xl">
    @csrf @method('PUT')
    <div class="bg-white rounded-xl border border-ink-100 p-5 space-y-3">
        <div class="font-semibold">Harga & langganan</div>
        <label class="block">Harga langganan penulis<input type="number" name="subscription_price" value="{{ $config['subscription_price'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Periode (hari)<input type="number" name="subscription_days" value="{{ $config['subscription_days'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Pilihan harga serial<input name="story_prices" value="{{ $config['story_prices'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"><span class="text-[11px] text-ink-400">Pisahkan koma. 0 tetap boleh untuk serial gratis.</span></label>
    </div>
    <div class="bg-white rounded-xl border border-ink-100 p-5 space-y-3">
        <div class="font-semibold">Saldo & bagi hasil</div>
        <label class="block">Minimum isi saldo<input type="number" name="min_topup" value="{{ $config['min_topup'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Maksimum isi saldo<input type="number" name="max_topup" value="{{ $config['max_topup'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Pilihan nominal<input name="topup_options" value="{{ $config['topup_options'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Bagian penulis (%)<input type="number" name="author_split_percent" value="{{ $config['author_split_percent'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Minimum pencairan<input type="number" name="min_payout" value="{{ $config['min_payout'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Masa tahan (hari)<input type="number" name="hold_days" value="{{ $config['hold_days'] }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    </div>
    <button class="bg-ink-900 text-white rounded-lg px-5 py-2.5 text-sm font-semibold">Simpan konfigurasi</button>
</form>
@endsection
