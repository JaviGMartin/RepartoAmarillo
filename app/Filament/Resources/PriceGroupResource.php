<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PriceGroupResource\Pages;
use App\Filament\Resources\PriceGroupResource\RelationManagers;
use App\Models\PriceGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PriceGroupResource extends Resource
{
    protected static ?string $model = PriceGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Grupos de precios';

    protected static ?string $modelLabel = 'Grupo de precios';

    protected static ?string $pluralModelLabel = 'Grupos de precios';

    protected static ?string $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->label('Descripción')
                    ->rows(3)
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_default')
                    ->label('Grupo por defecto')
                    ->helperText('Si hay Hub/Tienda sin grupo asignado, se usará el marcado por defecto (o el id 1).'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_default')
                    ->label('Defecto')
                    ->boolean(),
                Tables\Columns\TextColumn::make('fees_count')
                    ->label('Tarifas')
                    ->counts('fees')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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

    public static function getRelations(): array
    {
        return [
            RelationManagers\FeesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceGroups::route('/'),
            'create' => Pages\CreatePriceGroup::route('/create'),
            'edit' => Pages\EditPriceGroup::route('/{record}/edit'),
        ];
    }
}
