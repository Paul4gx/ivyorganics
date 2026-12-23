<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A NULL state fee means "use the country's default shipping fee".
     */
    public function up(): void
    {
        Schema::table('shipping_states', function (Blueprint $table) {
            $table->decimal('shipping_fee', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        $countryFees = DB::table('shipping_countries')->pluck('default_shipping_fee', 'id');

        DB::table('shipping_states')->whereNull('shipping_fee')->get(['id', 'shipping_country_id'])
            ->each(function ($state) use ($countryFees) {
                DB::table('shipping_states')->where('id', $state->id)->update([
                    'shipping_fee' => $countryFees[$state->shipping_country_id] ?? 0,
                ]);
            });

        Schema::table('shipping_states', function (Blueprint $table) {
            $table->decimal('shipping_fee', 10, 2)->nullable(false)->change();
        });
    }
};
