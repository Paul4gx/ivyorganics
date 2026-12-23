<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Cart;
use App\Services\CheckoutPricing;
use App\Services\CurrencyService;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        protected PaystackService $paystack,
        protected Cart $cart,
        protected CheckoutPricing $pricing,
        protected CurrencyService $currency,
    ) {
    }

    public function index(Request $request)
    {
        $lines = $this->cart->lines($request);

        if ($lines->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Your cart is empty.');
        }

        $countries = $this->pricing->countries();
        $currentCurrency = $this->currency->getCurrentCurrency($request);

        $defaultCountry = $currentCurrency === 'NGN' ? 'NG' : 'US';
        $selectedCountry = old('country', $countries->contains('code', $defaultCountry) ? $defaultCountry : $countries->first()?->code);
        $selectedState = old('state');

        $quote = $this->pricing->format($this->pricing->quote(
            $lines,
            $countries->firstWhere('code', $selectedCountry),
            $selectedState,
            $currentCurrency
        ));

        return view('pages.checkout', compact('countries', 'quote', 'selectedCountry', 'selectedState'));
    }

    public function quote(Request $request)
    {
        $validated = $request->validate([
            'country' => 'nullable|string|max:10',
            'state' => 'nullable|string|max:255',
        ]);

        $country = $this->pricing->findCountry($validated['country'] ?? null);
        $quote = $this->pricing->quote(
            $this->cart->lines($request),
            $country,
            $validated['state'] ?? null,
            $this->currency->getCurrentCurrency($request)
        );

        $response = response()->json($this->pricing->format($quote));

        if ($country) {
            $response->withCookie(cookie('selected_currency', $quote['currency'], 60 * 24 * 30));
        }

        return $response;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'country' => ['required', 'string', Rule::exists('shipping_countries', 'code')->where('is_active', true)],
            'state' => 'required|string|max:255',
            'zip' => 'nullable|string|max:20',
            'terms' => 'accepted',
        ], [
            'terms.accepted' => 'Please accept the terms and privacy policy to continue.',
        ]);

        $lines = $this->cart->lines($request);

        if ($lines->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Your cart is empty.');
        }

        $country = $this->pricing->findCountry($validated['country']);

        if (! $this->pricing->stateIsValid($country, $validated['state'])) {
            throw ValidationException::withMessages([
                'state' => 'Please choose a delivery state from the list.',
            ]);
        }

        $quote = $this->pricing->quote($lines, $country, $validated['state']);

        $orderItems = $lines->map(function ($product) use ($quote) {
            $charged = collect($quote['items'])->firstWhere('id', $product->id);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'image' => $product->image,
                'price' => $product->price,
                'quantity' => $product->quantity,
                'total' => $product->line_total,
                'charged_price' => $charged['unit_price'],
                'charged_total' => $charged['line_total'],
            ];
        })->values();

        $order = Order::create([
            'order_number' => 'IVY-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'state' => $validated['state'],
            'zip' => $validated['zip'] ?? '',
            'country' => $country->code,
            'subtotal' => $quote['subtotal'],
            'shipping_fee' => $quote['shipping'],
            'total' => $quote['total'],
            'currency' => $quote['currency'],
            'payment_method' => 'paystack',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'order_items' => $orderItems,
        ]);

        $paystackData = [
            'amount' => (int) round($quote['total'] * 100),
            'email' => $validated['email'],
            'reference' => $order->order_number,
            'currency' => $quote['currency'],
            'callback_url' => route('checkout.verify'),
            'metadata' => [
                'order_id' => $order->id,
                'custom_fields' => [
                    [
                        'display_name' => 'Order Number',
                        'variable_name' => 'order_number',
                        'value' => $order->order_number
                    ]
                ]
            ]
        ];

        $response = $this->paystack->initializeTransaction($paystackData);

        if (($response['status'] ?? false) && isset($response['data']['authorization_url'])) {
            return redirect($response['data']['authorization_url']);
        }

        Log::warning('Paystack initialization failed', ['order' => $order->order_number, 'response' => $response]);

        return back()->withInput()->with('error', 'Payment initialization failed. Please try again.');
    }

    public function verify(Request $request)
    {
        $reference = (string) ($request->query('reference') ?: $request->query('trxref'));
        $order = $reference !== '' ? Order::where('order_number', $reference)->first() : null;

        if (! $order) {
            return redirect()->route('checkout')
                ->with('error', 'Payment verification failed. Please try again.');
        }

        if ($order->payment_status === 'paid') {
            return $this->paymentSucceeded($order);
        }

        $response = $this->paystack->verifyTransaction($reference);
        $data = $response['data'] ?? [];

        $expectedAmount = (int) round((float) $order->total * 100);
        $expectedCurrency = $order->currency ?: $this->currency->currencyForCountry($order->country);

        $successful = ($response['status'] ?? false) && ($data['status'] ?? null) === 'success';
        $amountMatches = (int) ($data['amount'] ?? -1) === $expectedAmount;
        $currencyMatches = strtoupper((string) ($data['currency'] ?? '')) === $expectedCurrency;

        if ($successful && $amountMatches && $currencyMatches) {
            $justPaid = Order::whereKey($order->id)
                ->where('payment_status', '!=', 'paid')
                ->update(['payment_status' => 'paid', 'paystack_reference' => $reference]);

            if ($justPaid) {
                $order->refresh();
                $this->sendOrderEmails($order);
            }

            return $this->paymentSucceeded($order);
        }

        if ($successful) {
            Log::warning('Paystack amount or currency mismatch', [
                'order' => $order->order_number,
                'expected_amount' => $expectedAmount,
                'paid_amount' => $data['amount'] ?? null,
                'expected_currency' => $expectedCurrency,
                'paid_currency' => $data['currency'] ?? null,
            ]);

            return redirect()->route('checkout')
                ->with('error', 'We could not confirm your payment amount. Please contact us on WhatsApp with order '.$order->order_number.'.');
        }

        return redirect()->route('checkout')
            ->with('error', 'Payment verification failed. Please try again.');
    }

    public function success()
    {
        if (!session()->has('order_id')) {
            return redirect()->route('home');
        }

        return view('checkout.success', [
            'orderId' => session('order_id')
        ]);
    }

    private function paymentSucceeded(Order $order)
    {
        return redirect()->route('checkout.success')
            ->with('order_id', $order->order_number)
            ->withoutCookie(Cart::COOKIE);
    }

    private function sendOrderEmails(Order $order): void
    {
        try {
            Mail::to($order->email)->send(new \App\Mail\OrderPlaced($order));
            Mail::to(config('mail.from.admin_email'))->send(new \App\Mail\NewOrderAdmin($order));
        } catch (\Throwable $e) {
            Log::error('Order emails failed for '.$order->order_number.': '.$e->getMessage());
        }
    }
}
