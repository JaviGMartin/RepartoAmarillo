<?php

namespace App\Http\Controllers\Tienda;

use App\Support\TiendaActiveShop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SetActiveShopController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_id' => ['required', 'integer'],
            'return_to' => ['nullable', 'in:dashboard'],
        ]);

        $user = Auth::user();
        if ($user === null) {
            abort(403);
        }

        TiendaActiveShop::setActiveShop($user, (int) $validated['shop_id']);

        if (($validated['return_to'] ?? null) === 'dashboard') {
            return redirect()->route('filament.tienda.pages.dashboard');
        }

        return redirect()->back(302, [], route('filament.tienda.pages.dashboard'));
    }
}
