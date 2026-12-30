@props([
    'color' => 'slate',
])

@php
    // PropertyVue chips: 4px radius, 4px 12px padding, 12px/500, tint at 18 alpha.
    $colors = [
        'slate' => 'bg-line-soft text-muted',
        // 800-level on the 9%-alpha tint: 700 lands at 4.3:1 and misses AA.
        'green' => 'bg-[#16a34a18] text-success-800',
        'amber' => 'bg-[#d9770618] text-warning-800',
        'red' => 'bg-[#dc262618] text-error-700',
        'blue' => 'bg-[#2563eb18] text-primary-700',
        'primary' => 'bg-[#2563eb18] text-primary-700',
    ];
    $colorClass = $colors[$color] ?? $colors['slate'];
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded px-3 py-1 text-xs font-medium leading-normal $colorClass"]) }}>
    {{ $slot }}
</span>
