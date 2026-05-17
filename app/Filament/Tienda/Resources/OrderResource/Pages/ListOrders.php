<?php

namespace App\Filament\Tienda\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Tienda\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function table(Table $table): Table
    {
        return parent::table($table)->poll(function (): ?string {
            $tab = $this->activeTab;
            if ($tab === null || $tab === '') {
                $tab = $this->getDefaultActiveTab();
            }

            return $tab === 'sin_asignar' ? '60s' : null;
        });
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'sin_asignar' => Tab::make('Sin asignar')
                ->icon('heroicon-m-inbox')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query
                        ->where('status', OrderStatus::Pending)
                        ->whereNull('driver_id')
                ),
            'en_curso' => Tab::make('En curso')
                ->icon('heroicon-m-truck')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query->whereIn('status', [
                        OrderStatus::Assigned,
                        OrderStatus::OnRoute,
                    ])
                ),
            'finalizados' => Tab::make('Finalizados')
                ->icon('heroicon-m-check-badge')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query->whereIn('status', [
                        OrderStatus::Delivered,
                        OrderStatus::Cancelled,
                    ])
                ),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
