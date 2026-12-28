@php
    $authorName = $channel->authorName();
    $photoUrl = $channel->user?->authorProfile?->photoUrl();
@endphp
@if ($photoUrl)
    <img src="{{ $photoUrl }}" alt="Foto {{ $authorName }}" class="{{ $class }} rounded-full object-cover shrink-0">
@else
    <div class="{{ $class }} rounded-full grid place-items-center text-white font-semibold shrink-0" style="background:{{ $channel->color }}">{{ \Illuminate\Support\Str::of($authorName)->explode(' ')->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))->take(2)->implode('') }}</div>
@endif
