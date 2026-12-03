<?php

namespace App\Filament\Resources\Sectors;

use App\Filament\Resources\Sectors\Pages\ManageSectors;
use App\Models\Sector;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SectorResource extends Resource
{
    protected static ?string $model = Sector::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static string|\UnitEnum|null $navigationGroup = 'Masters & Settings';

    protected static ?int $navigationSort = 52;

    public static function canAccess(): bool
    {
        return auth()->user()?->isPartnerOrAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('track')
                ->options([
                    'general' => 'General',
                    'thrust' => 'Thrust (Large+ higher rates)',
                    'selected_thrust' => 'Selected Thrust (All sizes)',
                ])
                ->required()
                ->default('general'),
            Toggle::make('requires_etp_cetp')
                ->label('Requires Captive ETP / CETP Access (Chemical / Pharma)')
                ->default(false),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('track')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'selected_thrust' => 'success',
                        'thrust' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('requires_etp_cetp')->boolean()->label('ETP/CETP Req.'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('track')->options([
                    'general' => 'General',
                    'thrust' => 'Thrust',
                    'selected_thrust' => 'Selected Thrust',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSectors::route('/'),
        ];
    }
}
