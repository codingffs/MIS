<?php

namespace App\Filament\Resources\Talukas;

use App\Filament\Resources\Talukas\Pages\ManageTalukas;
use App\Models\Taluka;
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

class TalukaResource extends Resource
{
    protected static ?string $model = Taluka::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Masters & Settings';

    protected static ?int $navigationSort = 51;

    public static function canAccess(): bool
    {
        return auth()->user()?->isPartnerOrAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('district_id')
                ->relationship('district', 'name')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('category')
                ->options(['A' => 'Category A (Higher Incentive)', 'B' => 'Category B'])
                ->required()
                ->default('B'),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('district.name')->label('District')->sortable()->searchable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('category')
                    ->badge()
                    ->color(fn (string $state) => $state === 'A' ? 'success' : 'info'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')->options(['A' => 'Category A', 'B' => 'Category B']),
                SelectFilter::make('district_id')->relationship('district', 'name')->label('District'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTalukas::route('/'),
        ];
    }
}
