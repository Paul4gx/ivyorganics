@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-cream-50 text-ink ring-cream-300',
        'forest' => 'bg-forest-50 text-forest-800 ring-forest-200',
        'clay' => 'bg-clay-50 text-clay-700 ring-clay-100',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset', $tones[$tone] ?? $tones['neutral']]) }}>{{ $slot }}</span>
