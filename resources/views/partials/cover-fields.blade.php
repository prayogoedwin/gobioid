@php
    $story = $story ?? null;
    $type = old('cover_type', $story?->cover_type ?? 'gradient');
    if (! in_array($type, ['gradient', 'upload', 'link'], true)) {
        $type = 'gradient';
    }
@endphp
<div class="md:col-span-2 space-y-2" x-data="{ type: @js($type) }">
    <div class="text-xs font-semibold text-ink-500">Cover</div>
    <div class="flex flex-wrap gap-2 text-sm">
        <label class="inline-flex items-center gap-2 border border-ink-100 rounded-lg px-3 py-2 cursor-pointer">
            <input type="radio" name="cover_type" value="gradient" x-model="type"> Gradien warna
        </label>
        <label class="inline-flex items-center gap-2 border border-ink-100 rounded-lg px-3 py-2 cursor-pointer">
            <input type="radio" name="cover_type" value="upload" x-model="type"> Unggah gambar
        </label>
        <label class="inline-flex items-center gap-2 border border-ink-100 rounded-lg px-3 py-2 cursor-pointer">
            <input type="radio" name="cover_type" value="link" x-model="type"> Tautan gambar
        </label>
    </div>
    <p class="text-xs text-ink-400" x-show="type === 'gradient'" x-cloak>Dua kotak ini membentuk gradien cover: warna atas ke warna bawah.</p>
    <div class="grid grid-cols-2 gap-2" x-show="type === 'gradient'" x-cloak>
        <label class="block text-xs text-ink-400">Warna atas
            <input name="cover_from" type="color" value="{{ old('cover_from', $story?->cover_from ?? '#8A5A2B') }}" class="mt-1 w-full h-10 border border-ink-100 rounded-lg">
        </label>
        <label class="block text-xs text-ink-400">Warna bawah
            <input name="cover_to" type="color" value="{{ old('cover_to', $story?->cover_to ?? '#2B1A0E') }}" class="mt-1 w-full h-10 border border-ink-100 rounded-lg">
        </label>
    </div>
    <div x-show="type === 'upload'" x-cloak>
        <input name="cover_file" type="file" accept="image/jpeg,image/png,image/webp" class="w-full border border-ink-100 rounded-lg px-3 py-2">
        @if (filled($story?->cover_path) && $story?->cover_type === 'upload')
            <p class="text-xs text-ink-400 mt-1">Kosongkan jika memakai gambar yang sudah tersimpan.</p>
        @endif
    </div>
    <div x-show="type === 'link'" x-cloak>
        <input name="cover_url" type="url" value="{{ old('cover_url', $story?->cover_url ?? '') }}" placeholder="https://contoh.com/cover.jpg" class="w-full border border-ink-100 rounded-lg px-3 py-2">
    </div>
</div>
