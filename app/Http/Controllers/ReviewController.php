<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Reviews from verified buyers: the order number and email must match a paid
 * order that contains the product. Reviews wait for admin approval.
 */
class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $validated = $request->validateWithBag('review', [
            'order_number' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:80',
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|min:10|max:2000',
        ]);

        $order = Order::paid()
            ->where('order_number', strtoupper(trim($validated['order_number'])))
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($validated['email']))])
            ->first();

        $bought = $order && collect($order->order_items)->contains(
            fn ($item) => (int) ($item['id'] ?? $item['product_id'] ?? 0) === $product->id
        );

        if (! $bought) {
            throw ValidationException::withMessages([
                'order_number' => 'We could not find a paid order with this product for that order number and email.',
            ])->errorBag('review');
        }

        if (Review::where('product_id', $product->id)->where('order_id', $order->id)->exists()) {
            throw ValidationException::withMessages([
                'order_number' => 'You have already reviewed this product for this order. Thank you!',
            ])->errorBag('review');
        }

        Review::create([
            'product_id' => $product->id,
            'order_id' => $order->id,
            'name' => $validated['name'],
            'rating' => $validated['rating'],
            'body' => $validated['body'],
            'status' => Review::PENDING,
        ]);

        return redirect()
            ->to(route('products.show', $product).'#reviews')
            ->with('review_submitted', true);
    }
}
