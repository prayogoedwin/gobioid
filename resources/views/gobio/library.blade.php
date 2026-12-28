@extends('layouts.public')
@section('content')
<main class="max-w-6xl mx-auto px-4 py-8 pb-24">
    <h1 class="font-display text-3xl font-semibold">Pustaka Saya</h1>
    <div class="flex gap-1 mt-5 border-b border-ink-100 overflow-x-auto">
        @foreach (['progress' => 'Lanjutkan Membaca', 'owned' => 'Serial Dibeli', 'subs' => 'Langganan', 'bookmarks' => 'Bookmark', 'history' => 'Riwayat'] as $key => $label)
            <a href="{{ route('library.index', ['tab' => $key]) }}" class="shrink-0 px-4 py-2.5 text-sm font-semibold border-b-2 {{ $tab === $key ? 'border-ink-900 text-ink-900' : 'border-transparent text-ink-400' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="mt-6">
        @if ($tab === 'progress')
            <div class="grid sm:grid-cols-2 gap-4">
                @forelse ($items as $item)
                    @if ($item->story)
                        <div class="bg-white rounded-xl border border-ink-100 p-4">
                            <div class="font-semibold">{{ $item->story->title }}</div>
                            <div class="text-xs text-ink-400">Episode {{ $item->episode_number }}</div>
                            <a href="{{ route('stories.read', [$item->story, $item->episode_number]) }}" class="text-sm font-semibold text-gold-600 mt-2 inline-block">Lanjutkan →</a>
                        </div>
                    @endif
                @empty
                    <p class="text-sm text-ink-400">Belum ada bacaan.</p>
                @endforelse
            </div>
        @elseif ($tab === 'owned')
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5">
                @forelse ($items as $story)
                    @include('partials.story-card', ['story' => $story])
                @empty
                    <p class="text-sm text-ink-400 col-span-full">Belum ada serial dibeli.</p>
                @endforelse
            </div>
        @elseif ($tab === 'subs')
            <div class="space-y-3">
                @forelse ($items as $subscription)
                    <div class="bg-white rounded-xl border border-ink-100 p-4 flex items-center gap-4">
                        <div class="flex-1">
                            <div class="font-semibold">{{ $subscription->channel?->authorName() }}</div>
                            <div class="text-xs text-ink-400">sampai {{ $subscription->ends_at->translatedFormat('d M Y') }}</div>
                        </div>
                        <span class="text-xs font-semibold {{ $subscription->isActive() ? 'text-green-700' : 'text-ink-400' }}">{{ $subscription->isActive() ? 'Aktif' : 'Berakhir' }}</span>
                    </div>
                @empty
                    <p class="text-sm text-ink-400">Belum ada langganan.</p>
                @endforelse
            </div>
        @elseif ($tab === 'bookmarks')
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5">
                @forelse ($items as $story)
                    @include('partials.story-card', ['story' => $story])
                @empty
                    <p class="text-sm text-ink-400 col-span-full">Belum ada bookmark.</p>
                @endforelse
            </div>
        @else
            <div class="bg-white rounded-xl border border-ink-100 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs text-ink-400 bg-paper"><tr><th class="text-left px-4 py-2">Tanggal</th><th class="text-left px-4 py-2">Keterangan</th><th class="text-right px-4 py-2">Nominal</th></tr></thead>
                    <tbody>
                        @forelse ($items as $entry)
                            <tr class="border-t border-ink-50"><td class="px-4 py-2.5">{{ $entry->created_at->format('d M Y') }}</td><td class="px-4 py-2.5">{{ $entry->description }}</td><td class="px-4 py-2.5 text-right">@rp($entry->amount)</td></tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-ink-400">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
        @include('partials.pager', ['paginator' => $items])
    </div>
</main>
@endsection
