@extends('layouts.public')
@section('content')
<main class="max-w-6xl mx-auto px-4 py-8 pb-24">
    <div class="flex items-center gap-4">
        @if ($writer->authorProfile?->photoUrl())
            <img src="{{ $writer->authorProfile->photoUrl() }}" alt="Foto {{ $writer->penName() }}" class="h-20 w-20 rounded-full object-cover">
        @else
            <div class="h-20 w-20 rounded-full bg-ink-800 text-white grid place-items-center font-semibold text-xl">{{ \Illuminate\Support\Str::of($writer->penName())->substr(0, 1) }}</div>
        @endif
        <div>
            <h1 class="font-display text-3xl font-semibold">{{ $writer->penName() }}</h1>
            <p class="text-sm text-ink-500 mt-1">{{ $writer->authorProfile?->province ?: 'Provinsi belum diisi' }}</p>
        </div>
    </div>
    @if ($writer->authorProfile?->bio)
        <p class="text-ink-600 mt-4 max-w-2xl">{{ $writer->authorProfile->bio }}</p>
    @endif
    <h2 class="font-display text-2xl font-semibold mt-8">Serial</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-4">
        @forelse ($stories as $story)
            @include('partials.story-card', ['story' => $story])
        @empty
            <p class="text-sm text-ink-400">Belum ada serial terbit.</p>
        @endforelse
    </div>
</main>
@endsection
