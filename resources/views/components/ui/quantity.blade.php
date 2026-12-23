@props(['name' => 'quantity', 'value' => 1, 'min' => 1, 'max' => 99, 'id' => null, 'label' => 'Quantity'])

@php($id ??= $name.'-'.uniqid())

<div x-data="{ qty: {{ (int) $value }}, min: {{ (int) $min }}, max: {{ (int) $max }} }" {{ $attributes->class('inline-flex items-center rounded-full border border-cream-300 bg-white') }}>
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
    <button type="button" class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900 hover:bg-cream-200 disabled:opacity-40"
            x-on:click="qty = Math.max(min, qty - 1)" x-bind:disabled="qty <= min" aria-label="Decrease quantity">
        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 8h10" stroke-linecap="round"/></svg>
    </button>
    <input type="number" id="{{ $id }}" name="{{ $name }}" x-model.number="qty" min="{{ $min }}" max="{{ $max }}" inputmode="numeric"
           class="w-10 border-0 bg-transparent p-0 text-center tabular-nums focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
           value="{{ (int) $value }}">
    <button type="button" class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900 hover:bg-cream-200 disabled:opacity-40"
            x-on:click="qty = Math.min(max, qty + 1)" x-bind:disabled="qty >= max" aria-label="Increase quantity">
        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M8 3v10M3 8h10" stroke-linecap="round"/></svg>
    </button>
</div>
