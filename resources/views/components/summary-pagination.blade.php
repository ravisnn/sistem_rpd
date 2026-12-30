@props([
    'page' => 1,
    'pages' => 1,
    'extra' => '',
    'anchor' => '#summary',
    'pageParam' => 'summary_page',
])

@php
    $page = max(1, (int) $page);
    $pages = max(1, (int) $pages);
    $extra = (string) $extra;

    // Bawa seluruh filter aktif (tahun, kegiatan, output, dll), buang parameter halaman.
    $keep = request()->query();
    foreach ([$pageParam, 'page', 'rencana_page', 'summary_page', '_token'] as $k) {
        unset($keep[$k]);
    }
    $extraQs = [];
    if ($extra !== '') {
        parse_str(ltrim($extra, '&'), $extraQs);
    }

    $urlFor = function (int $p) use ($pageParam, $extraQs, $anchor, $pages, $keep) {
        $p = max(1, min($pages, $p));
        $q = array_merge($keep, $extraQs, [$pageParam => $p]);
        return '?' . http_build_query($q) . $anchor;
    };

    // Window 5 halaman seperti tabel utama
    $start = max($page - 2, 1);
    $end = min($page + 2, $pages);
    if ($start === 1) {
        $end = min(5, $pages);
    }
    if ($end === $pages) {
        $start = max($end - 4, 1);
    }

    $base =
        'pager-btn transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600';
    $link = $base . ' text-muted hover:bg-line-soft';
    $active = $base . ' bg-primary-600 font-semibold text-white';
    $disabled = $base . ' text-slate-300 cursor-not-allowed';
@endphp

<nav class="flex flex-wrap items-center justify-center gap-1" role="navigation" aria-label="Pagination ringkasan">
    {{-- Prev --}}
    @if ($page <= 1)
        <span class="{{ $disabled }}" aria-disabled="true">
            <x-icon name="chevron-right" :size="14" class="rotate-180" />
        </span>
    @else
        <a href="{{ $urlFor($page - 1) }}" class="{{ $link }}" rel="prev" aria-label="Sebelumnya">
            <x-icon name="chevron-right" :size="14" class="rotate-180" />
        </a>
    @endif

    {{-- Numbers --}}
    @for ($i = $start; $i <= $end; $i++)
        @if ($i === $page)
            <span class="{{ $active }}" aria-current="page">{{ $i }}</span>
        @else
            <a href="{{ $urlFor($i) }}" class="{{ $link }}">{{ $i }}</a>
        @endif
    @endfor

    {{-- Next --}}
    @if ($page >= $pages)
        <span class="{{ $disabled }}" aria-disabled="true">
            <x-icon name="chevron-right" :size="14" />
        </span>
    @else
        <a href="{{ $urlFor($page + 1) }}" class="{{ $link }}" rel="next" aria-label="Berikutnya">
            <x-icon name="chevron-right" :size="14" />
        </a>
    @endif
</nav>
