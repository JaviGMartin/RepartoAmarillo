<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShopResource\Pages;
use App\Enums\DeliveryBatchingMode;
use App\Models\Shop;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShopResource extends Resource
{
    protected static ?string $model = Shop::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Tiendas';

    protected static ?string $modelLabel = 'Tienda';

    protected static ?string $pluralModelLabel = 'Tiendas';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationGroup = 'Operaciones';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('hub_id')
                    ->label('Núcleo')
                    ->relationship('hub', 'name', fn ($query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('delivery_schedule_id')
                    ->label('Horario de reparto')
                    ->relationship('deliverySchedule', 'name', fn ($query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Opcional. Si no se elige, la tienda usa ventana de 30 min y tarifa estándar del grupo.'),
                Forms\Components\Select::make('delivery_batching_mode')
                    ->label('Modo de acumulación de lotes')
                    ->options(collect(DeliveryBatchingMode::cases())->mapWithKeys(
                        fn (DeliveryBatchingMode $m): array => [$m->value => $m->label()]
                    ))
                    ->default(DeliveryBatchingMode::Rolling->value)
                    ->required()
                    ->helperText(
                        'Franja con acumulación: los pedidos fuera de la ventana de reparto esperan al inicio de la siguiente franja; al abrirse, se reparten en lotes de hasta 4. El modo ventana mantiene la lógica por capacidad/tiempo y permite VIP.'
                    ),
                Forms\Components\Select::make('price_group_id')
                    ->label('Grupo de precios (solo esta tienda)')
                    ->relationship('priceGroup', 'name', fn ($query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Opcional. Si está vacío se usa el grupo del núcleo o el por defecto.'),
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->label('Slug')
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Opcional al crear: se genera automáticamente desde el nombre.'),
                Forms\Components\TextInput::make('phone')
                    ->label('Teléfono')
                    ->tel()
                    ->maxLength(255),
                Forms\Components\TextInput::make('address')
                    ->label('Dirección')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('deliverySchedule.name')
                    ->label('Horario reparto')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('delivery_batching_mode')
                    ->label('Lotes')
                    ->formatStateUsing(fn (?DeliveryBatchingMode $state): string => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('hub.name')
                    ->label('Núcleo')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('priceGroup.name')
                    ->label('Grupo precios')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Teléfono')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('Usuarios')
                    ->counts('users')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return Builder<Shop>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['hub', 'priceGroup', 'deliverySchedule']);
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
            'index' => Pages\ListShops::route('/'),
            'create' => Pages\CreateShop::route('/create'),
            'edit' => Pages\EditShop::route('/{record}/edit'),
        ];
    }
}
