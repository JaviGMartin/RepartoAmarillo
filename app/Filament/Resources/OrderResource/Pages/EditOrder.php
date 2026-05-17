<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\DriverSession;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Arr;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $driverIdRaw = $data['driver_id'] ?? null;

        if (filled($driverIdRaw)) {
            $driverId = (int) $driverIdRaw;

            if (DriverSession::activeForUserId($driverId) === null) {
                $driver = User::query()->find($driverId);
                $name = $driver?->name ?? 'El repartidor seleccionado';
                $this->mountAction('driverAssignBlocked', ['driverName' => $name]);
                throw (new Halt)->rollBackDatabaseTransaction();
            }
        }

        if (filled($driverIdRaw) && $this->statusValueIsPending($data['status'] ?? null)) {
            $data['status'] = OrderStatus::Assigned->value;
        }

        return $data;
    }

    /**
     * Ventana modal cuando el repartidor no tiene turno abierto (guardado cancelado).
     */
    public function driverAssignBlockedAction(): Action
    {
        return Action::make('driverAssignBlocked')
            ->modalHeading('No se puede asignar este repartidor')
            ->modalDescription(function (): string {
                $args = Arr::last($this->mountedActionsArguments ?? []) ?: [];
                $name = $args['driverName'] ?? 'El repartidor seleccionado';

                return '«'.$name.'» no tiene un turno de reparto abierto ahora. Asigne el pedido a otro repartidor que sí tenga el turno abierto (véalo en Usuarios → columna «Turno reparto») o indíquele que pulse «Abrir turno» en su panel. Los cambios no se han guardado.';
            })
            ->modalIcon('heroicon-o-exclamation-triangle')
            ->color('danger')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Entendido');
    }

    private function statusValueIsPending(mixed $status): bool
    {
        if ($status instanceof OrderStatus) {
            return $status === OrderStatus::Pending;
        }

        if ($status === null || $status === '') {
            return false;
        }

        $value = (string) $status;

        return $value === OrderStatus::Pending->value
            || strtolower($value) === 'pending';
    }
}
