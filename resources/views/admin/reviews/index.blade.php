<x-admin-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reviews</h2>
    </x-slot>

    <div class="bg-white shadow-sm rounded-lg">
        <div class="p-6 space-y-6">
            <p class="text-sm text-gray-600">
                Customers can only send a review if their order number and email match a paid order for that product.
                Nothing is shown on the shop until you approve it.
            </p>

            <nav class="flex flex-wrap gap-2" aria-label="Filter reviews">
                @foreach(['pending' => 'Waiting for approval', 'approved' => 'Published', 'rejected' => 'Rejected'] as $key => $label)
                    <a href="{{ route('admin.reviews.index', ['status' => $key]) }}"
                       @if($status === $key) aria-current="page" @endif
                       class="rounded-full px-4 py-2 text-sm font-medium {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        {{ $label }} ({{ $counts[$key] ?? 0 }})
                    </a>
                @endforeach
            </nav>

            @forelse($reviews as $review)
                <article class="rounded-lg border border-gray-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $review->product?->name ?? 'Deleted product' }}</p>
                            <p class="text-sm text-gray-600">
                                {{ $review->name }} · {{ $review->rating }} out of 5 stars
                                · Order {{ $review->order?->order_number ?? 'deleted' }}
                                · {{ $review->created_at->format('d M Y') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($review->status !== 'approved')
                                <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button class="rounded-md bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700">Approve</button>
                                </form>
                            @endif
                            @if($review->status !== 'rejected')
                                <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        {{ $review->status === 'approved' ? 'Unpublish' : 'Reject' }}
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review for good?')">
                                @csrf @method('DELETE')
                                <button class="rounded-md px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Delete</button>
                            </form>
                        </div>
                    </div>
                    <p class="mt-3 whitespace-pre-line text-gray-800">{{ $review->body }}</p>
                </article>
            @empty
                <p class="text-gray-600">No reviews here.</p>
            @endforelse

            {{ $reviews->links() }}
        </div>
    </div>
</x-admin-layout>
