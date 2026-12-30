@props([
    'label' => null,
    'for' => null,
    'required' => false,
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'block']) }}>
    @if ($label)
        {{-- PropertyVue label: 14px/500 #111827, 6px bottom margin. --}}
        <label for="{{ $for }}" class="mb-1.5 block text-sm font-medium leading-normal text-ink">
            {{ $label }}
            @if ($required)
                <span class="text-error-600">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint)
        <p class="mt-1 text-xs leading-normal text-muted">{{ $hint }}</p>
    @endif
    @error($for)
        <p class="mt-1 text-xs leading-normal text-error-600" role="alert">{{ $message }}</p>
    @enderror
</div>
