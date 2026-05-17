<?php

namespace App\Support;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Contexto de tienda activa para el panel Filament "tienda" (persistido en sesión).
 */
final class TiendaActiveShop
{
    /**
     * Clave en sesión (solicitud explícita del negocio).
     */
    public const SESSION_KEY = 'active_shop_id';

    /** @var array<int, int|null> */
    private static array $resolvedShopIdCache = [];

    /** @var array<int, Shop|null> */
    private static array $activeShopCache = [];

    public static function sessionKey(): string
    {
        return self::SESSION_KEY;
    }

    /**
     * Resuelve el id de tienda activa: una sola tienda del usuario se fija automáticamente en sesión;
     * si tiene varias, exige valor válido en sesión.
     */
    public static function resolveActiveShopId(?User $user = null): ?int
    {
        $user ??= Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        $uid = (int) $user->getKey();
        if (array_key_exists($uid, self::$resolvedShopIdCache)) {
            return self::$resolvedShopIdCache[$uid];
        }

        if ($user->relationLoaded('shops')) {
            $shops = $user->shops;
            $count = $shops->count();
            $shopsCollection = $shops;
        } else {
            $shopsRelation = $user->shops();
            $count = $shopsRelation->count();
            $shopsCollection = null;
        }

        if ($count === 0) {
            self::$resolvedShopIdCache[$uid] = null;

            return null;
        }

        if ($count === 1) {
            $id = (int) ($shopsCollection !== null
                ? $shopsCollection->first()->id
                : $user->shops()->firstOrFail()->id);
            session([self::SESSION_KEY => $id]);
            self::$resolvedShopIdCache[$uid] = $id;

            return $id;
        }

        $raw = session(self::SESSION_KEY);
        if ($raw === null || $raw === '') {
            self::$resolvedShopIdCache[$uid] = null;

            return null;
        }

        $id = (int) $raw;
        $valid = $shopsCollection !== null
            ? $shopsCollection->contains('id', $id)
            : $user->shops()->where('shops.id', $id)->exists();
        if (! $valid) {
            session()->forget(self::SESSION_KEY);
            self::$resolvedShopIdCache[$uid] = null;

            return null;
        }

        self::$resolvedShopIdCache[$uid] = $id;

        return $id;
    }

    public static function activeShop(?User $user = null): ?Shop
    {
        $user ??= Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        $uid = (int) $user->getKey();
        if (array_key_exists($uid, self::$activeShopCache)) {
            return self::$activeShopCache[$uid];
        }

        $id = self::resolveActiveShopId($user);
        if ($id === null) {
            self::$activeShopCache[$uid] = null;

            return null;
        }

        if ($user->relationLoaded('shops')) {
            $shop = $user->shops->firstWhere('id', $id);
            if ($shop !== null) {
                $shop->loadMissing('hub');
                self::$activeShopCache[$uid] = $shop;

                return $shop;
            }
        }

        $shop = Shop::query()->with('hub')->find($id);
        self::$activeShopCache[$uid] = $shop;

        return $shop;
    }

    public static function setActiveShop(User $user, int $shopId): void
    {
        $valid = $user->relationLoaded('shops')
            ? $user->shops->contains('id', $shopId)
            : $user->shops()->where('shops.id', $shopId)->exists();
        if (! $valid) {
            abort(403, 'No tienes acceso a esta tienda.');
        }

        session([self::SESSION_KEY => $shopId]);

        $uid = (int) $user->getKey();
        unset(self::$resolvedShopIdCache[$uid], self::$activeShopCache[$uid]);
    }

    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
        self::$resolvedShopIdCache = [];
        self::$activeShopCache = [];
    }
}
