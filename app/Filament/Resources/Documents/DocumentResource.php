<?php

namespace App\Filament\Resources\Documents;

use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Document;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 10;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['file.client', 'checklistItem']);
        $user = auth()->user();
        if (! $user) {
            return $query;
        }

        if ($user->hasRole([User::ROLE_FILE_EXECUTIVE, User::ROLE_DOCUMENT_STAFF])) {
            $query->whereHas('file', fn ($q) => $q->where('assigned_to', $user->id));
        } elseif ($user->role === User::ROLE_CLIENT && $user->client_id) {
            $query->whereHas('file', fn ($q) => $q->where('client_id', $user->client_id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Document Details')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    Select::make('file_id')
                        ->relationship('file', 'file_no', fn ($query) => \App\Models\ClientFile::applyUserScope($query, auth()->user()))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(fn (callable $set) => $set('checklist_item_id', null))
                        ->required(),
                    Select::make('checklist_item_id')
                        ->label('Checklist Item')
                        ->options(function ($get) {
                            $fileId = $get('file_id');
                            if (! $fileId) {
                                return [];
                            }
                            $schemeId = \App\Models\ClientFile::whereKey($fileId)->value('scheme_id');
                            return $schemeId
                                ? \App\Models\ChecklistItem::where('scheme_id', $schemeId)->orderBy('sort_order')->pluck('name', 'id')
                                : [];
                        })
                        ->placeholder('Select File first')
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set, $get) {
                            if ($state && blank($get('title'))) {
                                $name = \App\Models\ChecklistItem::whereKey($state)->value('name');
                                if ($name) {
                                    $set('title', $name);
                                }
                            }
                        }),
                    TextInput::make('title')->required()->maxLength(255),
                    Select::make('status')->options([
                        'pending' => 'Pending',
                        'received' => 'Received',
                        'verified' => 'Verified',
                        'rejected' => 'Rejected',
                    ])->default('pending')->required(),
                    TextInput::make('version')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->required()
                        ->rule(function ($get, ?Document $record) {
                            return function (string $attribute, $value, \Closure $fail) use ($get, $record) {
                                $fileId = $get('file_id');
                                $checklistItemId = $get('checklist_item_id');
                                if (! $fileId || ! $checklistItemId || $value === null) {
                                    return;
                                }

                                $exists = Document::where('file_id', $fileId)
                                    ->where('checklist_item_id', $checklistItemId)
                                    ->where('version', (int) $value)
                                    ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                    ->exists();

                                if ($exists) {
                                    $fail("This Checklist Item with Version v{$value} already exists for this File. Please enter a different version.");
                                }
                            };
                        }),
                    DatePicker::make('expiry_date')->label('Certificate Expiry Date'),
                    FileUpload::make('path')
                        ->label('Document File (PDF / JPG / PNG)')
                        ->disk('public')
                        ->directory('documents')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(10240)
                        ->columnSpanFull(),
                    Textarea::make('remarks')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('file.file_no')->label('File No.')->searchable()->sortable()->weight('bold'),
                TextColumn::make('file.client.name')->label('Client')->limit(22)->searchable(),
                TextColumn::make('title')->searchable()->limit(30),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'verified' => 'success',
                        'received' => 'info',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('version')->prefix('v'),
                TextColumn::make('expiry_date')
                    ->date('d M Y')
                    ->color(fn ($record) => $record->expiry_date && $record->expiry_date->isPast() ? 'danger' : null)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'received' => 'Received',
                    'verified' => 'Verified',
                    'rejected' => 'Rejected',
                ]),
                SelectFilter::make('file_id')->relationship('file', 'file_no')->label('File'),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('View File')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('info')
                    ->visible(fn (Document $record) => filled($record->path))
                    ->url(fn (Document $record) => asset('storage/' . $record->path), shouldOpenInNewTab: true),
                Action::make('verify')
                    ->label('Verify')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (Document $record) => $record->status !== 'verified' && ! auth()->user()?->hasRole(User::ROLE_CLIENT))
                    ->action(function (Document $record) {
                        $record->update([
                            'status' => 'verified',
                            'verified_by' => auth()->id(),
                            'verified_at' => now(),
                        ]);
                        Notification::make()->title('Document verified')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}
