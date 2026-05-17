<?php

namespace App\Http\Middleware;

use App\Filament\Repartidor\Pages\ManageDriverSession;
use App\Livewire\Repartidor\SessionToolbar;
use App\Models\DriverSession;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel repartidor: exige turno abierto para gestionar pedidos (recurso Pedidos).
 * Historial de turnos, liquidaciones y la página «Mi turno» son accesibles sin turno abierto.
 */
class EnsureDriverSessionOpen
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
        if ($panel === null || $panel->getId() !== 'repartidor') {
            return $next($request);
        }

        if ($this->allowsSessionControlLivewireRequest($request)) {
            return $next($request);
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        $requiresOpen = $this->routeRequiresOpenDriverSession($routeName)
            || $this->livewireUpdateRequiresOpenDriverSession($request);

        if (! $requiresOpen) {
            return $next($request);
        }

        if (DriverSession::activeForUserId((int) $user->id) !== null) {
            return $next($request);
        }

        return redirect()->route('filament.repartidor.pages.sesion-turno');
    }

    private function routeRequiresOpenDriverSession(?string $routeName): bool
    {
        if ($routeName === null) {
            return false;
        }

        return str_starts_with($routeName, 'filament.repartidor.resources.pedidos.');
    }

    private function livewireUpdateRequiresOpenDriverSession(Request $request): bool
    {
        if ($request->route()?->getName() !== 'default.livewire.update') {
            return false;
        }

        $referer = (string) $request->headers->get('referer', '');
        $path = parse_url($referer, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return false;
        }

        return preg_match('#/repartidor/pedidos(?:/|$|\?)#', $path) === 1;
    }

    /**
     * Peticiones Livewire del toolbar de turno y de la página «Mi turno».
     */
    private function livewireAllowsWithoutOpenDriverSession(Request $request): bool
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
            $name = $snapshot['memo']['name'] ?? null;
            if ($name === ManageDriverSession::LIVEWIRE_MEMO_NAME
                || $name === SessionToolbar::LIVEWIRE_MEMO_NAME) {
                return true;
            }
        }

        return false;
    }

    private function allowsSessionControlLivewireRequest(Request $request): bool
    {
        return $this->livewireAllowsWithoutOpenDriverSession($request);
    }
}
