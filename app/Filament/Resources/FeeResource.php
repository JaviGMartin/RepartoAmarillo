<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FeeResource\Pages;
use App\Models\Fee;
use App\Support\FeeEditing;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class FeeResource extends Resource
{
    protected static ?string $model = Fee::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-euro';

    protected static ?string $navigationLabel = 'Tarifas';

    protected static ?string $modelLabel = 'Tarifa';

    protected static ?string $pluralModelLabel = 'Tarifas';

    protected static ?string $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 12;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('price_group_id')
                    ->label('Grupo de precios')
                    ->relationship('priceGroup', 'name', fn ($query) => $query->orderBy('name'))
                    ->disabled()
                    ->dehydrated(true)
                    ->columnSpanFull(),
                Forms\Components\Grid::make(4)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('key')
                            ->label('Clave')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Coincide con el tipo de tarifa del pedido (no editable).')
                            ->columnSpan(2),
                    ]),
                Forms\Components\Grid::make(3)
                    ->schema([
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Importe total')
                            ->numeric()
                            ->required()
                            ->prefix('€')
                            ->minValue(0)
                            ->step(0.01)
                            ->columnSpan(1)
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('driver_base_share')
                            ->label('Repartidor (base)')
                            ->numeric()
                            ->required()
                            ->prefix('€')
                            ->minValue(0)
                            ->step(0.01)
                            ->columnSpan(1)
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('company_base_share')
                            ->label('Empresa (base)')
                            ->numeric()
                            ->required()
                            ->prefix('€')
                            ->minValue(0)
                            ->step(0.01)
                            ->columnSpan(1)
                            ->live(onBlur: true),
                    ]),
                Forms\Components\Placeholder::make('balance_hint')
                    ->hiddenLabel()
                    ->content(fn () => new HtmlString(
                        '<p class="text-sm text-danger-600 dark:text-danger-400">Repartidor + empresa debe coincidir con el importe total.</p>'
                    ))
                    ->visible(fn (Get $get): bool => self::feeAmountsMismatch($get))
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('priceGroup.name')
                    ->label('Grupo')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('key')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('driver_base_share')
                    ->label('Rep. base')
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('company_base_share')
                    ->label('Emp. base')
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => FeeEditing::allowed()),
            ])
            ->bulkActions([            ]);
    }

    /**
     * @return Builder<Fee>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['priceGroup']);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFees::route('/'),
            'edit' => Pages\EditFee::route('/{record}/edit'),
        ];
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
        return FeeEditing::allowed();
    }

    private static function feeAmountsMismatch(Get $get): bool
    {
        $total = $get('total_amount');
        $driver = $get('driver_base_share');
        $company = $get('company_base_share');

        if (! is_numeric($total) || ! is_numeric($driver) || ! is_numeric($company)) {
            return false;
        }

        $t = round((float) $total, 2);
        $d = round((float) $driver, 2);
        $c = round((float) $company, 2);

        return abs($d + $c - $t) > 0.009;
    }
}
