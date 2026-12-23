{{-- $amount is the stored NGN price; conversion happens in format_currency(). --}}
@props(['amount'])

<span {{ $attributes->class('font-medium tabular-nums text-forest-900') }}>{{ format_currency($amount) }}</span>
