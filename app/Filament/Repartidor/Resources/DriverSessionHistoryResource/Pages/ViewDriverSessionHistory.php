<?php

namespace App\Filament\Repartidor\Resources\DriverSessionHistoryResource\Pages;

use App\Filament\Repartidor\Resources\DriverSessionHistoryResource;
use App\Models\DriverSession;
use Filament\Resources\Pages\ViewRecord;

class ViewDriverSessionHistory extends ViewRecord
{
    protected static string $resource = DriverSessionHistoryResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);
        $this->getRecord()->loadMissing(['openedBy', 'closedBy']);
    }

    public function getTitle(): string
    {
        /** @var DriverSession $record */
        $record = $this->getRecord();

        return 'Turno n.º '.$record->id;
    }
}
