<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hard-coded so the migration keeps working if config/catalog.php changes.
     */
    private array $map = [
        'face-care' => 'face',
        'body-care' => 'body',
        'hair-care' => 'hair',
        'full-package' => 'package',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('product_category_backups')) {
            Schema::create('product_category_backups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->string('old_category');
                $table->string('new_category');
                $table->timestamps();
            });
        }

        DB::transaction(function () {
            foreach ($this->map as $old => $new) {
                $ids = DB::table('products')->where('category', $old)->pluck('id');

                foreach ($ids as $id) {
                    DB::table('product_category_backups')->insert([
                        'product_id' => $id,
                        'old_category' => $old,
                        'new_category' => $new,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('products')->whereIn('id', $ids)->update(['category' => $new]);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_category_backups')) {
            return;
        }

        DB::transaction(function () {
            foreach (DB::table('product_category_backups')->get() as $backup) {
                DB::table('products')
                    ->where('id', $backup->product_id)
                    ->where('category', $backup->new_category)
                    ->update(['category' => $backup->old_category]);
            }
        });

        Schema::drop('product_category_backups');
    }
};
