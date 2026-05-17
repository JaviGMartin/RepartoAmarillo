<?php

namespace App\Filament\Resources\DeliveryScheduleResource\Pages;

use App\Filament\Resources\DeliveryScheduleResource;
use App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeliverySchedule extends EditRecord
{
    protected static string $resource = DeliveryScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            ScheduleGridEditor::make([
                'record' => $this->getRecord(),
            ]),
        ];
    }

    /**
     * Una sola columna en el pie para que el widget use todo el ancho del contenido (documentación Filament).
     */
    public function getFooterWidgetsColumns(): int | string | array
    {
        return 1;
    }
}
