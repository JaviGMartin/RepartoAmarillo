<?php

namespace App\Filament\Tienda\Resources;

use App\Enums\BatchStatus;
use App\Enums\DeliveryBatchingMode;
use App\Enums\FeeType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Tienda\Resources\OrderResource\Pages;
use App\Models\Batch;
use App\Models\Order;
use App\Models\ShopSession;
use App\Services\OrderBatchingService;
use App\Support\DeliveryPricing;
use App\Support\DeliveryScheduleResolver;
use App\Support\FeeMargins;
use App\Support\TiendaActiveShop;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Infolists;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Pedidos';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    protected static ?string $recordTitleAttribute = 'public_label_code';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Placeholder::make('smart_route_summary')
                    ->label('')
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->content(function (Get $get): HtmlString {
                        $shop = TiendaActiveShop::activeShop(auth()->user());
                        if ($shop === null) {
                            return new HtmlString('<p class="text-sm text-gray-500 dark:text-gray-400">Seleccione una tienda activa y abra sesión para ver la ventana de salida y la tarifa.</p>');
                        }

                        $shop->loadMissing(['deliverySchedule.slots', 'hub']);
                        $isVip = (bool) $get('is_vip');

                        if ($isVip) {
                            return new HtmlString(
                                '<div class="rounded-lg border border-amber-200/80 dark:border-amber-500/40 bg-amber-50/90 dark:bg-amber-950/40 p-4 space-y-1 text-sm">'.
                                '<p class="font-semibold text-amber-900 dark:text-amber-100">Envío VIP · salida inmediata</p>'.
                                '<p class="text-amber-800 dark:text-amber-200">Tarifa aplicada: <strong>'.e(FeeType::Vip->label()).'</strong> (clave <code>vip</code> en su grupo de precios).</p>'.
                                '<p class="text-amber-800/90 dark:text-amber-200/90">Se cerrará cualquier lote pendiente de esta tienda y este pedido pasará con prioridad máxima.</p>'.
                                '</div>'
                            );
                        }
                        $inSlot = DeliveryScheduleResolver::activeSlotForShop($shop) !== null;

                        if ($shop->delivery_batching_mode === DeliveryBatchingMode::ScheduledSlot && ! $inSlot) {
                            $pending = Batch::query()
                                ->where('shop_id', $shop->id)
                                ->where('hub_id', $shop->hub_id)
                                ->where('status', BatchStatus::Pending)
                                ->withCount('orders')
                                ->first();

                            $anchor = DeliveryScheduleResolver::nextAccumulationAnchor($shop);
                            $nextAt = $anchor !== null
                                ? $anchor['releaseAt']->timezone(config('app.timezone'))->format('d/m/Y H:i')
                                : '—';
                            $feeType = DeliveryPricing::resolveFeeTypeForShop($shop, false);
                            $turnoCount = (int) ($pending?->orders_count ?? 0);
                            $expiresOut = $pending?->expires_at !== null
                                ? $pending->expires_at->timezone(config('app.timezone'))->format('d/m/Y H:i')
                                : '— (se fija al crear el primer pedido del lote)';

                            $scheduleNote = $shop->deliverySchedule === null
                                ? 'Sin horario asignado: no se puede acumular por franja; revise la configuración.'
                                : 'Horario: '.e($shop->deliverySchedule->name).'.';

                            return new HtmlString(
                                '<div class="rounded-lg border border-sky-200/80 dark:border-sky-500/40 bg-sky-50/90 dark:bg-sky-950/40 p-4 space-y-1 text-sm">'.
                                '<p class="font-semibold text-sky-900 dark:text-sky-100">Acumulación hasta el inicio del reparto</p>'.
                                '<p class="text-sky-800 dark:text-sky-200">'.$scheduleNote.'</p>'.
                                '<p class="text-sky-800 dark:text-sky-200">Próximo inicio de franja (liberación del lote): <strong>'.e($nextAt).'</strong></p>'.
                                '<p class="text-sky-800 dark:text-sky-200">Cierre programado del lote pendiente: <strong>'.e($expiresOut).'</strong></p>'.
                                '<p class="text-sky-800 dark:text-sky-200">Pedidos en este lote: <strong>'.$turnoCount.'</strong>. Fuera de la franja activa no se cierra solo por llegar a '.OrderBatchingService::CAPACITY_ORDERS.' pedidos; al abrirse la franja se reparten en grupos de hasta '.OrderBatchingService::CAPACITY_ORDERS.'.</p>'.
                                '<p class="text-sky-800 dark:text-sky-200">Tarifa aplicada al crear el pedido: <strong>'.e($feeType->label()).'</strong>.</p>'.
                                '</div>'
                            );
                        }


                        $pending = Batch::query()
                            ->where('shop_id', $shop->id)
                            ->where('hub_id', $shop->hub_id)
                            ->where('status', BatchStatus::Pending)
                            ->withCount('orders')
                            ->first();

                        $slot = DeliveryScheduleResolver::activeSlotForShop($shop);
                        $feeType = DeliveryScheduleResolver::feeTypeFromSlot($slot);
                        $feeLabel = $feeType->label();

                        $turnoCount = (int) ($pending?->orders_count ?? 0);
                        $max = OrderBatchingService::CAPACITY_ORDERS;
                        $expires = $pending?->expires_at;
                        $expiresOut = $expires !== null ? $expires->timezone(config('app.timezone'))->format('d/m/Y H:i') : '— (se fija al crear el primer pedido del lote)';

                        $scheduleNote = $shop->deliverySchedule === null
                            ? 'Sin horario asignado: se usa ventana de '.DeliveryScheduleResolver::fallbackMaxWindowMinutes().' min y tarifa estándar.'
                            : 'Horario: '.e($shop->deliverySchedule->name).'.';

                        return new HtmlString(
                            '<div class="rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50/90 dark:bg-gray-900/50 p-4 space-y-1 text-sm">'.
                            '<p class="font-semibold text-gray-900 dark:text-gray-100">Ventana de salida ordinaria</p>'.
                            '<p class="text-gray-700 dark:text-gray-300">'.$scheduleNote.'</p>'.
                            '<p class="text-gray-700 dark:text-gray-300">Próxima hora de cierre del lote vigente: <strong>'.e($expiresOut).'</strong></p>'.
                            '<p class="text-gray-700 dark:text-gray-300">Pedidos acumulados en este turno: <strong>'.$turnoCount.'</strong> / '.$max.'</p>'.
                            '<p class="text-gray-700 dark:text-gray-300">Tarifa de la franja actual: <strong>'.e($feeLabel).'</strong></p>'.
                            '</div>'
                        );
                    })
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_vip')
                    ->label('Envío VIP (entrega inmediata)')
                    ->helperText('Salida inmediata, tarifa VIP y cierre forzado del lote pendiente.')
                    ->default(false)
                    ->live()
                    ->visible(function (string $operation): bool {
                        if ($operation !== 'create') {
                            return false;
                        }

                        $shop = TiendaActiveShop::activeShop(auth()->user());

                        return $shop?->delivery_batching_mode !== DeliveryBatchingMode::ScheduledSlot;
                    })
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('product_price')
                    ->label('Precio del producto (€)')
                    ->numeric()
                    ->prefix('€')
                    ->required()
                    ->minValue(0)
                    ->step(0.01),
                Forms\Components\TextInput::make('customer_name')
                    ->label('Nombre del cliente')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('customer_address')
                    ->label('Dirección de entrega')
                    ->required()
                    ->maxLength(500),
                Forms\Components\TextInput::make('customer_phone')
                    ->label('Teléfono del cliente')
                    ->tel()
                    ->required()
                    ->maxLength(50),
                Forms\Components\Radio::make('payment_method')
                    ->label('Pago en tienda / cobro en destino')
                    ->options(collect(PaymentMethod::cases())->mapWithKeys(
                        fn (PaymentMethod $m): array => [$m->value => $m->label()]
                    )->all())
                    ->required()
                    ->inline()
                    ->helperText('Efectivo o datáfono: cobras el total al entregar. Pagado en tienda: el cliente ya liquidó en el comercio.')
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Etiqueta')
                    ->icon('heroicon-m-tag')
                    ->schema([
                        TextEntry::make('public_label_code')
                            ->label('Código único (etiqueta / reparto)')
                            ->placeholder('—')
                            ->copyable()
                            ->columnSpanFull(),
                    ]),
                Infolists\Components\Section::make('Resumen')
                    ->icon('heroicon-m-clipboard-document-list')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Creado')
                            ->dateTime('d/m/Y H:i')
                            ->columnSpan(1),
                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                            ->color(fn (OrderStatus $state): string => match ($state) {
                                OrderStatus::Pending => 'gray',
                                OrderStatus::Assigned => 'info',
                                OrderStatus::OnRoute => 'warning',
                                OrderStatus::Delivered => 'success',
                                OrderStatus::Cancelled => 'danger',
                            })
                            ->columnSpan(1),
                        TextEntry::make('driver.name')
                            ->label('Repartidor')
                            ->placeholder('Sin asignar')
                            ->columnSpan(1),
                    ]),
                Infolists\Components\Section::make('Importes')
                    ->icon('heroicon-m-banknotes')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('is_vip')
                            ->label('VIP')
                            ->formatStateUsing(fn (?bool $state): string => $state ? 'Sí (prioridad)' : 'No')
                            ->badge()
                            ->color(fn (?bool $state): string => $state ? 'danger' : 'gray')
                            ->columnSpan(1),
                        TextEntry::make('fee_type')
                            ->label('Tarifa')
                            ->formatStateUsing(fn (FeeType $state): string => $state->label())
                            ->columnSpan(1),
                        TextEntry::make('order_total')
                            ->label('Total (producto + envío)')
                            ->getStateUsing(function (TextEntry $component): string {
                                $record = $component->getRecord();
                                if (! $record instanceof Order) {
                                    return '—';
                                }

                                return number_format((float) $record->orderGrandTotal(), 2, ',', '.').' €';
                            })
                            ->columnSpan(1),
                        TextEntry::make('product_price')
                            ->label('Precio producto')
                            ->money('EUR')
                            ->columnSpan(1),
                        TextEntry::make('delivery_fee')
                            ->label('Gastos de envío')
                            ->money('EUR')
                            ->columnSpan(1),
                    ]),
                Infolists\Components\Section::make('Cliente y pago')
                    ->icon('heroicon-m-user')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('customer_name')
                            ->label('Nombre')
                            ->columnSpan(1),
                        TextEntry::make('customer_phone')
                            ->label('Teléfono')
                            ->columnSpan(1),
                        TextEntry::make('customer_address')
                            ->label('Dirección de entrega')
                            ->columnSpanFull(),
                        TextEntry::make('payment_method')
                            ->label('Pago')
                            ->formatStateUsing(fn (?PaymentMethod $state): string => $state?->label() ?? '—')
                            ->columnSpan(1),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('public_label_code')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('is_vip')
                    ->label('VIP')
                    ->boolean()
                    ->trueIcon('heroicon-o-bolt')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('fee_type')
                    ->label('Tarifa')
                    ->formatStateUsing(fn (FeeType $state): string => $state->label()),
                Tables\Columns\TextColumn::make('product_price')
                    ->label('Producto')
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->searchable(),
                Tables\Columns\TextColumn::make('customer_phone')
                    ->label('Teléfono')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => match ($state) {
                        OrderStatus::Pending => 'gray',
                        OrderStatus::Assigned => 'info',
                        OrderStatus::OnRoute => 'warning',
                        OrderStatus::Delivered => 'success',
                        OrderStatus::Cancelled => 'danger',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Order $record): bool => static::canEdit($record)),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Order $record): bool => static::canDelete($record)),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Order>
     */
    public static function getEloquentQuery(): Builder
    {
        $shopId = TiendaActiveShop::resolveActiveShopId(auth()->user());
        $sessionId = $shopId !== null ? ShopSession::activeForShopId($shopId)?->id : null;

        return parent::getEloquentQuery()
            ->where('shop_id', $shopId ?? 0)
            ->where('shop_session_id', $sessionId ?? 0);
    }

    public static function canCreate(): bool
    {
        $shopId = TiendaActiveShop::resolveActiveShopId(auth()->user());
        if ($shopId === null) {
            return false;
        }

        return ShopSession::activeForShopId($shopId) !== null;
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof Order
            && TiendaActiveShop::resolveActiveShopId(auth()->user()) === (int) $record->shop_id;
    }

    public static function tiendaCanModifyOrder(Order $record): bool
    {
        $shopId = TiendaActiveShop::resolveActiveShopId(auth()->user());
        if ($shopId !== (int) $record->shop_id) {
            return false;
        }

        $sessionId = ShopSession::activeForShopId($shopId)?->id;
        if ($sessionId === null || (int) $record->shop_session_id !== (int) $sessionId) {
            return false;
        }

        return $record->status === OrderStatus::Pending
            && $record->driver_id === null;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof Order && static::tiendaCanModifyOrder($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyCreateDefaults(array $data): array
    {
        $user = auth()->user();
        if ($user === null) {
            throw ValidationException::withMessages([
                'shop' => 'No autenticado.',
            ]);
        }

        $shop = TiendaActiveShop::activeShop($user);
        if ($shop === null) {
            throw ValidationException::withMessages([
                'shop' => 'Selecciona una tienda activa antes de crear pedidos.',
            ]);
        }

        $session = ShopSession::activeForShopId((int) $shop->id);
        if ($session === null) {
            throw ValidationException::withMessages([
                'shop' => 'Abra una sesión antes de crear pedidos.',
            ]);
        }

        $isVip = (bool) ($data['is_vip'] ?? false);

        if ($shop->delivery_batching_mode === DeliveryBatchingMode::ScheduledSlot) {
            $isVip = false;
        }

        $feeType = DeliveryPricing::resolveFeeTypeForShop($shop, $isVip);

        if (! DeliveryPricing::feeExists($feeType, $shop)) {
            throw ValidationException::withMessages([
                'is_vip' => $isVip
                    ? 'La tarifa VIP no está configurada para su zona o grupo de precios. Contacte con administración.'
                    : 'La tarifa automática de esta franja no está configurada. Contacte con administración.',
            ]);
        }

        $shop->loadMissing('hub');

        $data['shop_id'] = $shop->id;
        $data['shop_session_id'] = $session->id;
        $data['hub_id'] = $shop->hub_id;
        $data['status'] = OrderStatus::Pending->value;
        $data['fee_type'] = $feeType->value;
        $data['is_vip'] = $isVip;
        $data['delivery_fee'] = FeeMargins::expectedDeliveryTotal($feeType, $shop);

        [$repartidor, $empresa] = FeeMargins::split($feeType, $shop);
        FeeMargins::assertSharesMatchDeliveryFee((string) $data['delivery_fee'], $repartidor, $empresa);
        $data['repartidor_share'] = $repartidor;
        $data['empresa_share'] = $empresa;

        $data['driver_id'] = null;
        $data['delivered_at'] = null;

        return $data;
    }
}
