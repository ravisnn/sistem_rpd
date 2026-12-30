@props([
    'title' => null,
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'mb-8']) }}>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            {{-- PropertyVue H1: 30px bold, 1.25 line height. --}}
            <h1 class="text-2xl font-bold leading-tight text-ink">{{ $title }}</h1>
            @if ($description)
                <p class="mt-1 text-sm leading-normal text-muted">{{ $description }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
