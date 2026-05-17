<?php

namespace App\Filament\Tienda\Resources;

use App\Enums\DeliveryBatchingMode;
use App\Filament\Tienda\Resources\ShopResource\Pages;
use App\Models\Shop;
use App\Support\TiendaActiveShop;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShopResource extends Resource
{
    protected static ?string $model = Shop::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Mi tienda';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Tienda';

    protected static ?string $pluralModelLabel = 'Tiendas';

    public static function canView(Model $record): bool
    {
        $user = auth()->user();
        $activeId = TiendaActiveShop::resolveActiveShopId($user);

        return $activeId !== null
            && (int) $record->getKey() === $activeId;
    }

    public static function getNavigationUrl(): string
    {
        $id = TiendaActiveShop::resolveActiveShopId();
        if ($id !== null) {
            return static::getUrl('view', ['record' => $id]);
        }

        return parent::getNavigationUrl();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Identificación')
                    ->icon('heroicon-m-building-storefront')
                    ->columns(2)
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('Nombre comercial')
                            ->columnSpan(1),
                        Infolists\Components\TextEntry::make('slug')
                            ->label('Identificador')
                            ->columnSpan(1),
                    ]),
                Infolists\Components\Section::make('Núcleo y precios')
                    ->icon('heroicon-m-map-pin')
                    ->columns(2)
                    ->schema([
                        Infolists\Components\TextEntry::make('hub.name')
                            ->label('Núcleo de reparto')
                            ->placeholder('—')
                            ->columnSpan(1),
                        Infolists\Components\TextEntry::make('priceGroup.name')
                            ->label('Grupo de precios')
                            ->placeholder('—')
                            ->columnSpan(1),
                        Infolists\Components\TextEntry::make('delivery_batching_mode')
                            ->label('Modo de lotes')
                            ->formatStateUsing(fn (?DeliveryBatchingMode $state): string => $state?->label() ?? '—')
                            ->columnSpanFull(),
                    ]),
                Infolists\Components\Section::make('Contacto y ubicación')
                    ->icon('heroicon-m-phone')
                    ->columns(2)
                    ->schema([
                        Infolists\Components\TextEntry::make('phone')
                            ->label('Teléfono')
                            ->placeholder('—')
                            ->columnSpan(1),
                        Infolists\Components\TextEntry::make('address')
                            ->label('Dirección')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre'),
                Tables\Columns\TextColumn::make('hub.name')
                    ->label('Hub')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Teléfono')
                    ->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Ver pedidos'),
            ])
            ->bulkActions([]);
    }

    /**
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [];
    }

    /**
     * @return array<string, \Filament\Resources\Pages\PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShops::route('/'),
            'view' => Pages\ViewShop::route('/{record}'),
        ];
    }

    /**
     * @return Builder<Shop>
     */
    public static function getEloquentQuery(): Builder
    {
        $shopId = TiendaActiveShop::resolveActiveShopId(auth()->user());

        return parent::getEloquentQuery()->whereKey($shopId ?? 0);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }
}
