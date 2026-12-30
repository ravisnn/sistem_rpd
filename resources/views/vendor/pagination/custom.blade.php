@if ($paginator->hasPages())
    <nav class="flex flex-col items-center justify-center gap-2 border-t border-line px-1 py-3 text-center"
        role="navigation" aria-label="Pagination">
        <p class="text-sm text-muted">
            Menampilkan
            <span class="font-medium text-ink">{{ $paginator->firstItem() ?? 0 }}</span>
            -
            <span class="font-medium text-ink">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-medium text-ink">{{ number_format($paginator->total()) }}</span>
            data
        </p>

        <div class="flex flex-wrap items-center justify-center gap-1">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="pager-btn px-2 text-xs text-slate-300 cursor-not-allowed" aria-disabled="true">
                    <x-icon name="chevron-right" :size="14" class="rotate-180" />
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                    class="pager-btn px-2 text-xs text-muted hover:bg-line-soft transition-colors" rel="prev"
                    aria-label="Sebelumnya">
                    <x-icon name="chevron-right" :size="14" class="rotate-180" />
                </a>
            @endif

            {{-- Numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pager-btn px-1 text-xs text-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pager-btn bg-primary-600 px-2.5 text-xs font-semibold text-white"
                                aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}"
                                class="pager-btn px-2.5 text-xs text-muted hover:bg-line-soft transition-colors">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                    class="pager-btn px-2 text-xs text-muted hover:bg-line-soft transition-colors" rel="next"
                    aria-label="Berikutnya">
                    <x-icon name="chevron-right" :size="14" />
                </a>
            @else
                <span class="pager-btn px-2 text-xs text-slate-300 cursor-not-allowed" aria-disabled="true">
                    <x-icon name="chevron-right" :size="14" />
                </span>
            @endif
        </div>
    </nav>
@else
    <nav class="flex flex-col items-center justify-center gap-2 border-t border-line px-1 py-3 text-center"
        role="navigation" aria-label="Pagination">
        <p class="text-sm text-muted">
            Menampilkan
            <span class="font-medium text-ink">{{ $paginator->firstItem() ?? 0 }}</span>
            -
            <span class="font-medium text-ink">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-medium text-ink">{{ number_format($paginator->total()) }}</span>
            data
        </p>
    </nav>
@endif
