<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;

final class FeeEditing
{
    public static function allowed(?User $user = null): bool
    {
        $user ??= auth()->user();
        if (! $user instanceof User || $user->role !== UserRole::Admin) {
            return false;
        }

        $only = config('reparto.fee_editor_email');
        if ($only === null || $only === '') {
            return true;
        }

        return strcasecmp((string) $user->email, (string) $only) === 0;
    }
}
