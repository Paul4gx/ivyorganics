<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The 36 states and the FCT. New rows get a NULL fee (country default).
     */
    private array $states = [
        'Abia' => 'AB', 'Adamawa' => 'AD', 'Akwa Ibom' => 'AK', 'Anambra' => 'AN',
        'Bauchi' => 'BA', 'Bayelsa' => 'BY', 'Benue' => 'BE', 'Borno' => 'BO',
        'Cross River' => 'CR', 'Delta' => 'DE', 'Ebonyi' => 'EB', 'Edo' => 'ED',
        'Ekiti' => 'EK', 'Enugu' => 'EN', 'FCT (Abuja)' => 'FC', 'Gombe' => 'GO',
        'Imo' => 'IM', 'Jigawa' => 'JI', 'Kaduna' => 'KD', 'Kano' => 'KN',
        'Katsina' => 'KT', 'Kebbi' => 'KE', 'Kogi' => 'KO', 'Kwara' => 'KW',
        'Lagos' => 'LA', 'Nasarawa' => 'NA', 'Niger' => 'NI', 'Ogun' => 'OG',
        'Ondo' => 'ON', 'Osun' => 'OS', 'Oyo' => 'OY', 'Plateau' => 'PL',
        'Rivers' => 'RI', 'Sokoto' => 'SO', 'Taraba' => 'TA', 'Yobe' => 'YO',
        'Zamfara' => 'ZA',
    ];

    /**
     * Known wrong or alternative names, keyed by normalised name.
     */
    private array $renames = [
        'calabar' => 'Cross River',
        'abuja' => 'FCT (Abuja)',
        'fct' => 'FCT (Abuja)',
        'fct abuja' => 'FCT (Abuja)',
        'abuja fct' => 'FCT (Abuja)',
        'abuja (fct)' => 'FCT (Abuja)',
        'federal capital territory' => 'FCT (Abuja)',
        'akwaibom' => 'Akwa Ibom',
        'nassarawa' => 'Nasarawa',
    ];

    public function up(): void
    {
        $nigeria = DB::table('shipping_countries')->where('code', 'NG')->first();

        if (! $nigeria) {
            return;
        }

        if (! Schema::hasTable('shipping_state_sync_log')) {
            Schema::create('shipping_state_sync_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shipping_state_id');
                $table->string('action');
                $table->string('old_name')->nullable();
                $table->string('new_name')->nullable();
                $table->timestamps();
            });
        }

        DB::transaction(function () use ($nigeria) {
            $canonical = collect($this->states)->keys()->mapWithKeys(fn ($name) => [$this->normalize($name) => $name]);

            foreach (DB::table('shipping_states')->where('shipping_country_id', $nigeria->id)->orderBy('id')->get() as $row) {
                $key = $this->normalize($row->name);
                $target = $this->renames[$key] ?? $canonical[$key] ?? null;

                if (! $target || $target === $row->name) {
                    continue;
                }

                $taken = DB::table('shipping_states')
                    ->where('shipping_country_id', $nigeria->id)
                    ->where('id', '!=', $row->id)
                    ->where('name', $target)
                    ->exists();

                if ($taken) {
                    if ($row->is_active) {
                        DB::table('shipping_states')->where('id', $row->id)->update(['is_active' => false, 'updated_at' => now()]);
                        $this->log($row->id, 'deactivated', $row->name, $target);
                    }

                    continue;
                }

                DB::table('shipping_states')->where('id', $row->id)->update(['name' => $target, 'updated_at' => now()]);
                $this->log($row->id, 'renamed', $row->name, $target);
            }

            $existing = DB::table('shipping_states')
                ->where('shipping_country_id', $nigeria->id)
                ->pluck('name')
                ->map(fn ($name) => $this->normalize($name))
                ->all();

            foreach ($this->states as $name => $code) {
                if (in_array($this->normalize($name), $existing, true)) {
                    continue;
                }

                $id = DB::table('shipping_states')->insertGetId([
                    'shipping_country_id' => $nigeria->id,
                    'name' => $name,
                    'code' => $code,
                    'shipping_fee' => null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->log($id, 'inserted', null, $name);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('shipping_state_sync_log')) {
            return;
        }

        DB::transaction(function () {
            foreach (DB::table('shipping_state_sync_log')->orderByDesc('id')->get() as $entry) {
                match ($entry->action) {
                    'inserted' => DB::table('shipping_states')->where('id', $entry->shipping_state_id)->delete(),
                    'renamed' => DB::table('shipping_states')->where('id', $entry->shipping_state_id)->update(['name' => $entry->old_name]),
                    'deactivated' => DB::table('shipping_states')->where('id', $entry->shipping_state_id)->update(['is_active' => true]),
                    default => null,
                };
            }
        });

        Schema::drop('shipping_state_sync_log');
    }

    private function normalize(string $name): string
    {
        $name = strtolower(trim($name));
        $name = str_replace('-', ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name);

        return preg_replace('/ state$/', '', $name);
    }

    private function log(int $stateId, string $action, ?string $old, ?string $new): void
    {
        DB::table('shipping_state_sync_log')->insert([
            'shipping_state_id' => $stateId,
            'action' => $action,
            'old_name' => $old,
            'new_name' => $new,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
