<?php

namespace App\Filament\Repartidor\Pages;

use App\Models\DriverSession;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

class ManageDriverSession extends Page
{
    /**
     * @internal Debe coincidir con memo.name en las peticiones POST a livewire/update.
     */
    public const LIVEWIRE_MEMO_NAME = 'app.filament.repartidor.pages.manage-driver-session';

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Mi turno';

    protected static ?string $title = 'Mi turno de reparto';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'sesion-turno';

    protected static string $view = 'filament.repartidor.pages.manage-driver-session';

    public function getOpenSession(): ?DriverSession
    {
        $user = auth()->user();
        if ($user === null) {
            return null;
        }

        return DriverSession::activeForUserId((int) $user->id);
    }

    public function getHeading(): string | Htmlable
    {
        return 'Turno de reparto';
    }
}
