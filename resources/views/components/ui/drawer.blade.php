{{-- Open with: window.dispatchEvent(new CustomEvent('open-drawer', { detail: '{{ $name }}' })) --}}
@props(['name', 'title'])

<div x-data="{ open: false, trigger: null }"
     x-on:open-drawer.window="if ($event.detail === '{{ $name }}') { trigger = document.activeElement; open = true; $nextTick(() => $refs.close.focus()) }"
     x-on:keydown.escape.window="if (open) { open = false; trigger?.focus() }"
     x-effect="document.documentElement.classList.toggle('overflow-hidden', open)">
    <div x-show="open" x-cloak class="fixed inset-0 z-[70]" role="dialog" aria-modal="true" aria-labelledby="drawer-{{ $name }}-title">
        <div x-show="open" x-transition.opacity class="absolute inset-0 bg-forest-950/40" x-on:click="open = false; trigger?.focus()"></div>
        <div x-show="open"
             x-transition:enter="transition ease-calm duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
             x-trap="open"
             {{ $attributes->class('absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-cream-50') }}>
            <div class="flex items-center justify-between border-b hairline px-5 py-4">
                <h2 id="drawer-{{ $name }}-title" class="text-h3 font-semibold">{{ $title }}</h2>
                <button type="button" x-ref="close" x-on:click="open = false; trigger?.focus()" class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900 hover:bg-cream-200" aria-label="Close">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" stroke-linecap="round"/></svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-5 py-4">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="border-t hairline px-5 py-4">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
