<?php

namespace App\Filament\Tienda\Pages;

use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

class SelectActiveShop extends Page
{
    protected static ?string $slug = 'select-active-shop';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.tienda.pages.select-active-shop';

    public function getHeading(): string | Htmlable
    {
        return 'Seleccionar tienda activa';
    }

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        abort_unless($user->shops()->exists(), 403);

        if ($user->shops()->count() <= 1) {
            $this->redirect(route('filament.tienda.pages.dashboard'));
        }
    }
}
