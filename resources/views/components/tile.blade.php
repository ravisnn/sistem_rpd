@props([
    'color' => 'slate',
])

@php
    $colors = [
        'slate' => 'bg-line-soft text-muted',
        // 800-level: at 700 the green/amber pair lands ~4.3:1 on the 9% tint.
        'green' => 'bg-[#16a34a18] text-success-800',
        'amber' => 'bg-[#d9770618] text-warning-800',
        'red' => 'bg-[#dc262618] text-error-700',
        'blue' => 'bg-[#2563eb18] text-primary-700',
        'primary' => 'bg-[#2563eb18] text-primary-700',
    ];
    $colorClass = $colors[$color] ?? $colors['slate'];
@endphp

<div {{ $attributes->merge(['class' => "rounded-lg p-3 $colorClass"]) }}>
    {{ $slot }}
</div>
