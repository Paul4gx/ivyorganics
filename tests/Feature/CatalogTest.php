<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_category_lists_only_its_own_products(): void
    {
        $products = collect(config('catalog.categories'))->keys()->mapWithKeys(fn ($key) => [
            $key => Product::factory()->create(['name' => "Only In {$key} Product", 'category' => $key]),
        ]);

        foreach ($products as $category => $product) {
            $response = $this->get(route('products.index', ['category' => $category]));

            $response->assertOk()
                ->assertSee($product->name)
                ->assertSee('of 1 product');

            $products->except($category)->each(fn ($other) => $response->assertDontSee($other->name));
        }
    }

    public function test_old_category_links_redirect_permanently_to_the_canonical_key(): void
    {
        $this->get('/products?category=body-care&sort=price_asc')
            ->assertRedirect(route('products.index', ['category' => 'body', 'sort' => 'price_asc']))
            ->assertStatus(301);
    }

    public function test_category_search_and_sort_work_together(): void
    {
        Product::factory()->create(['name' => 'Shea Hair Butter Mix', 'category' => 'hair', 'price' => 15000]);
        Product::factory()->create(['name' => 'Shea Hair Shampoo', 'category' => 'hair', 'price' => 10000]);
        Product::factory()->create(['name' => 'Hair Growth Oil', 'category' => 'hair', 'price' => 3000, 'description' => 'Rosemary and castor oil.', 'tagline' => 'For edges.']);
        Product::factory()->create(['name' => 'Shea Body Butter', 'category' => 'body', 'price' => 9000]);

        $this->get('/products?category=hair&q=shea&sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Shea Hair Shampoo', 'Shea Hair Butter Mix'])
            ->assertDontSee('Hair Growth Oil')
            ->assertDontSee('Shea Body Butter')
            ->assertSee('of 2 products');

        $this->get('/products?category=hair&q=shea&sort=price_desc')
            ->assertSeeInOrder(['Shea Hair Butter Mix', 'Shea Hair Shampoo']);
    }

    public function test_search_covers_the_full_description(): void
    {
        Product::factory()->create([
            'name' => 'NMA Herbal Black Soap',
            'tagline' => 'Traditional African black soap.',
            'description' => str_repeat('A gentle daily cleanser for face and body. ', 5).'Made with plantain skin ash.',
        ]);

        $this->get('/products?q=plantain')
            ->assertOk()
            ->assertSee('NMA Herbal Black Soap');
    }

    public function test_every_active_product_is_reachable_through_pagination(): void
    {
        $active = Product::factory()->count(15)->create();
        $inactive = Product::factory()->inactive()->create(['name' => 'Hidden Discontinued Product']);

        $first = $this->get('/products')->assertOk()->assertSee('page=2', false);
        $paginator = $first->viewData('products');
        $seen = collect();

        for ($page = 1; $page <= $paginator->lastPage(); $page++) {
            $seen = $seen->merge($this->get("/products?page={$page}")->viewData('products')->pluck('id'));
        }

        $this->assertEqualsCanonicalizing($active->pluck('id')->all(), $seen->all());
        $this->assertNotContains($inactive->id, $seen);
    }

    public function test_product_urls_by_id_keep_working(): void
    {
        $product = Product::factory()->create(['name' => 'Carrot Extract Oil']);

        $this->get("/products/{$product->id}")
            ->assertStatus(301)
            ->assertRedirect('/products/carrot-extract-oil');

        $this->get('/products/carrot-extract-oil')
            ->assertOk()
            ->assertSee('Carrot Extract Oil')
            ->assertDontSee('(24 reviews)');
    }

    public function test_category_migration_normalises_legacy_values_and_can_be_reversed(): void
    {
        $migration = require database_path('migrations/2026_12_23_000001_normalize_product_categories.php');

        $body = Product::factory()->create(['category' => 'body']);
        $legacy = collect(['body-care', 'hair-care', 'face-care', 'full-package'])
            ->mapWithKeys(fn ($category) => [$category => Product::factory()->create(['category' => $category])]);

        $migration->up();

        $this->assertSame('body', $legacy['body-care']->fresh()->category);
        $this->assertSame('hair', $legacy['hair-care']->fresh()->category);
        $this->assertSame('face', $legacy['face-care']->fresh()->category);
        $this->assertSame('package', $legacy['full-package']->fresh()->category);
        $this->assertSame('body', $body->fresh()->category);

        $migration->down();

        $this->assertSame('hair-care', $legacy['hair-care']->fresh()->category);
        $this->assertSame('body', $body->fresh()->category);
        $this->assertFalse(DB::getSchemaBuilder()->hasTable('product_category_backups'));
    }
}
