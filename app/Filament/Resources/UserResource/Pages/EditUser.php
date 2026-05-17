<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Si el usuario ya no es admin ni personal de tienda, se limpian vínculos
     * con tiendas (el relation manager no está disponible en ese rol).
     */
    protected function afterSave(): void
    {
        if (! in_array($this->record->role, [UserRole::ShopStaff, UserRole::Admin], true)) {
            $this->record->shops()->detach();
        }
    }
}
