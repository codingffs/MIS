<?php

namespace App\Filament\Resources\GovQueries;

use App\Filament\Resources\GovQueries\Pages\CreateGovQuery;
use App\Filament\Resources\GovQueries\Pages\EditGovQuery;
use App\Filament\Resources\GovQueries\Pages\ListGovQueries;
use App\Models\GovQuery;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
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

class GovQueryResource extends Resource
{
    protected static ?string $model = GovQuery::class;

    protected static ?string $navigationLabel = 'Query & Inspection Log';

    protected static ?string $modelLabel = 'Government Query';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|\UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 11;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['file.client']);
        $user = auth()->user();
        if ($user && $user->hasRole([User::ROLE_FILE_EXECUTIVE, User::ROLE_DOCUMENT_STAFF])) {
            $query->whereHas('file', fn ($q) => $q->where('assigned_to', $user->id));
        } elseif ($user && $user->role === User::ROLE_CLIENT && $user->client_id) {
            $query->whereHas('file', fn ($q) => $q->where('client_id', $user->client_id));
        }
        return $query;
    }

    public static function canAccess(): bool
    {
        return ! auth()->user()?->hasRole([User::ROLE_CLIENT, User::ROLE_DOCUMENT_STAFF, User::ROLE_ACCOUNTS]);
    }

    public static function canCreate(): bool
    {
        return ! auth()->user()?->hasRole([User::ROLE_CLIENT, User::ROLE_ACCOUNTS, User::ROLE_DOCUMENT_STAFF]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Query & Reply Details')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    Select::make('file_id')
                        ->relationship('file', 'file_no', fn ($query) => \App\Models\ClientFile::applyUserScope($query, auth()->user()))
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('query_no')->required()->maxLength(32)->placeholder('e.g. Q-01'),
                    DatePicker::make('raised_on')->required()->default(now()),
                    TextInput::make('raised_by')->default('DIC / Officer')->required(),
                    DatePicker::make('sla_due_on')->label('Reply SLA Due On'),
                    Select::make('status')->options([
                        'open' => 'Open',
                        'replied' => 'Replied',
                        'closed' => 'Closed',
                    ])->default('open')->required(),
                    Textarea::make('query_text')->required()->columnSpanFull(),
                    DatePicker::make('reply_on')->label('Reply Submitted On'),
                    FileUpload::make('reply_path')->disk('public')->directory('query_replies')->label('Reply Attachment')->columnSpan(2),
                    Textarea::make('reply_text')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('raised_on', 'asc')
            ->columns([
                TextColumn::make('file.file_no')->label('File No.')->searchable()->sortable()->weight('bold'),
                TextColumn::make('file.client.name')->label('Client')->searchable()->sortable()->limit(24),
                TextColumn::make('query_no')->searchable()->badge(),
                TextColumn::make('raised_on')->date('d M Y')->sortable(),
                TextColumn::make('raised_by')->searchable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'closed' => 'success',
                    'replied' => 'info',
                    default => 'danger',
                }),
                TextColumn::make('sla_due_on')
                    ->label('SLA Due')
                    ->date('d M Y')
                    ->color(fn ($record) => $record->status === 'open' && $record->sla_due_on && $record->sla_due_on->isPast() ? 'danger' : null),
                TextColumn::make('reply_on')->date('d M Y')->placeholder('Pending'),
                TextColumn::make('file.inspection_date')->label('Inspection Date')->date('d M Y')->placeholder('—')->toggleable(),
                TextColumn::make('file.inspection_outcome')->label('Inspection Outcome')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'open' => 'Open',
                    'replied' => 'Replied',
                    'closed' => 'Closed',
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
            'index' => ListGovQueries::route('/'),
            'create' => CreateGovQuery::route('/create'),
            'edit' => EditGovQuery::route('/{record}/edit'),
        ];
    }
}
