<?php

namespace App\Filament\Resources\ShopResource\Pages;

use App\Filament\Resources\ShopResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateShop extends CreateRecord
{
    protected static string $resource = ShopResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['slug'] ?? '') === '' && filled($data['name'] ?? null)) {
            $data['slug'] = Str::slug((string) $data['name']);
        }
        if (($data['slug'] ?? '') === '') {
            throw ValidationException::withMessages([
                'slug' => 'Indica un nombre válido para generar el slug, o escribe el slug a mano.',
            ]);
        }

        return $data;
    }
}
