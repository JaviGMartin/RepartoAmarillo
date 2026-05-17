<?php

namespace App\Filament\Repartidor\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static bool $shouldRegisterNavigation = false;

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [];
    }
}
