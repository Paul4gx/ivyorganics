@extends('layouts.main')

@section('title', 'Checkout')

@php
    $countryData = $countries->mapWithKeys(fn ($country) => [
        $country->code => ['name' => $country->name, 'states' => $country->states->pluck('name')->values()],
    ]);
    $selectedStates = $countryData[$selectedCountry]['states'] ?? collect();
    $inputClass = 'w-full border border-gray-300 rounded px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent';
@endphp

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="md:flex">
        <!-- Checkout Form -->
        <div class="md:w-3/5 md:pr-8">
            <h2 class="text-2xl font-playfair font-bold text-green-800 mb-6">Customer Information</h2>

            @if($errors->any())
                <div class="mb-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    Please check the highlighted fields below.
                </div>
            @endif

            <form method="POST" action="{{ route('checkout.submit') }}" id="checkout-form" class="bg-white rounded-lg shadow-md p-6" novalidate>
                @csrf

                <div class="mb-6">
                    <h3 class="font-semibold text-lg mb-4">Personal Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="first-name" class="block text-gray-700 mb-1">First Name *</label>
                            <input type="text" id="first-name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required class="{{ $inputClass }}" @error('first_name') aria-invalid="true" aria-describedby="first-name-error" @enderror>
                            @error('first_name')<p id="first-name-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="last-name" class="block text-gray-700 mb-1">Last Name *</label>
                            <input type="text" id="last-name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required class="{{ $inputClass }}" @error('last_name') aria-invalid="true" aria-describedby="last-name-error" @enderror>
                            @error('last_name')<p id="last-name-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="email" class="block text-gray-700 mb-1">Email Address *</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="{{ $inputClass }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')<p id="email-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-4">
                        <label for="phone" class="block text-gray-700 mb-1">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" required class="{{ $inputClass }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                        @error('phone')<p id="phone-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mb-6">
                    <h3 class="font-semibold text-lg mb-4">Delivery Address</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="country" class="block text-gray-700 mb-1">Country *</label>
                            <select id="country" name="country" autocomplete="country" required class="{{ $inputClass }}" @error('country') aria-invalid="true" aria-describedby="country-error" @enderror>
                                @foreach($countries as $country)
                                    <option value="{{ $country->code }}" @selected($selectedCountry === $country->code)>{{ $country->name }}</option>
                                @endforeach
                            </select>
                            @error('country')<p id="country-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="state" class="block text-gray-700 mb-1">State / Province *</label>
                            <div id="state-field">
                                @if($selectedStates->isNotEmpty())
                                    <select id="state" name="state" required class="{{ $inputClass }}" @error('state') aria-invalid="true" aria-describedby="state-error" @enderror>
                                        <option value="">Select a state</option>
                                        @foreach($selectedStates as $stateName)
                                            <option value="{{ $stateName }}" @selected($selectedState === $stateName)>{{ $stateName }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" id="state" name="state" value="{{ $selectedState }}" autocomplete="address-level1" required class="{{ $inputClass }}" @error('state') aria-invalid="true" aria-describedby="state-error" @enderror>
                                @endif
                            </div>
                            @error('state')<p id="state-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="address" class="block text-gray-700 mb-1">Street Address *</label>
                        <input type="text" id="address" name="address" value="{{ old('address') }}" autocomplete="street-address" required class="{{ $inputClass }}" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                        @error('address')<p id="address-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label for="city" class="block text-gray-700 mb-1">City *</label>
                            <input type="text" id="city" name="city" value="{{ old('city') }}" autocomplete="address-level2" required class="{{ $inputClass }}" @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
                            @error('city')<p id="city-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="zip" class="block text-gray-700 mb-1">ZIP / Postal Code (optional)</label>
                            <input type="text" id="zip" name="zip" value="{{ old('zip') }}" autocomplete="postal-code" class="{{ $inputClass }}">
                            @error('zip')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="flex items-start">
                        <input type="checkbox" name="terms" value="1" class="mt-1 mr-2" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror>
                        <span class="text-gray-700">I agree to the <a href="{{ route('legal.terms') }}" target="_blank" class="text-green-700 underline">terms and conditions</a> and <a href="{{ route('legal.privacy') }}" target="_blank" class="text-green-700 underline">privacy policy</a></span>
                    </label>
                    @error('terms')<p id="terms-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>

                <button type="submit" id="checkout-submit" class="w-full min-h-[48px] bg-green-700 hover:bg-green-800 disabled:opacity-60 text-white font-medium py-3 px-6 rounded-lg transition duration-300">Pay securely with Paystack</button>
                <p class="mt-3 text-center text-sm text-gray-500">You'll be redirected to Paystack to complete payment.</p>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="md:w-2/5 mb-8 md:mb-0">
            <h2 class="text-2xl font-playfair font-bold text-green-800 mb-6">Your Order</h2>

            <div class="bg-white rounded-lg shadow-md p-6 mb-6" id="order-summary" aria-live="polite">
                <div class="border-b border-gray-200 pb-4 mb-4" id="summary-items">
                    @foreach($quote['items'] as $item)
                        <div class="flex justify-between items-center mb-4">
                            <div class="flex items-center">
                                <div class="w-16 h-16 rounded overflow-hidden mr-4 shrink-0">
                                    <img src="{{ asset('storage/'.$item['image']) }}" alt="" class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <h4 class="font-medium">{{ $item['name'] }}</h4>
                                    @if($item['size'])<p class="text-sm text-gray-600">{{ $item['size'] }}</p>@endif
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-medium">{{ $item['line_total_formatted'] }}</p>
                                <p class="text-sm text-gray-600">{{ $item['quantity'] }} × {{ $item['unit_price_formatted'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Subtotal</span>
                        <span class="font-medium" id="summary-subtotal">{{ $quote['subtotal_formatted'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Delivery</span>
                        <span class="font-medium" id="summary-shipping">{{ $quote['shipping_formatted'] ?? 'Select a state' }}</span>
                    </div>
                    <div class="flex justify-between border-t border-gray-200 pt-3">
                        <span class="text-lg font-semibold">Total</span>
                        <span class="text-lg font-semibold" id="summary-total">{{ $quote['total_formatted'] }}</span>
                    </div>
                    <p class="text-sm text-gray-500" id="summary-currency">Charged in {{ $quote['currency'] === 'NGN' ? 'Nigerian naira (NGN)' : 'US dollars (USD)' }}.</p>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="font-semibold text-lg mb-4">Payment Method</h3>
                <div class="bg-green-50 p-4 rounded-lg">
                    <img src="{{asset('images/paystack-ii.webp')}}" alt="Secured by Paystack">
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('checkout-form');
    const submitButton = document.getElementById('checkout-submit');
    const countrySelect = document.getElementById('country');
    const stateField = document.getElementById('state-field');
    const summary = document.getElementById('order-summary');
    const countries = @json($countryData);
    const quoteUrl = @json(route('checkout.quote'));
    const storageUrl = @json(asset('storage'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const inputClass = @json($inputClass);
    let pending = null;

    function currentState() {
        const field = document.getElementById('state');
        return field ? field.value : '';
    }

    function renderStateField(code) {
        const country = countries[code];
        let field;

        if (country && country.states.length) {
            field = document.createElement('select');
            field.appendChild(new Option('Select a state', ''));
            country.states.forEach(function (name) {
                field.appendChild(new Option(name, name));
            });
        } else {
            field = document.createElement('input');
            field.type = 'text';
            field.autocomplete = 'address-level1';
        }

        field.id = 'state';
        field.name = 'state';
        field.required = true;
        field.className = inputClass;
        field.addEventListener('change', requestQuote);

        stateField.replaceChildren(field);
    }

    function renderItems(items) {
        const container = document.getElementById('summary-items');
        container.replaceChildren(...items.map(function (item) {
            const row = document.createElement('div');
            row.className = 'flex justify-between items-center mb-4';
            row.innerHTML = '<div class="flex items-center"><div class="w-16 h-16 rounded overflow-hidden mr-4 shrink-0"><img alt="" class="w-full h-full object-cover"></div><div><h4 class="font-medium"></h4><p class="text-sm text-gray-600"></p></div></div><div class="text-right"><p class="font-medium"></p><p class="text-sm text-gray-600"></p></div>';
            row.querySelector('img').src = storageUrl + '/' + item.image;
            row.querySelector('h4').textContent = item.name;
            row.querySelector('.flex.items-center p').textContent = item.size || '';
            const amounts = row.querySelectorAll('.text-right p');
            amounts[0].textContent = item.line_total_formatted;
            amounts[1].textContent = item.quantity + ' × ' + item.unit_price_formatted;
            return row;
        }));
    }

    function renderQuote(quote) {
        renderItems(quote.items);
        document.getElementById('summary-subtotal').textContent = quote.subtotal_formatted;
        document.getElementById('summary-shipping').textContent = quote.shipping_ready ? quote.shipping_formatted : 'Select a state';
        document.getElementById('summary-total').textContent = quote.total_formatted;
        document.getElementById('summary-currency').textContent = 'Charged in ' + (quote.currency === 'NGN' ? 'Nigerian naira (NGN)' : 'US dollars (USD)') + '.';
    }

    function requestQuote() {
        if (pending) {
            pending.abort();
        }
        pending = new AbortController();
        summary.setAttribute('aria-busy', 'true');

        fetch(quoteUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ country: countrySelect.value, state: currentState() }),
            signal: pending.signal
        })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Quote failed');
            }
            return response.json();
        })
        .then(renderQuote)
        .catch(function (error) {
            if (error.name !== 'AbortError') {
                document.getElementById('summary-shipping').textContent = 'Could not update. Please try again.';
            }
        })
        .finally(function () {
            summary.removeAttribute('aria-busy');
        });
    }

    countrySelect.addEventListener('change', function () {
        renderStateField(countrySelect.value);
        requestQuote();
    });

    const initialState = document.getElementById('state');
    if (initialState) {
        initialState.addEventListener('change', requestQuote);
    }

    form.addEventListener('submit', function (event) {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }
        form.dataset.submitting = 'true';
        submitButton.disabled = true;
        submitButton.textContent = 'Redirecting to Paystack…';
    });

    window.addEventListener('pageshow', function () {
        form.dataset.submitting = 'false';
        submitButton.disabled = false;
        submitButton.textContent = 'Pay securely with Paystack';
    });
});
</script>
@endpush
@endsection
