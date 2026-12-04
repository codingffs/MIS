<?php

namespace App\Filament\Resources\Receipts;

use App\Filament\Resources\Receipts\Pages\CreateReceipt;
use App\Filament\Resources\Receipts\Pages\EditReceipt;
use App\Filament\Resources\Receipts\Pages\ListReceipts;
use App\Models\Receipt;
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
use Filament\Tables\Table;

class ReceiptResource extends Resource
{
    protected static ?string $model = Receipt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|\UnitEnum|null $navigationGroup = 'Fees & Billing';

    protected static ?int $navigationSort = 21;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole([User::ROLE_SUPER_ADMIN, User::ROLE_PARTNER, User::ROLE_ACCOUNTS]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Receipt Details')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextInput::make('receipt_no')
                        ->default(fn () => Receipt::nextReceiptNo())
                        ->disabled()
                        ->dehydrated(),
                    Select::make('client_id')
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (callable $set) {
                            $set('invoice_id', null);
                            $set('file_id', null);
                        })
                        ->required(),
                    Select::make('invoice_id')
                        ->label('Invoice')
                        ->options(fn ($get) => $get('client_id')
                            ? \App\Models\Invoice::where('client_id', $get('client_id'))->pluck('invoice_no', 'id')
                            : \App\Models\Invoice::pluck('invoice_no', 'id'))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set) {
                            if ($state && ($inv = \App\Models\Invoice::find($state))) {
                                $set('client_id', $inv->client_id);
                                $set('file_id', $inv->file_id);
                            }
                        }),
                    Select::make('file_id')
                        ->label('File')
                        ->options(fn ($get) => $get('client_id')
                            ? \App\Models\ClientFile::where('client_id', $get('client_id'))->pluck('file_no', 'id')
                            : [])
                        ->placeholder('Select Client first')
                        ->searchable(),
                    TextInput::make('amount')->numeric()->prefix('₹')->required(),
                    DatePicker::make('receipt_date')->required()->default(now()),
                    Select::make('mode')->options([
                        'neft_rtgs' => 'NEFT / RTGS',
                        'cheque' => 'Cheque',
                        'upi' => 'UPI',
                        'cash' => 'Cash',
                    ])->default('neft_rtgs')->required(),
                    TextInput::make('reference_no')->maxLength(64)->columnSpan(2),
                    Textarea::make('remarks')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('receipt_date', 'desc')
            ->columns([
                TextColumn::make('receipt_no')->searchable()->sortable()->weight('bold'),
                TextColumn::make('invoice.invoice_no')->label('Invoice')->searchable()->placeholder('Advance'),
                TextColumn::make('client.name')->searchable()->limit(25),
                TextColumn::make('file.file_no')->label('File No.')->searchable()->placeholder('—'),
                TextColumn::make('amount')->money('INR')->sortable(),
                TextColumn::make('receipt_date')->date('d M Y'),
                TextColumn::make('mode')->badge(),
                TextColumn::make('reference_no')->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReceipts::route('/'),
            'create' => CreateReceipt::route('/create'),
            'edit' => EditReceipt::route('/{record}/edit'),
        ];
    }
}
