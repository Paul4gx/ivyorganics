@props(['variant' => 'primary', 'size' => null, 'href' => null, 'type' => 'button'])

@php
    $variants = ['primary' => 'btn-primary', 'secondary' => 'btn-secondary', 'ghost' => 'btn-ghost'];
    $classes = trim(($variants[$variant] ?? $variants['primary']).' '.($size === 'lg' ? 'btn-lg' : ''));
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
