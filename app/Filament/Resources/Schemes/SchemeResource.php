<?php

namespace App\Filament\Resources\Schemes;

use App\Filament\Resources\Schemes\Pages\ManageSchemes;
use App\Models\Scheme;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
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

class SchemeResource extends Resource
{
    protected static ?string $model = Scheme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|\UnitEnum|null $navigationGroup = 'Masters & Settings';

    protected static ?int $navigationSort = 53;

    public static function canAccess(): bool
    {
        return auth()->user()?->isPartnerOrAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->maxLength(32)->unique(ignoreRecord: true),
            TextInput::make('name')->required()->maxLength(255),
            Textarea::make('description')->columnSpanFull(),
            DatePicker::make('effective_from'),
            DatePicker::make('effective_to'),
            Toggle::make('is_addon')->label('Add-on Scheme')->default(false),
            Toggle::make('is_active')->default(true),
            Repeater::make('rates')
                ->relationship('rates')
                ->label('Scheme Rates & Ceilings (GR Overrides)')
                ->schema([
                    Select::make('unit_type')->options([
                        'micro' => 'Micro',
                        'small' => 'Small',
                        'medium' => 'Medium',
                        'large' => 'Large',
                        'mega' => 'Mega',
                        'ultra_mega' => 'Ultra-Mega',
                    ])->required(),
                    Select::make('sector_track')->options([
                        'general' => 'General',
                        'thrust' => 'Thrust',
                        'selected_thrust' => 'Selected Thrust',
                    ])->required(),
                    Select::make('taluka_category')->options(['A' => 'A', 'B' => 'B'])->required(),
                    TextInput::make('capital_subsidy_pct')->numeric()->label('Cap %')->required(),
                    TextInput::make('capital_paid_over_years')->numeric()->label('Cap Yrs')->default(5),
                    TextInput::make('interest_cap_pct')->numeric()->label('Int Cap %')->default(10),
                    TextInput::make('power_rate_per_unit')->numeric()->label('Power ₹/u')->default(1),
                    TextInput::make('power_cap_pct')->numeric()->label('Pow Cap %')->default(25),
                    TextInput::make('annual_ceiling_pct')->numeric()->label('Annual %')->default(0),
                    TextInput::make('annual_ceiling_max_cr')->numeric()->label('Max Cr/yr'),
                    TextInput::make('overall_ceiling_pct')->numeric()->label('Overall %')->required(),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->collapsed()
                ->itemLabel(fn (array $state): ?string => isset($state['unit_type'])
                    ? strtoupper($state['unit_type'])
                        . ' • ' . ucwords(str_replace('_', ' ', $state['sector_track'] ?? ''))
                        . ' • Cat ' . ($state['taluka_category'] ?? '')
                        . " (Cap {$state['capital_subsidy_pct']}% | Overall {$state['overall_ceiling_pct']}%)"
                    : 'New Rate Rule'),
            Repeater::make('checklistItems')
                ->relationship('checklistItems')
                ->label('Document Checklist Template')
                ->schema([
                    TextInput::make('name')->label('Document Name')->required()->columnSpan(2),
                    TextInput::make('category')->default('General')->required(),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('mandatory')->default(true),
                    Toggle::make('has_expiry')->label('Has Expiry Date')->default(false),
                ])
                ->columns(3)
                ->columnSpanFull()
                ->collapsed()
                ->itemLabel(fn (array $state): ?string => ($state['name'] ?? 'New Checklist Item')
                    . (! empty($state['category']) ? " ({$state['category']})" : '')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable()->badge(),
                TextColumn::make('name')->searchable()->sortable(),
                IconColumn::make('is_addon')->boolean()->label('Add-on'),
                TextColumn::make('rates_count')->counts('rates')->label('Rate Rules'),
                TextColumn::make('checklist_items_count')->counts('checklistItems')->label('Checklist Items'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('5xl'),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchemes::route('/'),
        ];
    }
}
