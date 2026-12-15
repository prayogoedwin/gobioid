@props([
    'story',
    'overlay' => true,
    'author' => null,
])
@php
    $image = $story->coverImageUrl();
    $author = $author ?? $story->channel?->authorName() ?? 'Penulis';
@endphp
<div {{ $attributes->class(['cover', 'relative', 'overflow-hidden']) }} @unless ($image) style="background:linear-gradient(160deg,{{ $story->cover_from }},{{ $story->cover_to }})" @endunless>
    @if ($image)
        <img src="{{ $image }}" alt="{{ $story->title }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    @if ($overlay && ! $image)
        <div class="absolute inset-0 p-3 flex flex-col justify-between text-white">
            <span class="text-[8px] tracking-[.25em] opacity-70">GOBIO STORY</span>
            <span class="font-display text-lg leading-tight">{{ $story->title }}</span>
            <span class="text-[10px] opacity-80">{{ $author }}</span>
        </div>
    @endif
    {{ $slot }}
</div>
