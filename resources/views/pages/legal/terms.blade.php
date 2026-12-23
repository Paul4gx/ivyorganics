@extends('pages.legal.layout')

@section('title', 'Terms and Conditions')
@section('heading', 'Terms and Conditions')

@section('policy')
    <div>
        <h2>About these terms</h2>
        <p>These terms apply when you buy from ivyorganicsng.com, operated by Ivy Organics [TO CONFIRM: registered business name and address]. By placing an order you agree to these terms, our <a href="{{ route('legal.privacy') }}" class="text-green-700 underline">Privacy Policy</a>, <a href="{{ route('legal.shipping') }}" class="text-green-700 underline">Shipping Policy</a> and <a href="{{ route('legal.returns') }}" class="text-green-700 underline">Returns Policy</a>.</p>
    </div>

    <div>
        <h2>Products</h2>
        <p>We describe our products as accurately as we can. Photos are for illustration, and packaging may change. Our products are cosmetics and wellness items, not medicines. They are not intended to diagnose, treat, cure or prevent any disease. Please read the ingredients before use, do a patch test, and speak to a doctor if you are pregnant, breastfeeding, taking medication or have a medical condition.</p>
    </div>

    <div>
        <h2>Prices and payment</h2>
        <p>Prices are shown in Nigerian naira for delivery in Nigeria and in US dollars for international delivery. Delivery costs are shown at checkout before you pay. Payments are processed securely by Paystack; we do not store your card details.</p>
    </div>

    <div>
        <h2>Orders</h2>
        <p>Your order is confirmed once payment is successful and you receive a confirmation email. We may cancel an order and refund you in full if a product is unavailable or a pricing error occurs.</p>
    </div>

    <div>
        <h2>Digital products and courses</h2>
        <p>[TO CONFIRM: terms for the Academy guide, including how it is delivered and whether refunds apply.]</p>
    </div>

    <div>
        <h2>Changes to these terms</h2>
        <p>We may update these terms. The version published when you place your order applies to that order.</p>
    </div>
@endsection
