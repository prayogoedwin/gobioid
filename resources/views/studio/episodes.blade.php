@extends('layouts.studio')
@section('content')
<h1 class="font-display text-2xl font-semibold">Episode & Naskah</h1>
@if ($stories->isNotEmpty())
<form method="POST" action="{{ route('studio.episodes.store') }}" class="bg-white rounded-xl border border-ink-100 p-5 mt-5 grid md:grid-cols-2 gap-3 text-sm">
    @csrf
    <select name="story_id" class="border border-ink-100 rounded-lg px-3 py-2">@foreach ($stories as $story)<option value="{{ $story->id }}" @selected(request('story') == $story->id)>{{ $story->title }}</option>@endforeach</select>
    <input name="number" type="number" min="1" placeholder="Urutan" class="border border-ink-100 rounded-lg px-3 py-2" required>
    <input name="title" placeholder="Judul episode" class="md:col-span-2 border border-ink-100 rounded-lg px-3 py-2" required>
    <textarea name="body" rows="8" placeholder="Naskah. Teks biasa, tanpa HTML." class="md:col-span-2 border border-ink-100 rounded-lg px-3 py-2 font-serif" required></textarea>
    <select name="access" class="border border-ink-100 rounded-lg px-3 py-2"><option value="premium">Premium</option><option value="free">Gratis</option></select>
    <input name="scheduled_at" type="datetime-local" class="border border-ink-100 rounded-lg px-3 py-2">
    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan draf</button>
</form>
@endif
<div class="flex flex-wrap items-center justify-between gap-3 mt-4">
    <div class="flex gap-2 text-xs flex-wrap">
        @foreach (['semua' => 'Semua', 'draft' => 'Draf', 'submitted' => 'Menunggu', 'revision' => 'Revisi', 'published' => 'Terbit', 'rejected' => 'Ditolak'] as $key => $label)
            <a href="{{ route('studio.episodes', ['status' => $key]) }}" class="px-3 py-1.5 rounded-full font-semibold {{ $filter === $key ? 'bg-ink-900 text-white' : 'bg-white border border-ink-100' }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" class="flex gap-2">
        <input type="hidden" name="status" value="{{ $filter }}">
        <input name="q" value="{{ $search }}" placeholder="Cari episode" class="border border-ink-100 rounded-lg px-3 py-1.5 text-sm bg-white">
        <button class="text-sm font-semibold px-3">Cari</button>
    </form>
</div>
<div class="bg-white rounded-xl border border-ink-100 mt-4 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-xs text-ink-400 bg-paper"><tr><th class="text-left px-4 py-2">Episode</th><th class="text-left px-4 py-2">Serial</th><th class="text-left px-4 py-2">Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($episodes as $episode)
                <tr class="border-t border-ink-50 align-top">
                    <td class="px-4 py-3"><b>Ep. {{ $episode->number }} — {{ $episode->title }}</b>@if ($episode->editor_note && $episode->status->value === 'revision')<div class="mt-1 text-xs bg-orange-50 text-orange-800 rounded p-2">{{ $episode->editor_note }}</div>@endif</td>
                    <td class="px-4 py-3">{{ $episode->story?->title }}</td>
                    <td class="px-4 py-3">{{ $episode->status->label() }}</td>
                    <td class="px-4 py-3 text-right">
                        @if (in_array($episode->status->value, ['draft', 'revision'], true))
                            <form method="POST" action="{{ route('studio.episodes.submit', $episode) }}" class="space-y-2 max-w-xs ml-auto text-left">
                                @csrf
                                @include('partials.responsibility-checkbox', ['compact' => true])
                                <button class="text-xs font-semibold text-gold-600">Kirim ke editor</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-ink-400">Belum ada episode.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('partials.pager', ['paginator' => $episodes])
@endsection
