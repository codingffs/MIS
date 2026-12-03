<?php

namespace App\Filament\Resources\ClientFiles\RelationManagers;

use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ComponentsRelationManager extends RelationManager
{
    protected static string $relationship = 'components';

    protected static ?string $title = 'Incentive Components & Sanction Summary';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sanctioned_amt')->label('Sanctioned Amount (₹)')->numeric()->prefix('₹')->required()->minValue(0),
            TextInput::make('sanction_letter_no')->label('Sanction Letter No.')->required()->maxLength(64),
            DatePicker::make('sanction_letter_date')->label('Sanction Letter Date')->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('component')
                    ->label('Component')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => strtoupper($state)),
                TextColumn::make('chosen_pct')->label('Chosen / Cap %')->suffix('%'),
                TextColumn::make('eligible_amt')->label('Eligible (₹)')->money('INR'),
                TextColumn::make('sanctioned_amt')->label('Sanctioned (₹)')->money('INR'),
                TextColumn::make('sanction_letter_no')->label('Sanction Letter No.')->placeholder('—'),
                TextColumn::make('sanction_letter_date')->label('Sanction Date')->date('d M Y')->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make()->label('Update Sanction'),
            ]);
    }
}
