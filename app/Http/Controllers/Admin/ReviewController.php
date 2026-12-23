<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), [Review::PENDING, Review::APPROVED, Review::REJECTED], true)
            ? $request->query('status')
            : Review::PENDING;

        $reviews = Review::with(['product:id,name', 'order:id,order_number'])
            ->where('status', $status)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = Review::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.reviews.index', compact('reviews', 'status', 'counts'));
    }

    public function update(Request $request, Review $review)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Review::APPROVED, Review::REJECTED, Review::PENDING])],
        ]);

        $review->update([
            'status' => $validated['status'],
            'approved_at' => $validated['status'] === Review::APPROVED ? ($review->approved_at ?? now()) : null,
        ]);

        $message = match ($validated['status']) {
            Review::APPROVED => 'Review approved. It is now visible on the product page.',
            Review::REJECTED => 'Review rejected. It will not be shown.',
            default => 'Review moved back to pending.',
        };

        return back()->with('success', $message);
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }
}
