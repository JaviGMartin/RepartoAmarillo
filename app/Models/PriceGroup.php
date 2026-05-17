<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

class PriceGroup extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PriceGroup $group): void {
            if ($group->is_default) {
                static::query()->where('id', '!=', $group->id ?: 0)->update(['is_default' => false]);
            }
        });
    }

    /**
     * Grupo usado cuando Hub/Tienda no definen uno: marca is_default o id 1.
     */
    public static function defaultGroup(): self
    {
        $group = static::query()->where('is_default', true)->first();
        if ($group !== null) {
            return $group;
        }

        $group = static::query()->find(1);
        if ($group !== null) {
            return $group;
        }

        $group = static::query()->first();
        if ($group !== null) {
            return $group;
        }

        throw new RuntimeException(
            'No hay ningún grupo de precios configurado. Ejecuta migraciones y seeders.'
        );
    }

    /** @return HasMany<Fee, $this> */
    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class);
    }
}
