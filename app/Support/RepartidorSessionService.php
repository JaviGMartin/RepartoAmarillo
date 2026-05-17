<?php

namespace App\Support;

use App\Enums\DriverSessionStatus;
use App\Models\DriverSession;
use App\Models\User;
use Filament\Notifications\Notification;

final class RepartidorSessionService
{
    /**
     * Abre un turno de reparto para el usuario (repartidor autenticado).
     *
     * @return bool true si se creó un turno nuevo
     */
    public static function openSession(?User $user): bool
    {
        if ($user === null) {
            Notification::make()
                ->title('No autenticado.')
                ->danger()
                ->send();

            return false;
        }

        $driverId = (int) $user->id;

        if (DriverSession::activeForUserId($driverId) !== null) {
            Notification::make()
                ->title('Ya tienes un turno abierto.')
                ->body('Cierra el turno actual antes de abrir otro.')
                ->warning()
                ->send();

            return false;
        }

        DriverSession::query()->create([
            'driver_id' => $driverId,
            'opened_by_id' => $driverId,
            'opened_at' => now(),
            'status' => DriverSessionStatus::Open,
        ]);

        DriverSession::forgetActiveSessionCacheForDriver($driverId);

        Notification::make()
            ->title('Turno abierto')
            ->body('Ya puedes gestionar pedidos y verás las asignaciones de administración en este turno.')
            ->success()
            ->send();

        return true;
    }

    /**
     * Cierra el turno abierto del repartidor autenticado.
     *
     * @return bool true si se cerró
     */
    public static function closeSession(?User $user): bool
    {
        if ($user === null) {
            Notification::make()
                ->title('No autenticado.')
                ->danger()
                ->send();

            return false;
        }

        $driverId = (int) $user->id;

        $session = DriverSession::activeForUserId($driverId);
        if ($session === null) {
            Notification::make()
                ->title('No hay un turno abierto.')
                ->warning()
                ->send();

            return false;
        }

        $session->update([
            'status' => DriverSessionStatus::Closed,
            'closed_by_id' => $driverId,
            'closed_at' => now(),
        ]);

        DriverSession::forgetActiveSessionCacheForDriver($driverId);

        Notification::make()
            ->title('Turno cerrado')
            ->body('Puedes consultar pedidos de este turno en «Historial de turnos». Para trabajar de nuevo, abre un turno nuevo.')
            ->success()
            ->send();

        return true;
    }
}
