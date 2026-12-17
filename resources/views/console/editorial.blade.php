@extends('layouts.console')
@section('content')
<div class="grid xl:grid-cols-[360px_1fr] gap-5">
    <div class="bg-white rounded-xl border border-ink-100">
        <div class="flex gap-1 p-2 border-b border-ink-100 text-xs flex-wrap">
            @foreach (['submitted' => 'Menunggu', 'revision' => 'Revisi', 'scheduled' => 'Terjadwal', 'published' => 'Terbit', 'rejected' => 'Ditolak'] as $key => $label)
                <a href="{{ route('console.editorial', ['status' => $key]) }}" class="px-2.5 py-1 rounded-full font-semibold {{ $status === $key ? 'bg-ink-900 text-white' : 'bg-ink-50' }}">{{ $label }} ({{ number_format($counts[$key] ?? 0) }})</a>
            @endforeach
        </div>
        <form method="GET" class="p-2 border-b border-ink-100">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="q" value="{{ $search }}" placeholder="Cari judul atau penulis" class="w-full border border-ink-100 rounded-lg px-3 py-1.5 text-xs">
        </form>
        @forelse ($episodes as $item)
            <a href="{{ route('console.editorial', ['status' => $status, 'episode' => $item->id]) }}" class="block px-4 py-3 border-b border-ink-50 hover:bg-paper {{ $episode && $episode->id === $item->id ? 'bg-gold-50' : '' }}">
                <div class="font-semibold text-sm">{{ $item->story?->title }} · Ep. {{ $item->number }}</div>
                <div class="text-xs text-ink-500">{{ $item->title }}</div>
            </a>
        @empty
            <p class="p-6 text-sm text-ink-400 text-center">Antrean kosong</p>
        @endforelse
        <div class="p-3">@include('partials.pager', ['paginator' => $episodes])</div>
    </div>
    <div class="bg-white rounded-xl border border-ink-100 p-6">
        @if (! $episode)
            <p class="text-ink-400 text-sm">Pilih naskah untuk review.</p>
        @else
            <div class="text-xs text-ink-400">{{ $episode->story?->title }} · Episode {{ $episode->number }}</div>
            <h2 class="font-display text-2xl font-semibold mt-1">{{ $episode->title }}</h2>
            @if ($acceptance = $episode->responsibilityAcceptances->last())
                <p class="mt-2 text-xs text-ink-500 bg-paper border border-ink-100 rounded-lg px-3 py-2">Penulis menyatakan tanggung jawab atas naskah ini pada {{ $acceptance->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') }}{{ $acceptance->ip_address ? ' · '.$acceptance->ip_address : '' }}.</p>
            @endif
            <div class="episode-body leading-8 mt-4 text-[17px]">{!! \App\Support\EpisodeHtml::render($episode->body) !!}</div>
            <form method="POST" action="{{ route('console.editorial.decide', $episode) }}" class="mt-6 space-y-3 text-sm max-w-md">
                @csrf
                <textarea name="note" rows="3" class="w-full border border-ink-100 rounded-lg p-2 text-xs" placeholder="Catatan editorial">{{ $episode->editor_note }}</textarea>
                @if ($episode->status->value === 'submitted')
                    <select name="publish" class="w-full border border-ink-100 rounded-lg px-2 py-1.5 text-xs"><option value="now">Terbitkan segera</option><option value="schedule">Sesuai jadwal penulis</option></select>
                    <button name="decision" value="approve" class="w-full bg-green-700 text-white rounded-lg py-2 font-semibold">Approve</button>
                    <button name="decision" value="revision" class="w-full bg-orange-500 text-white rounded-lg py-2 font-semibold">Minta revisi</button>
                    <button name="decision" value="reject" class="w-full border border-red-300 text-red-600 rounded-lg py-2 font-semibold">Tolak</button>
                @elseif (in_array($episode->status->value, ['published', 'scheduled'], true))
                    <p class="text-xs text-ink-400">Kembalikan ke revisi agar penulis bisa mengubah naskah. Episode akan hilang dari katalog sampai disetujui lagi. Takedown menolak permanen.</p>
                    <button name="decision" value="revision" class="w-full bg-orange-500 text-white rounded-lg py-2 font-semibold">Kembalikan ke revisi</button>
                    <button name="decision" value="takedown" class="w-full border border-red-300 text-red-600 rounded-lg py-2 font-semibold">Takedown</button>
                @endif
            </form>
        @endif
    </div>
</div>
@endsection
