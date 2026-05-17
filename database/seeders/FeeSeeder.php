<?php

namespace Database\Seeders;

use App\Models\Fee;
use App\Models\PriceGroup;
use Illuminate\Database\Seeder;

class FeeSeeder extends Seeder
{
    public function run(): void
    {
        $group = PriceGroup::query()->where('is_default', true)->first()
            ?? PriceGroup::query()->firstOrFail();

        $rows = [
            [
                'key' => 'economico',
                'name' => 'Económico',
                'total_amount' => '1.50',
                'driver_base_share' => '1.20',
                'company_base_share' => '0.30',
            ],
            [
                'key' => 'estandar',
                'name' => 'Estándar',
                'total_amount' => '2.50',
                'driver_base_share' => '2.00',
                'company_base_share' => '0.50',
            ],
            [
                'key' => 'vip',
                'name' => 'VIP',
                'total_amount' => '5.00',
                'driver_base_share' => '4.00',
                'company_base_share' => '1.00',
            ],
        ];

        foreach ($rows as $row) {
            $key = $row['key'];
            Fee::query()->updateOrCreate(
                [
                    'price_group_id' => $group->id,
                    'key' => $key,
                ],
                array_merge($row, ['price_group_id' => $group->id])
            );
        }
    }
}
