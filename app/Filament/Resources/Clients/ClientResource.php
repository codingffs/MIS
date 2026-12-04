<?php

namespace App\Filament\Resources\Clients;

use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Models\Client;
use App\Models\Taluka;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'Client & File Management';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();
        if ($user && $user->role === \App\Models\User::ROLE_CLIENT && $user->client_id) {
            $query->where('id', $user->client_id);
        }
        return $query;
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();
        return $user && ! $user->hasRole([\App\Models\User::ROLE_CLIENT, \App\Models\User::ROLE_ACCOUNTS]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Company & Registration Details')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextInput::make('name')->label('Company Name')->required()->maxLength(255),
                    Select::make('constitution')->options([
                        'Proprietorship' => 'Proprietorship',
                        'Partnership' => 'Partnership',
                        'LLP' => 'LLP',
                        'Private Limited' => 'Private Limited',
                        'Public Limited' => 'Public Limited',
                        'Co-operative' => 'Co-operative',
                    ]),
                    TextInput::make('gstin')->label('GSTIN')->maxLength(20),
                    TextInput::make('udyam_no')->label('Udyam Number')->maxLength(32),
                    TextInput::make('pan')->label('PAN')->maxLength(16),
                    Textarea::make('promoters')->label('Promoters / Directors')->rows(2),
                ]),
            Section::make('Contact & Location (Auto Taluka Category A/B)')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextInput::make('contact_person')->maxLength(255),
                    TextInput::make('contact_email')->email()->maxLength(255),
                    TextInput::make('contact_phone')->tel()->maxLength(20),
                    Select::make('district_id')
                        ->relationship('district', 'name')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set, $get) {
                            $talukaId = $get('taluka_id');
                            if ($talukaId && $state) {
                                $taluka = Taluka::find($talukaId);
                                if ($taluka && (int) $taluka->district_id !== (int) $state) {
                                    $set('taluka_id', null);
                                    $set('taluka_category', null);
                                }
                            }
                        }),
                    Select::make('taluka_id')
                        ->label('Taluka')
                        ->options(fn ($get) => $get('district_id')
                            ? Taluka::where('district_id', $get('district_id'))->pluck('name', 'id')
                            : Taluka::pluck('name', 'id'))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set) {
                            if ($state && ($t = Taluka::find($state))) {
                                $set('taluka_category', $t->category);
                                $set('district_id', $t->district_id);
                            }
                        })
                        ->required(),
                    TextInput::make('taluka_category')
                        ->label('Taluka Category')
                        ->disabled()
                        ->dehydrated(),
                    Textarea::make('address')->columnSpanFull()->rows(2),
                ]),
            Section::make('Special Eligibility Flags')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    Toggle::make('women_flag')->label('Women Entrepreneur (+1% Int.)'),
                    Toggle::make('first_gen_flag')->label('First-Gen Entrepreneur (+1% Int.)'),
                    Toggle::make('startup_flag')->label('Startup (+1% Int.)'),
                    Toggle::make('thrust_flag')->label('Thrust Sector'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('constitution')->searchable()->toggleable(),
                TextColumn::make('gstin')->searchable(),
                TextColumn::make('district.name')->label('District')->searchable()->sortable(),
                TextColumn::make('taluka.name')->label('Taluka')->searchable()->sortable(),
                TextColumn::make('taluka_category')
                    ->label('Cat.')
                    ->badge()
                    ->color(fn (string $state) => $state === 'A' ? 'success' : 'info'),
                TextColumn::make('files_count')->counts('files')->label('Files'),
                IconColumn::make('women_flag')->boolean()->label('Women')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('startup_flag')->boolean()->label('Startup')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('taluka_category')->options(['A' => 'Category A', 'B' => 'Category B']),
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
            'index' => ListClients::route('/'),
            'create' => CreateClient::route('/create'),
            'edit' => EditClient::route('/{record}/edit'),
        ];
    }
}
