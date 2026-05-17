<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeliveryScheduleResource\Pages;
use App\Models\DeliverySchedule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeliveryScheduleResource extends Resource
{
    protected static ?string $model = DeliverySchedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Horarios de reparto';

    protected static ?string $modelLabel = 'Horario de reparto';

    protected static ?string $pluralModelLabel = 'Horarios de reparto';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationGroup = 'Operaciones';

    protected static ?int $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre del turno / calendario')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->label('Descripción')
                    ->rows(2)
                    ->maxLength(2000)
                    ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('slots_count')
                    ->counts('slots')
                    ->label('Franjas')
                    ->sortable(),
                Tables\Columns\TextColumn::make('shops_count')
                    ->counts('shops')
                    ->label('Tiendas')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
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
     * @return Builder<DeliverySchedule>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['slots', 'shops']);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliverySchedules::route('/'),
            'create' => Pages\CreateDeliverySchedule::route('/create'),
            'edit' => Pages\EditDeliverySchedule::route('/{record}/edit'),
        ];
    }
}
