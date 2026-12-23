@extends('layouts.public')
@section('content')
<main class="max-w-7xl mx-auto px-4 py-8 pb-24">
    <h1 class="font-display text-3xl font-semibold">Penulis</h1>
    <p class="text-sm text-ink-500 mt-2">Kenali penulis Gobio Story dari berbagai provinsi.</p>
    <form method="GET" action="{{ route('writers.index') }}" class="mt-5 grid md:grid-cols-[1fr_auto_auto] gap-3">
        <input name="q" value="{{ $search }}" placeholder="Cari nama penulis…" class="bg-white border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
        <select name="provinsi" class="bg-white border border-ink-100 rounded-lg px-3 py-2.5 text-sm">
            <option value="">Semua provinsi</option>
            @foreach ($provinces as $item)
                <option value="{{ $item }}" @selected($province === $item)>{{ $item }}</option>
            @endforeach
        </select>
        <button class="bg-ink-900 text-white rounded-lg px-4 py-2 text-sm font-semibold">Terapkan</button>
    </form>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
        @forelse ($writers as $writer)
            <a href="{{ route('writers.show', $writer) }}" class="bg-white rounded-xl border border-ink-100 p-4 hover:border-gold-400">
                @if ($writer->authorProfile?->photoUrl())
                    <img src="{{ $writer->authorProfile->photoUrl() }}" alt="Foto {{ $writer->penName() }}" class="h-20 w-20 rounded-full object-cover">
                @else
                    <div class="h-20 w-20 rounded-full bg-ink-800 text-white grid place-items-center font-semibold text-xl">{{ \Illuminate\Support\Str::of($writer->penName())->substr(0, 1) }}</div>
                @endif
                <div class="font-semibold mt-3">{{ $writer->penName() }}</div>
                <div class="text-xs text-ink-400 mt-1">{{ $writer->authorProfile?->province ?: 'Provinsi belum diisi' }}</div>
            </a>
        @empty
            <p class="text-sm text-ink-400 col-span-full">Belum ada penulis yang ditampilkan.</p>
        @endforelse
    </div>
    @include('partials.pager', ['paginator' => $writers])
</main>
@endsection
