<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Readable product URLs (/products/carrot-extract-oil-100ml). Old
 * /products/{id} links keep working and 301-redirect to the slug.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
        });

        $used = [];

        DB::table('products')->orderBy('id')->get(['id', 'name'])->each(function ($product) use (&$used) {
            $base = Str::slug($product->name) ?: 'product';
            if (ctype_digit($base)) {
                $base = 'product-'.$base;
            }

            $slug = $base;
            for ($i = 2; in_array($slug, $used, true); $i++) {
                $slug = $base.'-'.$i;
            }
            $used[] = $slug;

            DB::table('products')->where('id', $product->id)->update(['slug' => $slug]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
