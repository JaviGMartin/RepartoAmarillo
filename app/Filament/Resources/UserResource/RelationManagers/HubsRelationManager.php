<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HubsRelationManager extends RelationManager
{
    protected static string $relationship = 'hubs';

    protected static ?string $title = 'Núcleos de reparto';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof User
            && $ownerRecord->role === UserRole::Driver;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Núcleo'),
                Tables\Columns\TextColumn::make('code')
                    ->label('Código'),
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->label('Vincular núcleo')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'code']),
            ])
            ->actions([
                Tables\Actions\DetachAction::make()
                    ->label('Quitar'),
            ])
            ->bulkActions([
                Tables\Actions\DetachBulkAction::make()
                    ->label('Quitar selección'),
            ]);
    }
}
