<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Services\ProductImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function jsonLd(string $html): array
    {
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $match);

        return json_decode($match[1] ?? '[]', true) ?: [];
    }

    public function test_products_get_readable_unique_slugs(): void
    {
        $first = Product::factory()->create(['name' => 'Shea Butter Cream (250ml)']);
        $second = Product::factory()->create(['name' => 'Shea Butter Cream 250ml']);
        $numeric = Product::factory()->create(['name' => '2024']);

        $this->assertSame('shea-butter-cream-250ml', $first->slug);
        $this->assertSame('shea-butter-cream-250ml-2', $second->slug);
        $this->assertSame('product-2024', $numeric->slug);
        $this->assertSame(url('/products/shea-butter-cream-250ml'), route('products.show', $first));
    }

    public function test_old_id_urls_redirect_permanently_and_keep_the_query(): void
    {
        $product = Product::factory()->create(['name' => 'Detox Tea']);

        $this->get("/products/{$product->id}?utm_source=whatsapp")
            ->assertStatus(301)
            ->assertRedirect('/products/detox-tea?utm_source=whatsapp');

        $this->get('/products/not-a-real-product')->assertNotFound();
    }

    public function test_admin_can_set_a_custom_slug_and_blank_keeps_the_current_one(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['name' => 'Hair Growth Oil']);
        $payload = fn (array $changes) => array_merge([
            'name' => $product->name,
            'price' => $product->price,
            'category' => $product->category,
            'description' => $product->description,
            'tagline' => $product->tagline,
            'type' => 'product',
            'is_active' => 1,
        ], $changes);

        $update = fn (array $changes) => $this->actingAs($admin)->from('/admin')
            ->put(route('admin.products.update', $product->fresh()), $payload($changes));

        $update(['slug' => 'growth-oil'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('growth-oil', $product->fresh()->slug);
        $this->get('/products/hair-growth-oil')->assertNotFound();
        $this->get("/products/{$product->id}")->assertRedirect('/products/growth-oil');

        $update(['slug' => ''])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('growth-oil', $product->fresh()->slug);

        $update(['slug' => '12345'])->assertRedirect('/admin')->assertSessionHasErrors('slug');
        $update(['slug' => 'Bad Slug!'])->assertRedirect('/admin')->assertSessionHasErrors('slug');
    }

    public function test_pages_have_unique_titles_descriptions_and_canonicals(): void
    {
        $product = Product::factory()->create(['name' => 'Vitamin C Serum', 'tagline' => 'A light daily serum & glow boost.']);

        $this->get('/')
            ->assertSee('<title>Ivy Organics | Handcrafted Skin, Hair &amp; Wellness Products</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false);

        $this->get(route('products.show', $product))
            ->assertSee('<title>Vitamin C Serum | Ivy Organics</title>', false)
            ->assertSee('<meta name="description" content="A light daily serum &amp; glow boost.">', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', $product).'">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta property="og:image" content="'.asset('storage/products/test.webp').'">', false);

        $this->get('/products?category=face&sort=price_asc&utm_source=x')
            ->assertSee('<link rel="canonical" href="'.route('products.index', ['category' => 'face']).'">', false)
            ->assertDontSee('name="robots"', false);

        $this->get('/products?q=shea')->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('legal.terms'))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('cart'))->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_product_structured_data_uses_only_real_data(): void
    {
        $product = Product::factory()->create(['name' => 'Detox Tea', 'price' => 6500, 'category' => 'wellness']);

        $graph = collect($this->jsonLd($this->get(route('products.show', $product))->getContent())['@graph']);
        $item = $graph->firstWhere('@type', 'Product');

        $this->assertSame('Detox Tea', $item['name']);
        $this->assertSame('6500.00', $item['offers']['price']);
        $this->assertSame('NGN', $item['offers']['priceCurrency']);
        $this->assertArrayNotHasKey('availability', $item['offers']);
        $this->assertArrayNotHasKey('aggregateRating', $item);
        $this->assertSame(route('products.show', $product), last($graph->firstWhere('@type', 'BreadcrumbList')['itemListElement'])['item']);

        Review::create(['product_id' => $product->id, 'name' => 'Ada', 'rating' => 4, 'body' => 'Lovely.', 'status' => Review::APPROVED, 'approved_at' => now()]);
        Review::create(['product_id' => $product->id, 'name' => 'Bisi', 'rating' => 1, 'body' => 'Spam', 'status' => Review::PENDING]);

        $item = collect($this->jsonLd($this->get(route('products.show', $product))->getContent())['@graph'])->firstWhere('@type', 'Product');
        $this->assertEquals(4, $item['aggregateRating']['ratingValue']);
        $this->assertSame(1, $item['aggregateRating']['reviewCount']);
    }

    public function test_home_has_organization_and_site_search_data(): void
    {
        $types = collect($this->jsonLd($this->get('/')->getContent())['@graph'])->pluck('@type')->all();

        $this->assertSame(['Organization', 'WebSite'], $types);
    }

    public function test_sitemap_lists_active_products_and_non_empty_categories(): void
    {
        $live = Product::factory()->create(['name' => 'Detox Tea', 'category' => 'wellness']);
        Product::factory()->inactive()->create(['name' => 'Old Soap', 'category' => 'body']);
        Product::factory()->course()->create(['name' => 'Brand Course']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('products.show', $live).'</loc>', false)
            ->assertSee('<loc>'.e(route('products.index', ['category' => 'wellness'])).'</loc>', false)
            ->assertSee('<loc>'.route('academy').'</loc>', false)
            ->assertDontSee('old-soap')
            ->assertDontSee('category=body')
            ->assertDontSee('category=package');
    }

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /checkout')
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    public function test_no_third_party_libraries_or_trackers_load_by_default(): void
    {
        $html = $this->get('/')->getContent();

        foreach (['jquery', 'toastr', 'font-awesome', 'fontawesome', 'fonts.googleapis', 'googletagmanager', 'fbevents'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $html);
        }
    }

    public function test_tracking_ids_are_validated_and_load_their_scripts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['ga4_id' => 'UA-1234', 'meta_pixel_id' => 'abc'])
            ->assertSessionHasErrors(['ga4_id', 'meta_pixel_id']);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['ga4_id' => 'G-ABC123XYZ', 'meta_pixel_id' => '1234567890'])
            ->assertSessionHasNoErrors();

        $this->assertSame('G-ABC123XYZ', Setting::get('ga4_id'));
        $this->get('/')
            ->assertSee('googletagmanager.com/gtag/js?id=G-ABC123XYZ', false)
            ->assertSee("fbq('init', \"1234567890\")", false);
    }

    public function test_view_item_and_add_to_cart_data_use_the_shoppers_price(): void
    {
        $product = Product::factory()->create(['name' => 'Detox Tea', 'price' => 6500]);

        $this->get(route('products.show', $product))
            ->assertSee('data-analytics-event="view_item"', false)
            ->assertSee('"currency":"NGN","value":6500', false)
            ->assertSee('data-analytics-item="', false);
    }

    public function test_purchase_event_is_sent_once_for_a_paid_order(): void
    {
        $order = Order::create([
            'order_number' => 'IVY-TEST-1', 'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'ada@example.com',
            'phone' => '0800', 'address' => '1 Road', 'city' => 'Lagos', 'state' => 'Lagos', 'zip' => '100001', 'country' => 'NG',
            'subtotal' => 6500, 'shipping_fee' => 2000, 'total' => 8500, 'currency' => 'NGN',
            'payment_method' => 'paystack', 'payment_status' => 'paid', 'order_status' => 'processing',
            'order_items' => [['id' => 5, 'name' => 'Detox Tea', 'price' => 6500, 'charged_price' => 6500, 'quantity' => 1]],
        ]);

        $this->withSession(['order_id' => $order->order_number])->get(route('checkout.success'))
            ->assertOk()
            ->assertSee('data-analytics-event="purchase"', false)
            ->assertSee('"transaction_id":"IVY-TEST-1"', false)
            ->assertSee('"value":8500', false);

        $order->update(['payment_status' => 'pending']);
        $this->withSession(['order_id' => $order->order_number])->get(route('checkout.success'))
            ->assertDontSee('data-analytics-event="purchase"', false);
    }

    public function test_small_image_copies_feed_srcset(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('photo.jpg', 1000, 1000)->storeAs('products', 'photo.jpg', 'public');

        $this->assertSame(['src' => asset('storage/products/photo.jpg')], ProductImages::attributes($path, '50vw'));

        $this->assertTrue(ProductImages::makeSmall($path));
        Storage::disk('public')->assertExists('products/photo-480w.webp');

        $attributes = ProductImages::attributes($path, '50vw');
        $this->assertStringContainsString('photo-480w.webp 480w', $attributes['srcset']);
        $this->assertSame('50vw', $attributes['sizes']);
    }
}
