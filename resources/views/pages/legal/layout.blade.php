@extends('layouts.main')

{{-- Drafts stay out of search results until the client approves the wording. --}}
@section('robots', 'noindex, follow')

@section('content')
<section class="mx-auto max-w-3xl px-4 pb-section pt-10 sm:px-6 md:pt-14 lg:px-8">
    <div class="mb-8 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="note">
        <strong>Draft for client approval.</strong> This text is a starting point and has not been reviewed by Ivy Organics or a lawyer. Items marked [TO CONFIRM] must be completed before publishing.
    </div>

    <p class="eyebrow">Policies</p>
    <h1 class="mt-3 text-h1 font-bold">@yield('heading')</h1>
    <p class="mt-2 text-sm text-ink-muted">Last updated: [TO CONFIRM]</p>

    <div class="mt-10 space-y-8 leading-relaxed text-ink [&_a]:text-forest-800 [&_a]:underline [&_a]:underline-offset-2 [&_h2]:mb-3 [&_h2]:font-playfair [&_h2]:text-h3 [&_h2]:font-semibold [&_h2]:text-forest-900 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6">
        @yield('policy')
    </div>

    <div class="mt-12 border-t hairline pt-6 text-sm text-ink-muted">
        Questions? Call <a href="tel:+{{ preg_replace('/\D+/', '', config('services.contact.phone')) }}" class="text-forest-800 underline underline-offset-2">{{ config('services.contact.phone') }}</a>
        or <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.contact.whatsapp')) }}" target="_blank" rel="noopener noreferrer" class="text-forest-800 underline underline-offset-2">chat with us on WhatsApp</a>@if(config('services.contact.email')), or email <a href="mailto:{{ config('services.contact.email') }}" class="text-forest-800 underline underline-offset-2">{{ config('services.contact.email') }}</a>@endif.
    </div>
</section>
@endsection
