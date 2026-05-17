<?php

namespace App\Filament\Repartidor\Resources;

use App\Enums\DriverSessionStatus;
use App\Filament\Repartidor\Resources\DriverSessionHistoryResource\Pages;
use App\Filament\Repartidor\Resources\DriverSessionHistoryResource\RelationManagers;
use App\Models\DriverSession;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DriverSessionHistoryResource extends Resource
{
    protected static ?string $model = DriverSession::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'Historial de turnos';

    protected static ?string $modelLabel = 'Turno';

    protected static ?string $pluralModelLabel = 'Turnos';

    protected static ?string $slug = 'historial-turnos';

    protected static ?int $navigationSort = 8;

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Turno cerrado')
                    ->schema([
                        Infolists\Components\TextEntry::make('opened_at')
                            ->label('Inicio')
                            ->dateTime('d/m/Y H:i'),
                        Infolists\Components\TextEntry::make('closed_at')
                            ->label('Cierre')
                            ->dateTime('d/m/Y H:i'),
                        Infolists\Components\TextEntry::make('openedBy.name')
                            ->label('Abierto por')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('closedBy.name')
                            ->label('Cerrado por')
                            ->placeholder('—'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('N.º turno')
                    ->sortable(),
                Tables\Columns\TextColumn::make('opened_at')
                    ->label('Inicio')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('closed_at')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Pedidos')
                    ->counts('orders')
                    ->alignEnd(),
            ])
            ->defaultSort('closed_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TurnOrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDriverSessionHistories::route('/'),
            'view' => Pages\ViewDriverSessionHistory::route('/{record}'),
        ];
    }

    /**
     * @return Builder<DriverSession>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('driver_id', auth()->id())
            ->where('status', DriverSessionStatus::Closed);
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof DriverSession
            && (int) $record->driver_id === (int) auth()->id()
            && $record->status === DriverSessionStatus::Closed;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
