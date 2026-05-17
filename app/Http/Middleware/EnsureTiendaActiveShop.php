<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\TiendaActiveShop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTiendaActiveShop
{
    /**
     * Panel "tienda": asegura tienda activa en sesión (salvo login y página de elección).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if (in_array($routeName, [
            'filament.tienda.auth.login',
            'filament.tienda.auth.logout',
            'filament.tienda.pages.select-active-shop',
        ], true)) {
            return $next($request);
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            return $next($request);
        }

        $panel = filament()->getCurrentPanel();
        if ($panel === null || $panel->getId() !== 'tienda') {
            return $next($request);
        }

        if (! $user->shops()->exists()) {
            abort(403, 'No tienes tiendas asignadas.');
        }

        if (TiendaActiveShop::resolveActiveShopId($user) === null) {
            return redirect()->route('filament.tienda.pages.select-active-shop');
        }

        return $next($request);
    }
}
