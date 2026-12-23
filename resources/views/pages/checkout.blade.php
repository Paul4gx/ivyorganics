@extends('layouts.main')

@section('title', 'Checkout')
@section('robots', 'noindex, follow')

@php
    $countryData = $countries->mapWithKeys(fn ($country) => [
        $country->code => ['name' => $country->name, 'states' => $country->states->pluck('name')->values()],
    ]);
    $selectedStates = $countryData[$selectedCountry]['states'] ?? collect();
    $inputClass = 'field-input';
@endphp

@push('analytics')
    <script type="application/json" data-analytics-event="begin_checkout">{!! json_encode([
        'currency' => $quote['currency'],
        'value' => $quote['subtotal'],
        'items' => collect($quote['items'])->map(fn ($item) => [
            'item_id' => (string) $item['id'],
            'item_name' => $item['name'],
            'price' => $item['unit_price'],
            'quantity' => $item['quantity'],
        ])->values()->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="page-container pb-section pt-10 md:pt-14">
    <h1 class="text-h1 font-bold">Checkout</h1>
    <p class="mt-2 text-ink-muted">No account needed. Fill in your details and pay securely with Paystack.</p>
    <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_24rem] lg:gap-14">
        <!-- Checkout Form -->
        <div>
            @if($errors->any())
                <div class="mb-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    Please check the highlighted fields below.
                </div>
            @endif

            <form method="POST" action="{{ route('checkout.submit') }}" id="checkout-form" novalidate>
                @csrf

                <div class="mb-8">
                    <h2 class="mb-4 text-h3 font-semibold">Contact details</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="first-name" class="field-label">First Name *</label>
                            <input type="text" id="first-name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required class="{{ $inputClass }}" @error('first_name') aria-invalid="true" aria-describedby="first-name-error" @enderror>
                            @error('first_name')<p id="first-name-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="last-name" class="field-label">Last Name *</label>
                            <input type="text" id="last-name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required class="{{ $inputClass }}" @error('last_name') aria-invalid="true" aria-describedby="last-name-error" @enderror>
                            @error('last_name')<p id="last-name-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="email" class="field-label">Email Address *</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="{{ $inputClass }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-4">
                        <label for="phone" class="field-label">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" required class="{{ $inputClass }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                        @error('phone')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mb-8 border-t hairline pt-8">
                    <h2 class="mb-4 text-h3 font-semibold">Delivery address</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="country" class="field-label">Country *</label>
                            <select id="country" name="country" autocomplete="country" required class="{{ $inputClass }}" @error('country') aria-invalid="true" aria-describedby="country-error" @enderror>
                                @foreach($countries as $country)
                                    <option value="{{ $country->code }}" @selected($selectedCountry === $country->code)>{{ $country->name }}</option>
                                @endforeach
                            </select>
                            @error('country')<p id="country-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="state" class="field-label">State / Province *</label>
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
                            @error('state')<p id="state-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="address" class="field-label">Street Address *</label>
                        <input type="text" id="address" name="address" value="{{ old('address') }}" autocomplete="street-address" required class="{{ $inputClass }}" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                        @error('address')<p id="address-error" class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label for="city" class="field-label">City *</label>
                            <input type="text" id="city" name="city" value="{{ old('city') }}" autocomplete="address-level2" required class="{{ $inputClass }}" @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
                            @error('city')<p id="city-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="zip" class="field-label">ZIP / Postal Code (optional)</label>
                            <input type="text" id="zip" name="zip" value="{{ old('zip') }}" autocomplete="postal-code" class="{{ $inputClass }}">
                            @error('zip')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="mb-6 border-t hairline pt-6">
                    <label class="flex min-h-tap items-start gap-3">
                        <input type="checkbox" name="terms" value="1" class="mt-0.5 h-5 w-5 rounded border-cream-300 text-forest-700 focus:ring-forest-600" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror>
                        <span class="text-ink">I agree to the <a href="{{ route('legal.terms') }}" target="_blank" class="text-forest-800 underline underline-offset-2">terms and conditions</a> and <a href="{{ route('legal.privacy') }}" target="_blank" class="text-forest-800 underline underline-offset-2">privacy policy</a></span>
                    </label>
                    @error('terms')<p id="terms-error" class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="mb-4 rounded-lg bg-cream-100 px-4 py-3" aria-live="polite">
                    <div class="flex items-baseline justify-between gap-4">
                        <span class="font-medium text-ink">Total to pay</span>
                        <span class="text-lg font-semibold tabular-nums text-forest-900" id="pay-total">{{ $quote['total_formatted'] }}</span>
                    </div>
                    <p class="mt-0.5 text-sm text-ink-muted" id="pay-shipping">
                        @if(! $quote['needs_delivery']) No delivery fee for courses.
                        @elseif($quote['free_delivery']) Includes free delivery.
                        @elseif($quote['shipping_ready']) Includes {{ $quote['shipping_formatted'] }} delivery.
                        @else Choose your state to see the delivery cost.
                        @endif
                    </p>
                </div>
                <button type="submit" id="checkout-submit" data-fab-avoid class="btn-primary btn-lg w-full">Pay securely with Paystack</button>
                <p class="mt-3 flex items-center justify-center gap-2 text-center text-sm text-ink-muted"><x-icon name="lock" class="h-3 w-3" /> You'll be redirected to Paystack to complete payment.</p>
            </form>
        </div>

        <!-- Order Summary -->
        <aside aria-labelledby="order-summary-heading" class="lg:sticky lg:top-36 lg:self-start">
            <div class="rounded-card bg-cream-50 p-6 ring-1 ring-inset ring-cream-300" id="order-summary" aria-live="polite">
                <h2 id="order-summary-heading" class="mb-4 text-h3 font-semibold">Your order</h2>
                <div class="mb-4 border-b hairline pb-4" id="summary-items">
                    @foreach($quote['items'] as $item)
                        <div class="flex justify-between items-center mb-4">
                            <div class="flex items-center">
                                <div class="w-16 h-16 rounded-lg overflow-hidden mr-4 shrink-0 bg-white ring-1 ring-inset ring-cream-300">
                                    <img {{ product_image_attrs($item['image'], '64px') }} alt="" width="64" height="64" class="w-full h-full object-contain">
                                </div>
                                <div>
                                    <h3 class="font-poppins font-medium text-ink">{{ $item['name'] }}</h3>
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
                    <p class="text-sm text-ink-muted" id="summary-currency">Charged in {{ $quote['currency'] === 'NGN' ? 'Nigerian naira (NGN)' : 'US dollars (USD)' }}.</p>
                </div>
                <div class="mt-6 border-t hairline pt-5">
                    <img src="{{ asset('images/paystack-ii.webp') }}" alt="Secured by Paystack. Mastercard, Visa and Verve accepted." width="1194" height="348" class="mx-auto max-h-16 w-auto" loading="lazy">
                </div>
            </div>
        </aside>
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
            row.innerHTML = '<div class="flex items-center"><div class="w-16 h-16 rounded-lg overflow-hidden mr-4 shrink-0 bg-white ring-1 ring-inset ring-cream-300"><img alt="" class="w-full h-full object-contain"></div><div><h3 class="font-poppins font-medium text-ink"></h3><p class="text-sm text-gray-600"></p></div></div><div class="text-right"><p class="font-medium"></p><p class="text-sm text-gray-600"></p></div>';
            row.querySelector('img').src = storageUrl + '/' + item.image;
            row.querySelector('h3').textContent = item.name;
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
        document.getElementById('pay-total').textContent = quote.total_formatted;
        document.getElementById('pay-shipping').textContent = !quote.needs_delivery
            ? 'No delivery fee for courses.'
            : quote.free_delivery
                ? 'Includes free delivery.'
                : quote.shipping_ready
                    ? 'Includes ' + quote.shipping_formatted + ' delivery.'
                    : 'Choose your state to see the delivery cost.';
        document.getElementById('summary-currency').textContent = 'Charged in ' + (quote.currency === 'NGN' ? 'Nigerian naira (NGN)' : 'US dollars (USD)') + '.';
        document.querySelectorAll('[data-currency-label]').forEach(function (label) {
            label.textContent = (quote.currency === 'NGN' ? '₦ ' : '$ ') + quote.currency;
        });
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

    function fieldMessage(field) {
        if (field.type === 'checkbox') return 'Please accept the terms and privacy policy to continue.';
        if (field.validity.valueMissing) {
            const label = form.querySelector('label[for="' + field.id + '"]');
            const name = label ? label.textContent.replace('*', '').replace('(optional)', '').trim() : 'This field';
            return field.tagName === 'SELECT' ? 'Please choose your ' + name.toLowerCase() + '.' : 'Please enter your ' + name.toLowerCase() + '.';
        }
        if (field.validity.typeMismatch && field.type === 'email') return 'Please enter a valid email address, like name@example.com.';
        return field.validationMessage;
    }

    function setFieldError(field, message) {
        const id = (field.id || field.name) + '-error';
        let error = document.getElementById(id);
        const container = field.type === 'checkbox' ? field.closest('label').parentElement : field.parentElement;

        if (!message) {
            field.removeAttribute('aria-invalid');
            if (error) error.remove();
            return;
        }
        if (!error) {
            error = document.createElement('p');
            error.id = id;
            error.className = 'field-error';
            container.appendChild(error);
        }
        error.textContent = message;
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', id);
    }

    function showInlineErrors() {
        const invalid = Array.from(form.querySelectorAll('input, select, textarea')).filter(function (field) {
            const bad = !field.checkValidity();
            setFieldError(field, bad ? fieldMessage(field) : '');
            return bad;
        });
        if (invalid.length) invalid[0].focus();
    }

    form.addEventListener('change', function (event) {
        const field = event.target;
        if (field.getAttribute('aria-invalid') === 'true' && field.checkValidity()) setFieldError(field, '');
    });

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
            showInlineErrors();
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
