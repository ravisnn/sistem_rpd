@props([
    'type' => 'info',
])

@php
    $types = [
        'success' => ['bg-success-50 text-success-800 border-success-200', 'check-circle'],
        'error' => ['bg-error-50 text-error-800 border-error-200', 'exclamation-triangle'],
        'warning' => ['bg-warning-50 text-warning-800 border-warning-200', 'exclamation-triangle'],
        'info' => ['bg-primary-50 text-primary-800 border-primary-200', 'information'],
    ];
    [$toneClass, $iconName] = $types[$type] ?? $types['info'];
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-lg border px-4 py-3 text-sm $toneClass"]) }}
    role="status">
    <x-icon :name="$iconName" :size="18" class="mt-0.5 shrink-0" aria-hidden="true" />
    <div>{{ $slot }}</div>
</div>
