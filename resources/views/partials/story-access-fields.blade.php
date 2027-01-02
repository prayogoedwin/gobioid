@php
    $accessStory = $story ?? null;
    $accessPrice = $accessStory?->price ?? 0;
    $accessFree = $accessStory?->free_episode_count ?? 1;
    $accessEpisodes = $accessStory?->episodes_count ?? 0;
@endphp
<div class="md:col-span-2 grid md:grid-cols-2 gap-3 items-start" x-data="{ price: {{ $accessPrice }}, free: {{ $accessFree }}, episodes: {{ $accessEpisodes }} }">
    <label class="block">Harga serial
        <select name="price" x-model.number="price" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
            <option value="0" @selected($accessPrice === 0)>Gratis</option>
            @foreach ($prices as $price)
                <option value="{{ $price }}" @selected($accessPrice === $price)>@rp($price)</option>
            @endforeach
        </select>
        <span class="block text-xs text-ink-400 mt-1" x-show="price === 0">Semua episode di serial gratis bisa dibaca siapa saja.</span>
    </label>
    <label class="block" x-show="price > 0">Jumlah episode gratis
        <input name="free_episode_count" type="number" min="0" max="100" value="{{ $accessFree }}" x-model.number="free" @change="free = Math.min(100, Math.max(0, Math.round(Number(free) || 0)))" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
        <span class="block text-xs text-ink-400 mt-1">Diisi berapa episode pertama yang boleh dibaca gratis. Contoh: isi 2, maka episode 3 dan seterusnya terkunci.</span>
        <span class="block text-xs text-red-600 mt-1" x-show="episodes > 0 && free >= episodes" x-cloak>Semua {{ $accessEpisodes }} episode di serial ini akan gratis, jadi pembaca tidak perlu membeli.</span>
    </label>
</div>
