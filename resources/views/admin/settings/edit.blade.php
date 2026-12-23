<x-admin-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Store settings</h2>
    </x-slot>

    @php
        $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
        $help = 'mt-1 text-sm text-gray-500';
    @endphp

    @if($errors->any())
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white shadow-sm rounded-lg p-6 space-y-8">
        @csrf
        @method('PUT')

        <fieldset class="space-y-5">
            <legend class="text-base font-semibold text-gray-900">Free delivery</legend>
            <p class="text-sm text-gray-600">Leave a box empty to switch free delivery off. It is off unless you enter an amount.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="free_delivery_ngn" class="block text-sm font-medium text-gray-700">Free delivery in Nigeria for orders over (₦)</label>
                    <input type="number" step="1" min="1" name="free_delivery_ngn" id="free_delivery_ngn" value="{{ old('free_delivery_ngn', $settings['free_delivery_ngn']) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="free_delivery_usd" class="block text-sm font-medium text-gray-700">Free international delivery for orders over ($)</label>
                    <input type="number" step="0.01" min="1" name="free_delivery_usd" id="free_delivery_usd" value="{{ old('free_delivery_usd', $settings['free_delivery_usd']) }}" class="{{ $input }}">
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-base font-semibold text-gray-900">Delivery times</legend>
            <p class="text-sm text-gray-600">Shown on product pages. Leave empty to hide.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="delivery_estimate_ng" class="block text-sm font-medium text-gray-700">Nigeria</label>
                    <input type="text" name="delivery_estimate_ng" id="delivery_estimate_ng" maxlength="100" placeholder="e.g. 2 to 5 working days" value="{{ old('delivery_estimate_ng', $settings['delivery_estimate_ng']) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="delivery_estimate_intl" class="block text-sm font-medium text-gray-700">International</label>
                    <input type="text" name="delivery_estimate_intl" id="delivery_estimate_intl" maxlength="100" placeholder="e.g. 7 to 14 working days" value="{{ old('delivery_estimate_intl', $settings['delivery_estimate_intl']) }}" class="{{ $input }}">
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="text-base font-semibold text-gray-900">Brand story</legend>
            <label for="brand_story" class="block text-sm font-medium text-gray-700">Our story (homepage)</label>
            <textarea name="brand_story" id="brand_story" rows="6" maxlength="3000" class="{{ $input }}">{{ old('brand_story', $settings['brand_story']) }}</textarea>
            <p class="{{ $help }}">A few short paragraphs about who you are and why you started. Leave empty to hide the section.</p>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-base font-semibold text-gray-900">Tracking</legend>
            <p class="text-sm text-gray-600">Leave empty to load no tracking scripts. Once set, product views, add to cart, checkout starts and purchases are reported.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="ga4_id" class="block text-sm font-medium text-gray-700">Google Analytics 4 measurement ID</label>
                    <input type="text" name="ga4_id" id="ga4_id" maxlength="25" placeholder="G-XXXXXXXXXX" value="{{ old('ga4_id', $settings['ga4_id']) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="meta_pixel_id" class="block text-sm font-medium text-gray-700">Meta (Facebook) Pixel ID</label>
                    <input type="text" name="meta_pixel_id" id="meta_pixel_id" maxlength="20" inputmode="numeric" value="{{ old('meta_pixel_id', $settings['meta_pixel_id']) }}" class="{{ $input }}">
                </div>
            </div>
        </fieldset>

        <div class="flex justify-end">
            <button type="submit" class="bg-indigo-600 py-2 px-4 rounded-md text-sm font-medium text-white hover:bg-indigo-700">Save settings</button>
        </div>
    </form>
</x-admin-layout>
