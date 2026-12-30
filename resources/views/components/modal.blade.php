@props([
    'title' => null,
    'id' => null,
])

@if ($id)
    <div id="{{ $id }}" {{ $attributes->merge(['class' => 'hidden fixed inset-0 z-50 overflow-y-auto']) }}
        role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
        <div class="fixed inset-0 bg-slate-900/50 animate-fade-in" data-modal-backdrop></div>

        <div class="relative flex min-h-full items-center justify-center p-4">
            {{-- PropertyVue: 12px radius, lg elevation. --}}
            <div class="relative w-full max-w-lg rounded-xl bg-white shadow-pop animate-slide-up">
                <div class="flex items-center justify-between gap-4 border-b border-line px-6 py-4">
                    <h3 id="{{ $id }}-title" class="text-base font-semibold text-ink">
                        {{ $title ?? '' }}
                    </h3>
                    <button type="button" data-modal-close aria-label="Tutup"
                        class="cursor-pointer rounded-lg p-1.5 text-muted hover:bg-line-soft hover:text-ink transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                        <x-icon name="x-mark" :size="18" aria-hidden="true" />
                    </button>
                </div>

                <div class="px-6 py-5">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="flex items-center justify-end gap-3 border-t border-line px-6 py-4 bg-canvas rounded-b-xl">
                        {{ $footer }}
                    </div>
                @endisset
            </div>
        </div>
    </div>
@endif
