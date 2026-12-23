<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MerchandisingTest extends TestCase
{
    use RefreshDatabase;

    public function test_bundle_savings_come_from_real_item_prices(): void
    {
        $cream = Product::factory()->create(['price' => 10000]);
        $soap = Product::factory()->create(['price' => 3000]);
        $bundle = Product::factory()->bundleOf([$cream, [$soap, 2]])->create(['name' => 'Glow Set', 'price' => 14000]);

        $this->assertEquals(2000, $bundle->bundleSavings());

        $this->get(route('products.show', $bundle))
            ->assertOk()
            ->assertSee('Save ₦2,000.00 compared with buying separately')
            ->assertSee("What's inside", false)
            ->assertSee('2 × '.$soap->name);
    }

    public function test_no_savings_shown_when_bundle_is_not_cheaper_or_an_item_is_off_sale(): void
    {
        $cream = Product::factory()->create(['price' => 10000]);
        $soap = Product::factory()->create(['price' => 3000]);

        $pricey = Product::factory()->bundleOf([$cream, $soap])->create(['price' => 13000]);
        $this->assertNull($pricey->bundleSavings());
        $this->get(route('products.show', $pricey))->assertDontSee('compared with buying separately');

        $soap->update(['is_active' => false]);
        $cheap = Product::factory()->bundleOf([$cream, $soap])->create(['price' => 9000]);
        $this->assertNull($cheap->bundleSavings());
        $this->get(route('products.show', $cheap))->assertDontSee('compared with buying separately');
    }

    public function test_dollar_savings_use_the_rounded_prices_shoppers_see(): void
    {
        // At the test rate of 0.001: 7,885 -> $7.89 (x2 = $15.78) and 14,000 -> $14.00.
        $soap = Product::factory()->create(['price' => 7885]);
        $bundle = Product::factory()->bundleOf([[$soap, 2]])->create(['price' => 14000]);

        $this->withCredentials()->withCookie('selected_currency', 'USD')
            ->get(route('products.show', $bundle))
            ->assertSee('Save $1.78');
    }

    public function test_pairs_well_with_prefers_admin_picks_then_shared_concerns(): void
    {
        $product = Product::factory()->create(['category' => 'face', 'concerns' => ['acne-dark-spots']]);
        $picked = Product::factory()->create(['name' => 'Picked Toner', 'category' => 'hair']);
        $sameConcern = Product::factory()->create(['name' => 'Spot Serum', 'category' => 'body', 'concerns' => ['acne-dark-spots']]);
        $sameCategory = Product::factory()->create(['name' => 'Face Wash', 'category' => 'face']);
        Product::factory()->create(['name' => 'Unrelated Tea', 'category' => 'wellness']);
        Product::factory()->course()->create(['name' => 'Some Course', 'category' => 'face']);

        $product->update(['pairs_with' => [$picked->id]]);

        $this->assertSame(['Picked Toner', 'Spot Serum', 'Face Wash'], $product->fresh()->pairsWell()->pluck('name')->all());
    }

    public function test_shop_can_filter_by_concern(): void
    {
        Product::factory()->create(['name' => 'Hair Growth Oil', 'concerns' => ['hair-loss']]);
        Product::factory()->create(['name' => 'Body Lotion', 'concerns' => ['dry-skin']]);

        $this->get(route('products.index', ['concern' => 'hair-loss']))
            ->assertOk()
            ->assertSee('Hair Growth Oil')
            ->assertDontSee('Body Lotion');
    }

    public function test_homepage_concerns_only_show_when_products_are_tagged(): void
    {
        Product::factory()->create();
        $this->get(route('home'))->assertViewHas('concerns', fn ($concerns) => $concerns->isEmpty());

        Product::factory()->create(['concerns' => ['dry-skin']]);
        $this->get(route('home'))
            ->assertViewHas('concerns', fn ($concerns) => $concerns->pluck('key')->all() === ['dry-skin'])
            ->assertSee(route('products.index', ['concern' => 'dry-skin']), false);
    }

    public function test_product_page_has_mobile_buy_bar_and_prefilled_whatsapp(): void
    {
        $product = Product::factory()->create(['name' => 'Shea Butter', 'how_to_use' => "Cleanse skin\nApply a small amount"]);

        $this->get(route('products.show', $product))
            ->assertSee('data-sticky-buy', false)
            ->assertSee('form="add-to-cart-form"', false)
            ->assertSee('data-fab-avoid', false)
            ->assertSee(rawurlencode('Hello Ivy Organics, I would like to enquire about Shea Butter.'), false)
            ->assertSee('How to use')
            ->assertSee('Apply a small amount');
    }

    public function test_admin_can_edit_the_new_product_fields(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $cream = Product::factory()->create(['price' => 10000]);
        $product = Product::factory()->create();

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Glow Set',
            'price' => 9000,
            'category' => 'package',
            'type' => 'product',
            'description' => 'A set.',
            'tagline' => 'Everything for glowing skin.',
            'is_active' => 1,
            'is_featured' => 1,
            'how_to_use' => "Step one\nStep two",
            'ingredients' => 'Shea butter, honey',
            'features' => ['Gentle', ''],
            'concerns' => ['dry-skin'],
            'pairs_with' => [$cream->id],
            'bundle_items' => [['id' => $cream->id, 'quantity' => 1], ['id' => '', 'quantity' => 1]],
            'gallery_new' => [UploadedFile::fake()->image('side.jpg', 1600, 900)],
        ])->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertTrue($product->is_featured);
        $this->assertSame(['dry-skin'], $product->concerns);
        $this->assertSame([$cream->id], $product->pairs_with);
        $this->assertSame([['id' => $cream->id, 'quantity' => 1]], $product->bundle_items);
        $this->assertSame(['Gentle'], $product->features);
        $this->assertCount(1, $product->gallery);
        Storage::disk('public')->assertExists($product->gallery[0]);

        // Photos are scaled, never cropped.
        [$width, $height] = getimagesize(Storage::disk('public')->path($product->gallery[0]));
        $this->assertSame([1200, 675], [$width, $height]);
    }

    public function test_admin_cannot_put_a_product_inside_its_own_bundle(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create();

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Set', 'price' => 1, 'category' => 'package', 'type' => 'product', 'description' => 'x',
            'tagline' => 'x', 'is_active' => 1,
            'bundle_items' => [['id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('bundle_items.0.id');
    }

    public function test_admin_forms_and_pages_render(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create();

        $this->actingAs($admin)->get(route('admin.products.create'))->assertOk()->assertSee('Shop by concern');
        $this->actingAs($admin)->get(route('admin.products.edit', $product))->assertOk()->assertSee('Bundle contents');
        $this->actingAs($admin)->get(route('admin.reviews.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('Free delivery');

        $this->actingAs($admin)->put(route('admin.settings.update'), ['free_delivery_ngn' => 50000, 'brand_story' => 'We started in Lagos.'])
            ->assertRedirect(route('admin.settings.edit'));

        $this->get(route('home'))->assertSee('We started in Lagos.');
    }
}
