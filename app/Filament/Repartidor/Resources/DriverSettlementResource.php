<?php

namespace App\Filament\Repartidor\Resources;

use App\Enums\UserRole;
use App\Filament\Repartidor\Resources\DriverSettlementResource\Pages;
use App\Models\Settlement;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DriverSettlementResource extends Resource
{
    protected static ?string $model = Settlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationLabel = 'Mis liquidaciones';

    protected static ?string $modelLabel = 'Liquidación';

    protected static ?string $pluralModelLabel = 'Liquidaciones';

    protected static ?string $slug = 'liquidaciones';

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Liquidación')
                    ->schema([
                        Infolists\Components\TextEntry::make('reference')
                            ->label('Referencia'),
                        Infolists\Components\TextEntry::make('start_date')
                            ->label('Desde')
                            ->date('d/m/Y'),
                        Infolists\Components\TextEntry::make('end_date')
                            ->label('Hasta')
                            ->date('d/m/Y'),
                        Infolists\Components\TextEntry::make('driver_total')
                            ->label('Importe a favor (repartidor)')
                            ->money('EUR'),
                        Infolists\Components\TextEntry::make('company_total')
                            ->label('Parte empresa (referencia)')
                            ->money('EUR'),
                        Infolists\Components\TextEntry::make('acknowledged_at')
                            ->label('Confirmación de recepción')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Pendiente: pulse el botón al recibir el importe.'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Registrada')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')
                    ->label('Ref.')
                    ->searchable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Desde')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Hasta')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('driver_total')
                    ->label('Importe')
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('acknowledged_at')
                    ->label('Confirmada')
                    ->formatStateUsing(fn ($state): string => $state !== null ? 'Sí' : 'No'),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDriverSettlements::route('/'),
            'view' => Pages\ViewDriverSettlement::route('/{record}'),
        ];
    }

    /**
     * @return Builder<Settlement>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('driver_id', auth()->id());
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->role === UserRole::Driver;
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof Settlement
            && (int) $record->driver_id === (int) auth()->id();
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
