<?php

namespace App\Http\Middleware;

use App\Enums\ShopSessionStatus;
use App\Filament\Tienda\Pages\ManageShopSession;
use App\Livewire\Tienda\ShopSessionSidebarPanel;
use App\Models\ShopSession;
use App\Models\User;
use App\Support\TiendaActiveShop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel "tienda": exige sesión abierta solo para el recurso Pedidos.
 * Inicio, datos de la tienda e historial de sesiones son accesibles sin sesión abierta.
 */
class EnsureShopSessionOpen
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return $next($request);
        }

        $panel = filament()->getCurrentPanel();
        if ($panel === null || $panel->getId() !== 'tienda') {
            return $next($request);
        }

        if ($this->allowsShopSessionControlLivewireRequest($request)) {
            return $next($request);
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            return $next($request);
        }

        if (! $user->shops()->exists()) {
            return $next($request);
        }

        $shopId = TiendaActiveShop::resolveActiveShopId($user);
        if ($shopId === null) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        $requiresOpenSession = $this->routeRequiresOpenShopSession($routeName)
            || $this->livewireUpdateRequiresOpenShopSession($request);

        if (! $requiresOpenSession) {
            return $next($request);
        }

        $hasOpen = ShopSession::query()
            ->where('shop_id', $shopId)
            ->where('status', ShopSessionStatus::Open)
            ->exists();

        if (! $hasOpen) {
            return redirect()->route('filament.tienda.pages.sesion-caja');
        }

        return $next($request);
    }

    private function routeRequiresOpenShopSession(?string $routeName): bool
    {
        if ($routeName === null) {
            return false;
        }

        return str_starts_with($routeName, 'filament.tienda.resources.orders.');
    }

    /**
     * Las peticiones a livewire/update no llevan el nombre de ruta de Filament; se usa el Referer.
     */
    private function livewireUpdateRequiresOpenShopSession(Request $request): bool
    {
        if ($request->route()?->getName() !== 'default.livewire.update') {
            return false;
        }

        $referer = (string) $request->headers->get('referer', '');
        $path = parse_url($referer, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return false;
        }

        return preg_match('#/tienda/orders(?:/|$|\?)#', $path) === 1;
    }

    /**
     * Peticiones Livewire de control de sesión (recuadro «Sesión» del menú y página homónima).
     */
    private function allowsShopSessionControlLivewireRequest(Request $request): bool
    {
        if ($request->route()?->getName() !== 'default.livewire.update') {
            return false;
        }

        foreach ((array) $request->input('components', []) as $component) {
            $raw = $component['snapshot'] ?? null;
            if (! is_string($raw)) {
                continue;
            }
            /** @var mixed $snapshot */
            $snapshot = json_decode($raw, true);
            if (! is_array($snapshot)) {
                continue;
            }
            if (($snapshot['memo']['name'] ?? null) === ManageShopSession::LIVEWIRE_MEMO_NAME
                || ($snapshot['memo']['name'] ?? null) === ShopSessionSidebarPanel::LIVEWIRE_MEMO_NAME) {
                return true;
            }
        }

        return false;
    }
}
