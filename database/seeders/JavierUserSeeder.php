<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Hub;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;

class JavierUserSeeder extends Seeder
{
    /**
     * Usuario admin vinculado a una tienda: accede a /admin y /tienda.
     */
    public function run(): void
    {
        $hub = Hub::query()->first()
            ?? Hub::query()->create([
                'name' => 'Hub principal',
                'code' => 'main',
            ]);

        $shop = Shop::query()->where('slug', 'javier')->first()
            ?? Shop::query()->create([
                'hub_id' => $hub->id,
                'name' => 'Tienda Javier',
                'slug' => 'javier',
                'phone' => null,
                'address' => null,
            ]);

        $user = User::query()->updateOrCreate(
            ['email' => 'javier@repartoamarillo.local'],
            [
                'name' => 'Javier',
                'password' => '1234',
                'role' => UserRole::Admin,
            ]
        );
        $user->shops()->syncWithoutDetaching([$shop->id]);
    }
}
