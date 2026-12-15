@if ($paginator->total() > 0)
    <div class="flex flex-wrap items-center justify-between gap-3 mt-4 text-sm text-ink-500">
        <p>Menampilkan {{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }} dari {{ number_format($paginator->total()) }}</p>
        @if ($paginator->hasPages())
            <div class="flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="px-3 py-1.5 rounded-lg border border-ink-100 text-ink-300">Sebelumnya</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-ink-100 hover:bg-white">Sebelumnya</a>
                @endif
                <span class="px-3 py-1.5">Hal {{ number_format($paginator->currentPage()) }} / {{ number_format($paginator->lastPage()) }}</span>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-ink-100 hover:bg-white">Berikutnya</a>
                @else
                    <span class="px-3 py-1.5 rounded-lg border border-ink-100 text-ink-300">Berikutnya</span>
                @endif
            </div>
        @endif
    </div>
@endif
