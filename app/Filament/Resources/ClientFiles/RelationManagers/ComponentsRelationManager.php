<?php

namespace App\Filament\Resources\ClientFiles\RelationManagers;

use App\Models\Scheme;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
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
            Select::make('component')
                ->options([
                    'capital' => 'Capital Subsidy',
                    'interest' => 'Interest Subsidy',
                    'power' => 'Power Tariff Assistance',
                    'addon' => 'Add-on Scheme',
                ])
                ->default('addon')
                ->live()
                ->required(),
            Select::make('addon_name')
                ->label('Add-on Scheme')
                ->options(Scheme::where('is_addon', true)->pluck('name', 'name'))
                ->visible(fn ($get) => $get('component') === 'addon')
                ->required(fn ($get) => $get('component') === 'addon')
                ->searchable(),
            TextInput::make('eligible_amt')->label('Eligible Amount (₹)')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
            TextInput::make('sanctioned_amt')->label('Sanctioned Amount (₹)')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
            TextInput::make('sanction_letter_no')->label('Sanction Letter No.')->maxLength(64),
            DatePicker::make('sanction_letter_date')->label('Sanction Letter Date'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('component')
                    ->label('Component')
                    ->badge()
                    ->formatStateUsing(fn ($record) => $record->component === 'addon' && $record->addon_name
                        ? "ADD-ON: {$record->addon_name}"
                        : strtoupper($record->component)),
                TextColumn::make('chosen_pct')->label('Chosen / Cap %')->suffix('%'),
                TextColumn::make('eligible_amt')->label('Eligible (₹)')->money('INR'),
                TextColumn::make('sanctioned_amt')->label('Sanctioned (₹)')->money('INR'),
                TextColumn::make('sanction_letter_no')->label('Sanction Letter No.')->placeholder('—'),
                TextColumn::make('sanction_letter_date')->label('Sanction Date')->date('d M Y')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add Add-on / Component'),
            ])
            ->recordActions([
                EditAction::make()->label('Update Sanction'),
            ]);
    }
}
