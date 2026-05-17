<?php

namespace App\Support;

use App\Enums\ShopSessionStatus;
use App\Models\Shop;
use App\Models\ShopSession;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

final class TiendaShopSessionService
{
    public const STALE_AFTER_HOURS = 24;

    /**
     * Abre una sesión para la tienda activa del usuario. Notifica el resultado.
     *
     * @return bool true si se creó una sesión nueva
     */
    public static function openSession(?User $user): bool
    {
        if ($user === null) {
            Notification::make()
                ->title('No autenticado.')
                ->danger()
                ->send();

            return false;
        }

        $shop = TiendaActiveShop::activeShop($user);
        if ($shop === null) {
            Notification::make()
                ->title('Selecciona una tienda activa antes de abrir la sesión.')
                ->danger()
                ->send();

            return false;
        }

        $userId = $user->id;

        try {
            $created = DB::transaction(function () use ($shop, $userId): bool {
                Shop::query()->whereKey($shop->id)->lockForUpdate()->first();

                if (ShopSession::query()->openForShop((int) $shop->id)->exists()) {
                    return false;
                }

                ShopSession::query()->create([
                    'shop_id' => $shop->id,
                    'opened_by_id' => $userId,
                    'opened_at' => now(),
                    'status' => ShopSessionStatus::Open,
                ]);

                ShopSession::forgetActiveSessionCacheForShop((int) $shop->id);

                return true;
            });
        } catch (\Throwable) {
            Notification::make()
                ->title('No se pudo abrir la sesión. Puede que otra persona acabe de abrirla; recargue la página o cierre la sesión antigua.')
                ->danger()
                ->send();

            return false;
        }

        if (! $created) {
            $existing = ShopSession::query()
                ->openForShop((int) $shop->id)
                ->first();

            if ($existing !== null && $existing->opened_at->lte(now()->subHours(self::STALE_AFTER_HOURS))) {
                Notification::make()
                    ->title('Debe cerrar la sesión anterior')
                    ->body(
                        'La sesión actual lleva más de 24 horas abierta. Ciérrela primero en el menú lateral (recuadro «Sesión»); después podrá abrir una sesión nueva con normalidad.'
                    )
                    ->danger()
                    ->persistent()
                    ->send();
            } else {
                Notification::make()
                    ->title('Ya hay una sesión abierta en esta tienda.')
                    ->body('Ciérrela si necesita abrir otra sesión.')
                    ->danger()
                    ->persistent()
                    ->send();
            }

            return false;
        }

        Notification::make()
            ->title('Sesión abierta')
            ->body('Ya puede crear pedidos.')
            ->success()
            ->send();

        return true;
    }

    /**
     * Cierra la sesión activa de la tienda del usuario.
     *
     * @return bool true si se cerró una sesión
     */
    public static function closeSession(?User $user): bool
    {
        if ($user === null) {
            Notification::make()
                ->title('No autenticado.')
                ->danger()
                ->send();

            return false;
        }

        $shop = TiendaActiveShop::activeShop($user);
        if ($shop === null) {
            Notification::make()
                ->title('Selecciona una tienda activa.')
                ->danger()
                ->send();

            return false;
        }

        $session = ShopSession::activeForShopId((int) $shop->id);
        if ($session === null) {
            Notification::make()
                ->title('No hay una sesión abierta.')
                ->warning()
                ->send();

            return false;
        }

        $session->update([
            'status' => ShopSessionStatus::Closed,
            'closed_by_id' => $user->id,
            'closed_at' => now(),
        ]);

        ShopSession::forgetActiveSessionCacheForShop((int) $shop->id);

        Notification::make()
            ->title('Sesión cerrada.')
            ->success()
            ->send();

        return true;
    }
}
