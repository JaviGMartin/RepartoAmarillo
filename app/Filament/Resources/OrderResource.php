<?php

namespace App\Filament\Resources;

use App\Enums\FeeType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Pedidos';

    protected static ?int $navigationSort = 15;

    protected static ?string $modelLabel = 'Pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    protected static ?string $navigationGroup = 'Operaciones';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos del pedido (solo lectura)')
                    ->schema([
                        Forms\Components\TextInput::make('public_label_code')
                            ->label('Código de etiqueta')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\Select::make('shop_id')
                            ->label('Tienda')
                            ->relationship('shop', 'name', fn ($query) => $query->orderBy('name'))
                            ->disabled()
                            ->dehydrated(true),
                        Forms\Components\Select::make('hub_id')
                            ->label('Núcleo')
                            ->relationship('hub', 'name', fn ($query) => $query->orderBy('name'))
                            ->disabled()
                            ->dehydrated(true),
                        Forms\Components\Select::make('fee_type')
                            ->label('Tipo de tarifa')
                            ->options(collect(FeeType::cases())->mapWithKeys(
                                fn (FeeType $f): array => [$f->value => $f->label()]
                            ))
                            ->disabled()
                            ->dehydrated(true),
                        Forms\Components\TextInput::make('product_price')
                            ->label('Precio producto (€)')
                            ->numeric()
                            ->prefix('€')
                            ->disabled()
                            ->dehydrated(true),
                        Forms\Components\TextInput::make('delivery_fee')
                            ->label('Tarifa entrega (€)')
                            ->numeric()
                            ->prefix('€')
                            ->disabled()
                            ->dehydrated(true),
                        Forms\Components\TextInput::make('customer_address')
                            ->label('Dirección entrega')
                            ->disabled()
                            ->dehydrated(true),
                        Forms\Components\TextInput::make('customer_phone')
                            ->label('Teléfono cliente')
                            ->disabled()
                            ->dehydrated(true),
                    ])
                    ->columns(2)
                    ->collapsed(false),
                Forms\Components\Section::make('Gestión (admin)')
                    ->schema([
                        Forms\Components\Select::make('driver_id')
                            ->label('Repartidor')
                            ->relationship(
                                name: 'driver',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('role', UserRole::Driver)
                                    ->orderBy('name')
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('En Usuarios puede ver qué repartidores tienen el turno «Abierto». Si guarda con un repartidor sin turno, se mostrará un aviso y no se guardará.'),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options(collect(OrderStatus::cases())->mapWithKeys(
                                fn (OrderStatus $s): array => [$s->value => $s->label()]
                            ))
                            ->required()
                            ->native(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('en_bolsa')
                    ->label('Bolsa')
                    ->boolean()
                    ->trueIcon('heroicon-o-archive-box-arrow-down')
                    ->falseIcon('heroicon-o-minus-small')
                    ->trueColor('warning')
                    ->getStateUsing(fn (Order $record): bool => $record->status === OrderStatus::Pending
                        && $record->driver_id === null)
                    ->tooltip(fn (Order $record): string => ($record->status === OrderStatus::Pending
                        && $record->driver_id === null)
                        ? 'En bolsa de disponibles (auto-asignación)'
                        : 'Asignado o fuera de bolsa'),
                Tables\Columns\TextColumn::make('public_label_code')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->fontFamily(FontFamily::Mono),
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('hub.name')
                    ->label('Núcleo')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('shop.name')
                    ->label('Tienda')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('driver.name')
                    ->label('Repartidor')
                    ->placeholder('—')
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
                Tables\Columns\TextColumn::make('fee_type')
                    ->label('Tarifa')
                    ->formatStateUsing(fn (FeeType $state): string => $state->label())
                    ->toggleable(),
                Tables\Columns\TextColumn::make('product_price')
                    ->label('Producto')
                    ->money('EUR')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('hub_id')
                    ->label('Núcleo')
                    ->relationship('hub', 'name', fn ($query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('shop_id')
                    ->label('Tienda')
                    ->relationship('shop', 'name', fn ($query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(
                        fn (OrderStatus $s): array => [$s->value => $s->label()]
                    )),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return Builder<Order>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['shop', 'hub', 'driver']);
    }
}
