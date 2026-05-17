<?php

namespace App\Filament\Resources;

use App\Enums\SettlementStatus;
use App\Filament\Resources\SettlementResource\Pages;
use App\Models\Settlement;
use Filament\Forms\Form;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SettlementResource extends Resource
{
    protected static ?string $model = Settlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Liquidaciones';

    protected static ?string $navigationGroup = 'Operaciones';

    protected static ?int $navigationSort = 16;

    protected static ?string $slug = 'liquidaciones';

    protected static ?string $modelLabel = 'Liquidación';

    protected static ?string $pluralModelLabel = 'Liquidaciones';

    protected static ?string $recordTitleAttribute = 'reference';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Resumen')
                    ->schema([
                        TextEntry::make('reference')
                            ->label('Referencia'),
                        TextEntry::make('start_date')
                            ->label('Desde')
                            ->date('d/m/Y'),
                        TextEntry::make('end_date')
                            ->label('Hasta')
                            ->date('d/m/Y'),
                        TextEntry::make('total_amount')
                            ->label('Total')
                            ->money('EUR'),
                        TextEntry::make('driver_total')
                            ->label('Total repartidores')
                            ->money('EUR'),
                        TextEntry::make('company_total')
                            ->label('Total empresa')
                            ->money('EUR'),
                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (SettlementStatus $state): string => $state->label())
                            ->color(fn (SettlementStatus $state): string => match ($state) {
                                SettlementStatus::Pending => 'warning',
                                SettlementStatus::Paid => 'success',
                            }),
                        TextEntry::make('driver.name')
                            ->label('Repartidor')
                            ->placeholder('— (varios / histórico)'),
                        TextEntry::make('acknowledged_at')
                            ->label('Confirmación recepción')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Pendiente'),
                        TextEntry::make('acknowledgedBy.name')
                            ->label('Confirmado por')
                            ->placeholder('—'),
                        TextEntry::make('notes')
                            ->label('Notas')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->label('Cerrada el')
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
                    ->label('Liquidación')
                    ->searchable()
                    ->sortable()
                    ->description(function (Settlement $record): string {
                        $total = number_format((float) $record->total_amount, 2, ',', '.');
                        if ($record->start_date->isSameMonth($record->end_date) && $record->start_date->isSameYear($record->end_date)) {
                            $d1 = $record->start_date->day;
                            $d2 = $record->end_date->day;
                            $mes = $record->start_date->locale(app()->getLocale())->translatedFormat('F');

                            return "(del {$d1} al {$d2} de {$mes}) — Total: {$total} €";
                        }

                        return '('.$record->start_date->format('d/m/Y').' — '.$record->end_date->format('d/m/Y').") — Total: {$total} €";
                    }),
                Tables\Columns\TextColumn::make('driver.name')
                    ->label('Repartidor')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('acknowledged_at')
                    ->label('Recepción ok')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('driver_total')
                    ->label('Total parte repartidor')
                    ->money('EUR')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('company_total')
                    ->label('Empresa')
                    ->money('EUR')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (SettlementStatus $state): string => $state->label())
                    ->color(fn (SettlementStatus $state): string => match ($state) {
                        SettlementStatus::Pending => 'warning',
                        SettlementStatus::Paid => 'success',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100])
            ->actions([
                Tables\Actions\ViewAction::make(),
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
            'index' => Pages\ListSettlementHistory::route('/'),
            // Ruta literal antes de `/{record}` para que `/periodo` no se resuelva como ID.
            'periodo' => Pages\ManageSettlementPeriod::route('/periodo'),
            'view' => Pages\ViewSettlement::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['driver', 'acknowledgedBy'])
            ->latest('created_at');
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
