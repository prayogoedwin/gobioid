@extends('layouts.studio')
@section('content')
<h1 class="font-display text-2xl font-semibold">Ringkasan</h1>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
    @foreach ([['Pembaca', $reads], ['Pelanggan kanal', $subscribers], ['Serial', $stories], ['Siap dicairkan', \App\Support\Money::rp($available)]] as [$label, $value])
        <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">{{ $label }}</div><div class="font-display text-2xl font-semibold mt-1">{{ $value }}</div></div>
    @endforeach
</div>
<div class="bg-white rounded-xl border border-ink-100 p-5 mt-5 text-sm">
    <div class="font-semibold mb-3">Status naskah</div>
    @foreach (['draft' => 'Draf', 'submitted' => 'Menunggu review', 'revision' => 'Revisi', 'published' => 'Terbit'] as $key => $label)
        <div class="flex justify-between py-1.5"><span>{{ $label }}</span><b>{{ $episodes[$key] ?? 0 }}</b></div>
    @endforeach
    <p class="text-xs text-ink-400 mt-3">Pendapatan masih ditahan: @rp($pending)</p>
</div>
@endsection
