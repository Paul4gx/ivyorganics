@extends('layouts.main')

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="mb-8 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="note">
        <strong>Draft for client approval.</strong> This text is a starting point and has not been reviewed by Ivy Organics or a lawyer. Items marked [TO CONFIRM] must be completed before publishing.
    </div>

    <h1 class="text-4xl font-playfair font-bold text-green-900 mb-2">@yield('heading')</h1>
    <p class="text-sm text-gray-500 mb-10">Last updated: [TO CONFIRM]</p>

    <div class="space-y-8 text-gray-700 leading-relaxed [&_h2]:font-playfair [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-green-900 [&_h2]:mb-3 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:space-y-1">
        @yield('policy')
    </div>

    <div class="mt-12 border-t border-gray-200 pt-6 text-sm text-gray-600">
        Questions? Call <a href="tel:+{{ preg_replace('/\D+/', '', config('services.contact.phone')) }}" class="text-green-700 underline">{{ config('services.contact.phone') }}</a>
        or <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.contact.whatsapp')) }}" target="_blank" rel="noopener noreferrer" class="text-green-700 underline">chat with us on WhatsApp</a>@if(config('services.contact.email')), or email <a href="mailto:{{ config('services.contact.email') }}" class="text-green-700 underline">{{ config('services.contact.email') }}</a>@endif.
    </div>
</section>
@endsection
