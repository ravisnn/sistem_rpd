@props([
    'title' => null,
    'description' => null,
    'bodyClass' => 'p-4',
    'headerAlign' => 'left',
])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || isset($header))
        <div
            class="flex items-start {{ $headerAlign === 'center' ? 'justify-center text-center' : 'justify-between' }} gap-3 border-b border-line px-4 py-3">
            <div class="{{ $headerAlign === 'center' ? 'w-full' : '' }}">
                @if ($title)
                    {{-- PropertyVue H4: 16px semibold. --}}
                    <h3 class="text-[15px] font-semibold leading-snug text-ink">{{ $title }}</h3>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-xs text-muted">{{ $description }}</p>
                @endif
            </div>
            @isset($header)
                <div class="shrink-0">{{ $header }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>
</div>
