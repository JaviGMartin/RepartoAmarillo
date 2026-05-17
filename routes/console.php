<?php

use App\Enums\UserRole;
use App\Filament\Resources\OrderResource;
use App\Filament\Tienda\Resources\ShopSessionHistoryResource;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dev:profile-filament-queries {target : admin-orders | tienda-shop-sessions}', function (string $target): void {
    $queries = [];

    DB::listen(function ($q) use (&$queries): void {
        $queries[] = ['sql' => $q->sql, 'bindings' => $q->bindings];
    });

    if ($target === 'admin-orders') {
        $user = User::query()->where('role', UserRole::Admin)->first();
        if ($user === null) {
            $this->error('No hay ningún usuario con rol administrador en la base de datos.');

            return;
        }
        Auth::login($user);
        OrderResource::getEloquentQuery()->limit(25)->get();
        $this->info('Contexto: listado admin de pedidos (hasta 25 filas, sin paginación Livewire).');
    } elseif ($target === 'tienda-shop-sessions') {
        $user = User::query()->where('role', UserRole::ShopStaff)->first();
        if ($user === null) {
            $this->error('No hay ningún usuario shop_staff para simular el panel tienda.');

            return;
        }
        Auth::login($user);
        $shopId = $user->shops()->value('id');
        if ($shopId === null) {
            $this->error('El usuario tienda no tiene tiendas asociadas.');

            return;
        }
        session(['active_shop_id' => (int) $shopId]);
        ShopSessionHistoryResource::getEloquentQuery()->limit(25)->get();
        $this->info('Contexto: historial de sesiones tienda (hasta 25 filas), sesión active_shop_id fijada.');
    } else {
        $this->error('Objetivo desconocido. Usa: admin-orders o tienda-shop-sessions.');

        return;
    }

    if ($queries === []) {
        return;
    }

    $this->newLine();
    $this->info('Consultas SQL ejecutadas: '.count($queries));
    foreach ($queries as $i => $row) {
        $n = $i + 1;
        $this->line("<fg=cyan>{$n}.</> {$row['sql']}");
    }
})->purpose('Cuenta y lista las consultas SQL de consultas Eloquent típicas de Filament (desarrollo)');
