@extends('layouts.main')

@section('title', 'Academy')
@section('meta_description', 'Ivy Organics Academy: practical courses for starting and growing your own skin and hair care brand. Digital access, no delivery needed.')

@section('content')
    <section class="border-b hairline">
        <div class="page-container py-12 md:py-16">
            <p class="eyebrow">Ivy Organics Academy</p>
            <h1 class="mt-3 text-h1 font-bold">Learn to make and sell your own products</h1>
            <p class="mt-4 max-w-2xl text-lg text-ink-muted">
                Courses and guides from the Ivy Organics team. Courses have no delivery fee.
            </p>
        </div>
    </section>

    <section class="section" aria-labelledby="courses-heading">
        <div class="page-container">
            <h2 id="courses-heading" class="sr-only">Courses</h2>
            @if($courses->isEmpty())
                <div class="mx-auto max-w-md py-12 text-center">
                    <p class="text-lg text-ink">There are no courses open right now.</p>
                    <p class="mt-2 text-ink-muted">Message us on WhatsApp to hear about the next one.</p>
                    <x-ui.button :href="route('products.index')" class="mt-6" variant="secondary">Shop products instead</x-ui.button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-3">
                    @foreach($courses as $course)
                        <x-ui.product-card :product="$course" :eager="$loop->first" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
