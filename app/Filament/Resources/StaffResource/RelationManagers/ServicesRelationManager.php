<?php

namespace App\Filament\Resources\StaffResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Durate personalizzate dei servizi per questo barbiere.
 * Se "Durata per questo barbiere" è vuota vale la durata standard del servizio.
 */
class ServicesRelationManager extends RelationManager
{
    protected static string $relationship = 'services';

    protected static ?string $title = 'Durata servizi per questo barbiere';

    protected static ?string $modelLabel = 'servizio';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('custom_duration')
                ->label('Durata per questo barbiere (minuti)')
                ->helperText('Lascia vuoto per usare la durata standard del servizio.')
                ->numeric()
                ->minValue(5)
                ->maxValue(480)
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Servizio')
                    ->searchable(),

                Tables\Columns\TextColumn::make('duration')
                    ->label('Durata standard')
                    ->suffix(' min'),

                Tables\Columns\TextColumn::make('custom_duration')
                    ->label('Durata per questo barbiere')
                    ->state(fn ($record) => $record->pivot?->custom_duration)
                    ->suffix(' min')
                    ->placeholder('standard')
                    ->badge()
                    ->color('warning'),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Modifica durata')
                    ->modalHeading(fn ($record) => 'Durata di "'.$record->name.'" per questo barbiere'),
            ])
            ->bulkActions([]);
    }
}
