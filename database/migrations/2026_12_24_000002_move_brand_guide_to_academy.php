<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "Easy Steps to Owning Your Own Skin/Hair Care Brand" guide is a course,
 * not a physical product: it moves to the Academy page and has no delivery fee.
 */
return new class extends Migration
{
    private const NAME_PATTERN = '%easy steps to owning%';

    public function up(): void
    {
        DB::table('products')
            ->whereRaw('LOWER(name) LIKE ?', [self::NAME_PATTERN])
            ->update(['type' => 'course']);
    }

    public function down(): void
    {
        DB::table('products')
            ->whereRaw('LOWER(name) LIKE ?', [self::NAME_PATTERN])
            ->update(['type' => 'product']);
    }
};
