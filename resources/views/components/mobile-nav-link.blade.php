@props(['active' => false, 'href' => '#'])

@php
    $classes = $active
        ? 'flex min-h-tap items-center rounded-lg bg-forest-50 px-3 text-base font-medium text-forest-900'
        : 'flex min-h-tap items-center rounded-lg px-3 text-base font-medium text-ink hover:bg-cream-100 hover:text-forest-900';
@endphp

<a href="{{ $href }}" @if($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
