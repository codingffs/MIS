<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Models\Invoice;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Fees & Billing';

    protected static ?int $navigationSort = 20;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole([User::ROLE_SUPER_ADMIN, User::ROLE_PARTNER, User::ROLE_ACCOUNTS]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Invoice Details')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextInput::make('invoice_no')
                        ->default(fn () => Invoice::nextInvoiceNo())
                        ->disabled()
                        ->dehydrated(),
                    Select::make('client_id')
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(fn (callable $set) => $set('file_id', null))
                        ->required(),
                    Select::make('file_id')
                        ->label('File')
                        ->options(fn ($get) => $get('client_id')
                            ? \App\Models\ClientFile::where('client_id', $get('client_id'))->pluck('file_no', 'id')
                            : [])
                        ->placeholder('Select Client first')
                        ->searchable(),
                    DatePicker::make('invoice_date')->required()->default(now()),
                    DatePicker::make('due_date')->default(now()->addDays(15)),
                    TextInput::make('amount')->numeric()->prefix('₹')->required()->minValue(0),
                    TextInput::make('tax_amount')->numeric()->prefix('₹')->label('GST / Tax')->default(0)->required()->minValue(0),
                    TextInput::make('description')->columnSpan(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('invoice_date', 'desc')
            ->columns([
                TextColumn::make('invoice_no')->searchable()->sortable()->weight('bold'),
                TextColumn::make('client.name')->searchable()->limit(25),
                TextColumn::make('file.file_no')->label('File No.')->searchable()->placeholder('—'),
                TextColumn::make('invoice_date')->date('d M Y'),
                TextColumn::make('total_amount')->money('INR')->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Paid')
                    ->getStateUsing(fn (Invoice $record) => (float) $record->receipts()->sum('amount'))
                    ->money('INR'),
                TextColumn::make('outstanding_amount')
                    ->label('Outstanding')
                    ->getStateUsing(fn (Invoice $record) => max(0, (float) $record->total_amount - (float) $record->receipts()->sum('amount')))
                    ->money('INR')
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'paid' => 'success',
                    'partial' => 'warning',
                    default => 'danger',
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options(['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid']),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'create' => CreateInvoice::route('/create'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }
}
