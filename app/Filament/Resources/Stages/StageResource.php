<?php

namespace App\Filament\Resources\Stages;

use App\Filament\Resources\Stages\Pages\ManageStages;
use App\Models\Stage;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StageResource extends Resource
{
    protected static ?string $model = Stage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|\UnitEnum|null $navigationGroup = 'Masters & Settings';

    protected static ?int $navigationSort = 54;

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->maxLength(24)->unique(ignoreRecord: true),
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('sort_order')->numeric()->required()->default(0),
            Select::make('owner_role')->options(\App\Models\User::ROLES),
            TextInput::make('sla_days')->numeric()->label('Default SLA (Days)'),
            Textarea::make('exit_criteria_summary')->columnSpanFull(),
            Toggle::make('is_side_state'),
            Toggle::make('is_repeatable'),
            Toggle::make('requires_partner_approval'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('code')->sortable()->badge(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('sort_order')->sortable(),
                TextColumn::make('owner_role'),
                TextColumn::make('sla_days')->label('SLA (Days)')->placeholder('—'),
                IconColumn::make('is_side_state')->boolean()->label('Side State'),
                IconColumn::make('requires_partner_approval')->boolean()->label('Partner Appr.'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStages::route('/'),
        ];
    }
}
