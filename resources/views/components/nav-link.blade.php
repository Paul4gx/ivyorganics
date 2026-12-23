@props(['active' => false, 'href' => '#'])

@php
    $classes = $active
        ? 'inline-flex min-h-tap items-center border-b-2 border-forest-700 px-3 text-sm font-medium text-forest-900'
        : 'inline-flex min-h-tap items-center border-b-2 border-transparent px-3 text-sm font-medium text-ink-muted hover:text-forest-900';
@endphp

<a href="{{ $href }}" @if($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
