<?php

namespace App\Filament\Tienda\Resources\OrderResource\Pages;

use App\Filament\Tienda\Resources\OrderResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $breadcrumb = 'Detalle';

    public function mount(int | string $record): void
    {
        parent::mount($record);
        $this->getRecord()->loadMissing('driver');
    }

    public function getTitle(): string | Htmlable
    {
        $record = $this->getRecord();
        if (filled($record->public_label_code)) {
            return 'Pedido '.$record->public_label_code;
        }

        return 'Pedido #'.$record->getKey();
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => OrderResource::canEdit($this->getRecord())),
            DeleteAction::make()
                ->visible(fn (): bool => OrderResource::canDelete($this->getRecord())),
            Action::make('back')
                ->label('Volver al listado')
                ->url(OrderResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
