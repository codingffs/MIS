<?php

namespace App\Filament\Resources\Claims;

use App\Filament\Resources\Claims\Pages\CreateClaim;
use App\Filament\Resources\Claims\Pages\EditClaim;
use App\Filament\Resources\Claims\Pages\ListClaims;
use App\Models\Claim;
use App\Models\FileComponent;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClaimResource extends Resource
{
    protected static ?string $model = Claim::class;

    protected static ?string $navigationLabel = 'Sanction & Claims';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 12;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['fileComponent.file.client']);
        $user = auth()->user();
        if ($user && $user->hasRole([User::ROLE_FILE_EXECUTIVE, User::ROLE_DOCUMENT_STAFF])) {
            $query->whereHas('fileComponent.file', fn ($q) => $q->where('assigned_to', $user->id));
        } elseif ($user && $user->role === User::ROLE_CLIENT && $user->client_id) {
            $query->whereHas('fileComponent.file', fn ($q) => $q->where('client_id', $user->client_id));
        }
        return $query;
    }

    public static function canAccess(): bool
    {
        return ! auth()->user()?->hasRole([User::ROLE_CLIENT, User::ROLE_DOCUMENT_STAFF]);
    }

    public static function canCreate(): bool
    {
        return ! auth()->user()?->hasRole([User::ROLE_CLIENT, User::ROLE_DOCUMENT_STAFF]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Claim & Disbursement Schedule')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    Select::make('file_component_id')
                        ->label('File & Component')
                        ->options(fn () => FileComponent::with('file.client')
                            ->whereHas('file', fn ($q) => \App\Models\ClientFile::applyUserScope($q, auth()->user()))
                            ->get()
                            ->mapWithKeys(fn ($fc) => [
                                $fc->id => "{$fc->file?->file_no} ({$fc->file?->client?->name}) - " . strtoupper($fc->component),
                            ]))
                        ->searchable()
                        ->columnSpan(2)
                        ->required(),
                    TextInput::make('claim_year')->numeric()->default(1)->required(),
                    DatePicker::make('period_from')->required(),
                    DatePicker::make('period_to')->required(),
                    DatePicker::make('due_date'),
                    TextInput::make('claimed_amt')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
                    DatePicker::make('filed_on'),
                    TextInput::make('sanctioned_amt')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
                    TextInput::make('received_amt')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
                    TextInput::make('utr')->label('UTR / Reference No.')->maxLength(64),
                    DatePicker::make('received_on'),
                    Select::make('status')->options([
                        'scheduled' => 'Scheduled',
                        'filed' => 'Filed',
                        'sanctioned' => 'Sanctioned',
                        'received' => 'Received',
                        'shortfall' => 'Shortfall / Lapsed',
                    ])->default('scheduled')->required(),
                    Textarea::make('remarks')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_date', 'asc')
            ->columns([
                TextColumn::make('fileComponent.file.file_no')->label('File No.')->searchable()->sortable()->weight('bold'),
                TextColumn::make('fileComponent.file.client.name')->label('Client')->searchable()->sortable()->limit(24),
                TextColumn::make('fileComponent.component')->label('Component')->searchable()->badge()->formatStateUsing(fn ($state) => strtoupper($state)),
                TextColumn::make('claim_year')->label('Yr'),
                TextColumn::make('due_date')->date('d M Y')->sortable(),
                TextColumn::make('claimed_amt')->money('INR'),
                TextColumn::make('sanctioned_amt')->money('INR'),
                TextColumn::make('received_amt')->money('INR'),
                TextColumn::make('utr')->label('UTR')->searchable()->placeholder('—'),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'received' => 'success',
                    'sanctioned' => 'info',
                    'filed' => 'warning',
                    'shortfall' => 'danger',
                    default => 'gray',
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'scheduled' => 'Scheduled',
                    'filed' => 'Filed',
                    'sanctioned' => 'Sanctioned',
                    'received' => 'Received',
                    'shortfall' => 'Shortfall',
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
            'index' => ListClaims::route('/'),
            'create' => CreateClaim::route('/create'),
            'edit' => EditClaim::route('/{record}/edit'),
        ];
    }
}
