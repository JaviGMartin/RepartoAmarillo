<?php

namespace App\Filament\Repartidor\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Repartidor\Resources\OrderResource;
use App\Models\DriverSession;
use App\Models\Order;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function table(Table $table): Table
    {
        $table = parent::table($table)
            ->poll(function (): ?string {
                $tab = $this->activeTab;
                if ($tab === null || $tab === '') {
                    $tab = $this->getDefaultActiveTab();
                }

                return $tab === 'disponibles' ? '30s' : null;
            });

        $tab = $this->activeTab;
        if ($tab === null || $tab === '') {
            $tab = $this->getDefaultActiveTab();
        }

        if ($tab === 'disponibles') {
            $table = $table
                ->groups([
                    Group::make('batch_id')
                        ->column('batch_id')
                        ->titlePrefixedWithLabel(false)
                        ->getTitleFromRecordUsing(function (Order $record): string {
                            if ($record->batch_id === null) {
                                return 'Pedido individual (sin lote)';
                            }

                            $batch = $record->batch;
                            if ($batch === null) {
                                return 'Lote #'.(string) $record->batch_id;
                            }

                            $batch->loadMissing('orders');
                            $vip = $batch->orders->contains(fn (Order $o): bool => (bool) $o->is_vip);
                            $n = $batch->orders->count();
                            $expires = $batch->expires_at?->format('d/m H:i') ?? '—';
                            $prefix = $vip ? 'LOTE CON PRIORIDAD VIP — ' : '';

                            return $prefix.'Lote #'.$batch->id.' · '.$n.' pedido(s) · cierre '.$expires;
                        })
                        ->collapsible(),
                ])
                ->defaultGroup('batch_id')
                ->recordClasses(function (Order $record): ?string {
                    if ($record->batch_id === null) {
                        return (bool) $record->is_vip
                            ? 'bg-amber-50/80 dark:bg-amber-950/25 ring-1 ring-amber-400/60'
                            : null;
                    }

                    $batch = $record->batch;
                    if ($batch === null) {
                        return null;
                    }

                    $batch->loadMissing('orders');
                    if ($batch->orders->contains(fn (Order $o): bool => (bool) $o->is_vip)) {
                        return 'bg-amber-50/90 dark:bg-amber-950/30 ring-1 ring-amber-500/70';
                    }

                    return null;
                });
        }

        return $table;
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'disponibles' => Tab::make('Disponibles')
                ->icon('heroicon-m-inbox')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query
                        ->where('status', OrderStatus::Pending)
                        ->whereNull('driver_id')
                        ->orderByRaw(
                            '(case when orders.batch_id is null '.
                            'then (case when orders.is_vip then 1 else 0 end) '.
                            'else coalesce(('.
                            'select max(case when o2.is_vip then 1 else 0 end) from orders o2 where o2.batch_id = orders.batch_id'.
                            '), 0) end) desc'
                        )
                        ->orderByDesc('orders.created_at')
                ),
            'mi_turno' => Tab::make('Mi turno actual')
                ->icon('heroicon-m-arrow-path')
                ->modifyQueryUsing(function (Builder $query): Builder {
                    $session = DriverSession::activeForUserId((int) auth()->id());
                    if ($session === null) {
                        return $query->whereRaw('1 = 0');
                    }

                    return $query
                        ->where('driver_id', auth()->id())
                        ->where('driver_session_id', $session->id)
                        ->whereIn('status', [
                            OrderStatus::Assigned,
                            OrderStatus::OnRoute,
                            OrderStatus::Delivered,
                        ]);
                }),
            'sin_turno' => Tab::make('Sin turno vinculado')
                ->icon('heroicon-m-archive-box-x-mark')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query
                        ->where('driver_id', auth()->id())
                        ->whereNull('driver_session_id')
                ),
        ];
    }
}
