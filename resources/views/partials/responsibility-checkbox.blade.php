@php
    $compact = $compact ?? false;
@endphp
<label class="flex items-start gap-2 {{ $compact ? 'text-[11px] leading-snug' : 'text-sm leading-relaxed' }} text-ink-600">
    <input type="checkbox" name="tanggung_jawab" value="1" required class="mt-1 shrink-0">
    <span>
        @unless ($compact)
            <span class="block font-semibold text-ink-800 mb-1">Pernyataan tanggung jawab penulis</span>
        @endunless
        {{ \App\Support\AuthorResponsibility::statement() }}
    </span>
</label>
