<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Garantiza strings UTF-8 válidos para JSON (Livewire, APIs) y evita datos corruptos al guardar.
 */
class Utf8Scrub implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || ! is_string($value)) {
            return $value;
        }

        if ($value === '') {
            return $value;
        }

        return mb_scrub($value, 'UTF-8');
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || ! is_string($value)) {
            return $value;
        }

        if ($value === '') {
            return $value;
        }

        return mb_scrub($value, 'UTF-8');
    }
}
