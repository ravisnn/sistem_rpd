@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $variants = [
        'primary' =>
            'bg-primary-600 text-white hover:bg-primary-700 active:bg-primary-700 focus-visible:outline-primary-600',
        'secondary' =>
            'text-primary-600 border border-primary-600 hover:bg-[#2563eb10] active:bg-[#2563eb1a] focus-visible:outline-primary-600',
        'danger' => 'bg-error-600 text-white hover:bg-error-700 active:bg-error-700 focus-visible:outline-error-600',
        'ghost' => 'text-ink hover:bg-line-soft active:bg-line focus-visible:outline-slate-400',
        'success' =>
            'bg-success-600 text-white hover:bg-success-700 active:bg-success-700 focus-visible:outline-success-600',
    ];
    // PropertyVue sizes: sm 32px/14px, md 40px/16px, lg 48px/18px.
    // Slightly smaller on mobile.
    $sizes = [
        'sm' => 'px-3 py-1.5 text-sm h-8 gap-1.5',
        'md' => 'px-4 py-1.5 text-sm h-9 gap-2 md:px-5 md:py-2 md:text-base md:h-10',
        'lg' => 'px-7 py-3 text-lg h-12 gap-2.5',
    ];
    $variantClass = $variants[$variant] ?? $variants['primary'];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $baseClass = "inline-flex items-center justify-center rounded-lg font-medium transition-colors duration-150 cursor-pointer select-none focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-50 disabled:pointer-events-none disabled:cursor-not-allowed $variantClass $sizeClass";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClass]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $baseClass]) }}>
        {{ $slot }}
    </button>
@endif
