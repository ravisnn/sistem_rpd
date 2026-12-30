@props(['label', 'value', 'icon' => null, 'tone' => 'default', 'sublabel' => null])

@php
    // Icon tints: 700-level keeps every glyph at or above 3:1 against the
    // 9%-alpha chip it sits on (600 lands at 2.8:1 for green and amber).
    $tones = [
        'default' => 'bg-[#2563eb18] text-primary-700',
        'green' => 'bg-[#16a34a18] text-success-700',
        'amber' => 'bg-[#d9770618] text-warning-700',
        'red' => 'bg-[#dc262618] text-error-700',
        'slate' => 'bg-line-soft text-muted',
    ];
    $toneClass = $tones[$tone] ?? $tones['default'];
@endphp

<div {{ $attributes->merge(['class' => 'card p-4 flex items-start gap-4']) }}>
    @if ($icon)
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $toneClass }}">
            <x-icon :name="$icon" :size="22" aria-hidden="true" />
        </div>
    @endif
    <div class="min-w-0 flex-1">
        <p class="text-xs font-medium uppercase tracking-wide text-muted">{{ $label }}</p>
        <p class="mt-1 truncate font-bold text-ink" style="font-size: 13px;" title="{{ $value }}">
            {{ $value }}</p>
        @if ($sublabel)
            <p class="mt-1 text-xs text-muted">{{ $sublabel }}</p>
        @endif
    </div>
</div>
