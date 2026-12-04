<?php

namespace App\Filament\Resources\Tasks;

use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\EditTask;
use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Models\Task;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $navigationLabel = 'Follow-ups & Tasks';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 13;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['file.client', 'user']);
        $user = auth()->user();
        if ($user && ! $user->isPartnerOrAdmin()) {
            $query->where('user_id', $user->id);
        }
        return $query;
    }

    public static function canAccess(): bool
    {
        return ! auth()->user()?->hasRole(User::ROLE_CLIENT);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Task Details')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    Select::make('file_id')
                        ->relationship('file', 'file_no', fn ($query) => \App\Models\ClientFile::applyUserScope($query, auth()->user()))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set) {
                            if (auth()->user()?->isSuperAdmin() && $state && ($assignedTo = \App\Models\ClientFile::whereKey($state)->value('assigned_to'))) {
                                $set('user_id', $assignedTo);
                            }
                        }),
                    Select::make('user_id')
                        ->relationship('user', 'name', fn ($query) => auth()->user()?->isSuperAdmin() ? $query : $query->whereKey(auth()->id()))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->default(fn () => auth()->id())
                        ->disabled(fn () => ! auth()->user()?->isSuperAdmin())
                        ->dehydrated(),
                    Select::make('priority')->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                    ])->default('medium')->required(),
                    DatePicker::make('due_on')->required()->default(now()),
                    TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                    Textarea::make('description')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_on', 'asc')
            ->columns([
                TextColumn::make('file.file_no')->label('File No.')->searchable()->placeholder('General')->weight('bold'),
                TextColumn::make('file.client.name')->label('Client')->searchable()->placeholder('—')->limit(22),
                TextColumn::make('title')->searchable(),
                TextColumn::make('user.name')->label('Assigned To')->searchable(),
                TextColumn::make('priority')->badge()->color(fn (string $state) => match ($state) {
                    'high' => 'danger',
                    'medium' => 'warning',
                    default => 'gray',
                }),
                TextColumn::make('due_on')
                    ->date('d M Y')
                    ->sortable()
                    ->color(fn ($record) => ! $record->done_on && $record->due_on && $record->due_on->isPast() ? 'danger' : null),
                TextColumn::make('task_status')
                    ->label('Status')
                    ->getStateUsing(function ($record) {
                        if ($record->done_on) {
                            return 'Completed';
                        }
                        if ($record->due_on && $record->due_on->isPast() && ! $record->due_on->isToday()) {
                            return 'Overdue';
                        }
                        if ($record->due_on && $record->due_on->isToday()) {
                            return 'Due Today';
                        }
                        return 'Upcoming';
                    })
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Completed' => 'success',
                        'Overdue' => 'danger',
                        'Due Today' => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('done_on')->label('Completed At')->dateTime('d M Y')->placeholder('Pending')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('done_on')->label('Completion')->nullable(),
            ])
            ->recordActions([
                Action::make('complete')
                    ->label('Done')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Task $record) => $record->done_on === null && (int) $record->user_id === (int) auth()->id())
                    ->action(function (Task $record) {
                        $record->update(['done_on' => now()]);
                        Notification::make()->title('Task completed')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTasks::route('/'),
            'create' => CreateTask::route('/create'),
            'edit' => EditTask::route('/{record}/edit'),
        ];
    }
}
