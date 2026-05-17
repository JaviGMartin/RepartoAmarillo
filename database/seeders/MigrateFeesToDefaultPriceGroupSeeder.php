<?php

namespace Database\Seeders;

use App\Models\Fee;
use App\Models\PriceGroup;
use Illuminate\Database\Seeder;

/**
 * Idempotente: garantiza grupo por defecto y asigna fees sin grupo al «Grupo Estándar».
 */
class MigrateFeesToDefaultPriceGroupSeeder extends Seeder
{
    public function run(): void
    {
        $group = PriceGroup::query()->where('is_default', true)->first();
        if ($group === null) {
            $group = PriceGroup::query()->create([
                'name' => 'Grupo Estándar',
                'description' => 'Tarifas por defecto (seeder de datos).',
                'is_default' => true,
            ]);
        }

        Fee::query()->whereNull('price_group_id')->update(['price_group_id' => $group->id]);
    }
}
