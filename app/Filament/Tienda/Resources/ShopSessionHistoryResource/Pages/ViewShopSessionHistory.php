<?php

namespace App\Filament\Tienda\Resources\ShopSessionHistoryResource\Pages;

use App\Filament\Tienda\Resources\ShopSessionHistoryResource;
use App\Models\ShopSession;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Builder;

class ViewShopSessionHistory extends ViewRecord
{
    protected static string $resource = ShopSessionHistoryResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        /** @var ShopSession $model */
        $model = $this->getRecord();
        $model->loadSum(
            [
                'orders as pending_shop_product_for_ack' => fn (Builder $query): Builder => $query->pendingShopSettlement(),
            ],
            'product_price'
        );
        $model->loadMissing([
            'openedBy',
            'closedBy',
            'adminSettledBy',
            'shopSettlementAcknowledgedBy',
        ]);
    }

    public function getTitle(): string
    {
        /** @var ShopSession $record */
        $record = $this->getRecord();

        return 'Sesión n.º '.$record->id;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirmar_recepcion_liquidacion')
                ->label('Confirmo la recepción del importe liquidado')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Confirmar recepción')
                ->modalDescription('Confirma que la tienda ha recibido el importe correspondiente a la liquidación registrada por administración para esta sesión. Quedará constancia con su usuario.')
                ->visible(function (): bool {
                    /** @var ShopSession $r */
                    $r = $this->getRecord();

                    return $r->admin_settled_at !== null
                        && $r->shop_settlement_acknowledged_at === null;
                })
                ->action(function (): void {
                    /** @var ShopSession $r */
                    $r = $this->getRecord();
                    $r->update([
                        'shop_settlement_acknowledged_at' => now(),
                        'shop_settlement_acknowledged_by_id' => auth()->id(),
                    ]);
                    Notification::make()
                        ->title('Recepción confirmada.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
