<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('type')->default('product')->after('category');
            $table->text('how_to_use')->nullable()->after('ingredients');
            $table->json('concerns')->nullable()->after('how_to_use');
            $table->json('gallery')->nullable()->after('image');
            $table->json('bundle_items')->nullable()->after('concerns');
            $table->json('pairs_with')->nullable()->after('bundle_items');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['type', 'how_to_use', 'concerns', 'gallery', 'bundle_items', 'pairs_with']);
        });
    }
};
