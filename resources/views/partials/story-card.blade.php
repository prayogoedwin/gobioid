@php
    $author = $story->channel?->authorName() ?? 'Penulis';
@endphp
<a href="{{ route('stories.show', $story) }}" class="group block">
    <x-story-cover :story="$story" :author="$author" class="aspect-[2/3] rounded-md shadow-md group-hover:shadow-xl group-hover:-translate-y-1 transition">
        @if ($story->price > 0)
            <span class="absolute top-2 right-2 text-[10px] font-bold bg-gold-400 text-ink-900 px-1.5 py-0.5 rounded z-10">PREMIUM</span>
        @else
            <span class="absolute top-2 right-2 text-[10px] font-bold bg-white text-ink-900 px-1.5 py-0.5 rounded z-10">GRATIS</span>
        @endif
    </x-story-cover>
    <div class="mt-2">
        <div class="text-sm font-semibold leading-snug line-clamp-2">{{ $story->title }}</div>
        <div class="text-xs text-ink-400">{{ $story->category?->name }} · {{ $story->episodes_count ?? $story->episodes()->count() }} ep</div>
    </div>
</a>
