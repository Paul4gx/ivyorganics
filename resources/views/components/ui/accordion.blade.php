{{-- Native <details> keeps it keyboard and screen-reader friendly without JavaScript. --}}
@props(['title', 'open' => false])

<details {{ $attributes->class('group border-b hairline') }} @if($open) open @endif>
    <summary class="flex min-h-tap cursor-pointer list-none items-center justify-between gap-4 py-4 text-left font-medium text-forest-900 [&::-webkit-details-marker]:hidden">
        <span>{{ $title }}</span>
        <svg class="h-4 w-4 shrink-0 text-forest-700 transition-transform duration-200 group-open:rotate-45" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M8 2v12M2 8h12" stroke-linecap="round"/>
        </svg>
    </summary>
    <div class="pb-5 text-ink-muted leading-relaxed">
        {{ $slot }}
    </div>
</details>
