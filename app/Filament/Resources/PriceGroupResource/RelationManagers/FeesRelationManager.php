<?php

namespace App\Filament\Resources\PriceGroupResource\RelationManagers;

use App\Enums\FeeType;
use App\Models\Fee;
use App\Models\PriceGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class FeesRelationManager extends RelationManager
{
    protected static string $relationship = 'fees';

    protected static ?string $title = 'Tarifas (económica / estándar / VIP)';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(4)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->columnSpan(2)
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('key')
                            ->label('Clave')
                            ->columnSpan(2)
                            ->options(function (): array {
                                $record = $this->getMountedTableActionRecord();
                                if ($record instanceof Fee) {
                                    return collect(FeeType::cases())
                                        ->mapWithKeys(fn (FeeType $f): array => [$f->value => $f->label()])
                                        ->all();
                                }
                                /** @var PriceGroup $owner */
                                $owner = $this->getOwnerRecord();
                                $used = $owner->fees()->pluck('key')->all();

                                return collect(FeeType::cases())
                                    ->filter(fn (FeeType $f): bool => ! in_array($f->value, $used, true))
                                    ->mapWithKeys(fn (FeeType $f): array => [$f->value => $f->label()])
                                    ->all();
                            })
                            ->required()
                            ->disabled(fn (): bool => $this->getMountedTableActionRecord() instanceof Fee),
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
                    ->visible(fn (Get $get): bool => $this->feeAmountsMismatch($get))
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('key')->label('Clave'),
                Tables\Columns\TextColumn::make('name')->label('Nombre'),
                Tables\Columns\TextColumn::make('total_amount')->label('Total')->money('EUR'),
                Tables\Columns\TextColumn::make('driver_base_share')->label('Rep. base')->money('EUR'),
                Tables\Columns\TextColumn::make('company_base_share')->label('Emp. base')->money('EUR'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Añadir tarifa')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['price_group_id'] = $this->getOwnerRecord()->getKey();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    private function feeAmountsMismatch(Get $get): bool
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
