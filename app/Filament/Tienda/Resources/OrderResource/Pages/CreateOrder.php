<?php

namespace App\Filament\Tienda\Resources\OrderResource\Pages;

use App\Filament\Tienda\Resources\OrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return OrderResource::applyCreateDefaults($data);
    }
}
