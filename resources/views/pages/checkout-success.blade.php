@extends('layouts.main')

@section('title', 'Order Confirmation')
@section('robots', 'noindex, nofollow')

@if($purchase ?? null)
    @push('analytics')
        <script type="application/json" data-analytics-event="purchase">{!! json_encode($purchase, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush
@endif

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <x-icon name="check" class="h-7 w-7 text-green-600" />
    </div>
    <h3 class="text-2xl font-playfair font-bold text-green-800 mb-2">Order Placed Successfully!</h3>
    <p class="text-gray-600 mb-6">Thank you for your purchase. We've sent a confirmation to your email.</p>
    <p class="text-gray-600 mb-6">Contact our Customer service, for more information and details about your delivery!</p>

    <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.contact.whatsapp')) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center bg-[#25D366] hover:bg-[#1ebe5d] text-white font-medium py-2 px-6 rounded-full transition duration-300">
        <x-icon name="whatsapp" class="h-4 w-4 mr-2" /> Chat with Customer Care
    </a>
    <p class="mt-4 text-sm text-gray-500">Order ID: <span class="font-medium">{{ $orderId }}</span></p>
    
    <div class="mt-8">
        <a href="{{ route('products.index') }}" class="inline-flex items-center text-green-700 hover:text-green-800 font-medium">
            <x-icon name="arrow-left" class="h-4 w-4 mr-2" /> Continue Shopping
        </a>
    </div>
</div>
@endsection