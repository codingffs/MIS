<?php

namespace App\Filament\Resources\ClientFiles;

use App\Filament\Resources\ClientFiles\Pages\CreateClientFile;
use App\Filament\Resources\ClientFiles\Pages\EditClientFile;
use App\Filament\Resources\ClientFiles\Pages\ListClientFiles;
use App\Filament\Resources\ClientFiles\RelationManagers\ComponentsRelationManager;
use App\Filament\Resources\ClientFiles\RelationManagers\StageHistoryRelationManager;
use App\Models\ClientFile;
use App\Models\Sector;
use App\Models\Stage;
use App\Models\Taluka;
use App\Models\User;
use App\Services\StageWorkflowService;
use App\Services\SubsidyCalculatorService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientFileResource extends Resource
{
    protected static ?string $model = ClientFile::class;

    protected static ?string $navigationLabel = 'Project / File Master';

    protected static ?string $modelLabel = 'Client File';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static string|\UnitEnum|null $navigationGroup = 'Client & File Management';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['client', 'currentStage', 'assignedUser', 'taluka.district']);
        $user = auth()->user();
        if (! $user) {
            return $query;
        }

        if ($user->hasRole([User::ROLE_FILE_EXECUTIVE, User::ROLE_DOCUMENT_STAFF])) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->role === User::ROLE_CLIENT && $user->client_id) {
            $query->where('client_id', $user->client_id);
        }

        return $query;
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();
        return $user && ! $user->hasRole([User::ROLE_CLIENT, User::ROLE_ACCOUNTS, User::ROLE_DOCUMENT_STAFF]);
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        $user = auth()->user();
        return $user && ! $user->hasRole([User::ROLE_CLIENT, User::ROLE_ACCOUNTS, User::ROLE_DOCUMENT_STAFF]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('FileDetails')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('1. Project & Classification')
                        ->columns(3)
                        ->schema([
                            TextInput::make('file_no')
                                ->label('File No.')
                                ->default(fn () => ClientFile::nextFileNo())
                                ->disabled()
                                ->dehydrated(),
                            Select::make('client_id')
                                ->relationship('client', 'name')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    if ($state && ($c = \App\Models\Client::find($state))) {
                                        $set('taluka_id', $c->taluka_id);
                                        $set('taluka_category', $c->taluka_category);
                                    }
                                }),
                            Select::make('scheme_id')
                                ->relationship('scheme', 'name')
                                ->default(fn () => \App\Models\Scheme::where('code', 'VGIP26')->value('id'))
                                ->required(),
                            Select::make('application_type')->options([
                                'new_unit' => 'New Unit',
                                'expansion' => 'Expansion',
                                'addon' => 'Add-on Scheme',
                            ])->default('new_unit')->required(),
                            Select::make('unit_type')->options([
                                'micro' => 'Micro (P&M <= ₹2.5 Cr)',
                                'small' => 'Small (P&M ₹2.5–25 Cr)',
                                'medium' => 'Medium (P&M ₹25–125 Cr)',
                                'large' => 'Large (P&M > ₹125 Cr)',
                                'mega' => 'Mega (GFCI ₹1,000 Cr+ & Jobs Test)',
                                'ultra_mega' => 'Ultra-Mega (GFCI ₹10,000 Cr+ & Jobs Test)',
                            ])->default('small')->required(),
                            Select::make('sector_id')
                                ->relationship('sector', 'name')
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    if ($state && ($s = Sector::find($state))) {
                                        $set('sector_track', $s->track);
                                        $set('thrust_flag', $s->track !== 'general');
                                    }
                                }),
                            Select::make('sector_track')->options([
                                'general' => 'General',
                                'thrust' => 'Thrust',
                                'selected_thrust' => 'Selected Thrust',
                            ])->default('general'),
                            TextInput::make('product')->maxLength(255),
                            Select::make('taluka_id')
                                ->relationship('taluka', 'name')
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    if ($state && ($t = Taluka::find($state))) {
                                        $set('taluka_category', $t->category);
                                    }
                                })
                                ->required(),
                            TextInput::make('taluka_category')->label('Taluka Cat.')->disabled()->dehydrated(),
                            DatePicker::make('docp')->label('DoCP (1st Commercial Sale)'),
                            Select::make('scheme_option')->options([
                                'vgip_2026' => 'VGIP 2026',
                                'aatmanirbhar_old' => 'Old Aatmanirbhar (DoCP <= 04.10.2027)',
                            ])->default('vgip_2026'),
                            TextInput::make('project_cost')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
                            TextInput::make('pm_all_units_india')->numeric()->prefix('₹')->label('P&M Across All India Units')->default(0)->required()->minValue(0),
                            TextInput::make('direct_jobs')->numeric()->default(0)->required()->minValue(0),
                            TextInput::make('connected_load_mw')->numeric()->suffix('MW')->default(0)->required()->minValue(0),
                            TextInput::make('gujarat_workforce_pct')->numeric()->suffix('%')->label('Gujarat Workforce % (Min 85%)')->default(85)->required()->minValue(0)->maxValue(100),
                            TextInput::make('gujarat_managerial_pct')->numeric()->suffix('%')->label('Gujarat Managerial % (Min 60%)')->default(60)->required()->minValue(0)->maxValue(100),
                            Toggle::make('has_etp_cetp')->label('Captive ETP / CETP Access'),
                            Toggle::make('is_self_financed')->label('Self-Financed Project'),
                        ]),

                    Tab::make('2. EFCI & Fixed Asset Register')
                        ->columns(3)
                        ->schema([
                            TextInput::make('efci_land')->numeric()->prefix('₹')->label('Land (Excluded)')->default(0)->required()->minValue(0),
                            TextInput::make('efci_building')->numeric()->prefix('₹')->label('Building (Eligible)')->default(0)->required()->minValue(0),
                            TextInput::make('efci_pm')->numeric()->prefix('₹')->label('Plant & Machinery (Eligible)')->default(0)->required()->minValue(0),
                            TextInput::make('efci_other')->numeric()->prefix('₹')->label('Other Eligible Assets')->default(0)->required()->minValue(0),
                            TextInput::make('gfci_actual')->numeric()->prefix('₹')->label('GFCI Actually Made')->default(0)->required()->minValue(0),
                            TextInput::make('bank_pcc_amt')->numeric()->prefix('₹')->label('Bank PCC Amount'),
                            TextInput::make('ca_cert_amt')->numeric()->prefix('₹')->label('CA/CE/CS Cert. Amount'),
                            TextInput::make('dic_verified_amt')->numeric()->prefix('₹')->label('DIC Verified Amount'),
                            TextInput::make('final_efci')->numeric()->prefix('₹')->label('Final EFCI (Computed)')->default(0)->disabled()->dehydrated(),
                            Repeater::make('assets')
                                ->relationship('assets')
                                ->label('Fixed Asset Register (Step 4 EFCI Build-up)')
                                ->columnSpanFull()
                                ->columns(4)
                                ->collapsed()
                                ->itemLabel(fn (array $state): ?string => ($state['description'] ?? 'New Asset')
                                    . (isset($state['amount']) && $state['amount'] !== '' ? ' — ₹' . number_format((float) $state['amount']) : ''))
                                ->schema([
                                    Select::make('asset_head')->options([
                                        'factory_building' => 'Factory / Process Building (100%)',
                                        'admin_building' => 'Admin / Unused Building (Lower of Actual & R&B)',
                                        'technology_ip' => 'Tech / Design / Patents (<= 10% P&M)',
                                        'dg_set' => 'DG Set (<= 50% Load)',
                                        'project_infra' => 'Project Infra (50% MSME / 100% Inside Large)',
                                        'excluded_item' => 'Excluded (Land, WC, 2nd-hand, etc.)',
                                    ])->required(),
                                    TextInput::make('description')->required(),
                                    TextInput::make('vendor'),
                                    TextInput::make('invoice_no'),
                                    DatePicker::make('invoice_date'),
                                    DatePicker::make('payment_date'),
                                    TextInput::make('amount')->numeric()->prefix('₹')->required(),
                                    TextInput::make('rb_schedule_amt')->numeric()->prefix('₹')->label('R&B Rate (if Admin)'),
                                    Toggle::make('is_inside_premises')->default(true),
                                ]),
                        ]),

                    Tab::make('3. Incentive Mix & Loan / Power')
                        ->columns(3)
                        ->schema([
                            TextInput::make('term_loan_bank')->label('Term Loan Bank'),
                            TextInput::make('term_loan_amount')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
                            TextInput::make('term_loan_rate')->numeric()->suffix('%')->default(9.50)->required()->minValue(0),
                            TextInput::make('annual_power_units')->numeric()->label('Annual DISCOM/RE Units')->default(0)->required()->minValue(0),
                            TextInput::make('chosen_capital_pct')->numeric()->suffix('%')->label('Chosen Capital %')->default(25)->required()->minValue(0)->maxValue(100),
                            TextInput::make('chosen_interest_pct')->numeric()->suffix('%')->label('Chosen Interest Cap %')->default(10)->required()->minValue(0)->maxValue(100),
                            TextInput::make('chosen_power_pct')->numeric()->suffix('%')->label('Chosen Power Cap %')->default(25)->required()->minValue(0)->maxValue(100),
                        ]),

                    Tab::make('4. Stage, Deadlines & Fees')
                        ->columns(3)
                        ->schema([
                            Select::make('current_stage_id')
                                ->relationship('currentStage', 'name')
                                ->disabled(fn (string $operation) => $operation === 'edit')
                                ->dehydrated(),
                            Select::make('assigned_to')
                                ->relationship('assignedUser', 'name')
                                ->searchable()
                                ->preload(),
                            DatePicker::make('next_action_date'),
                            Select::make('status')->options([
                                'active' => 'Active',
                                'on_hold' => 'On Hold',
                                'rejected' => 'Rejected',
                                'dropped' => 'Dropped',
                                'closed' => 'Closed',
                            ])->default('active')->disabled()->dehydrated(),
                            TextInput::make('status_reason')->label('Side-State Reason')->disabled()->dehydrated(),
                            DatePicker::make('pec_deadline')->label('PEC Deadline')->disabled()->dehydrated(),
                            DatePicker::make('extended_investment_end')->label('Inv. Window End')->disabled()->dehydrated(),
                            DatePicker::make('fec_deadline')->label('FEC Deadline')->disabled()->dehydrated(),
                            TextInput::make('ic_registration_no')->label('IC Registration No. (Large+)'),
                            DatePicker::make('ic_registration_date')->label('IC Registration Date'),
                            TextInput::make('portal_app_no')->label('Portal App No.'),
                            DatePicker::make('portal_filed_date')->label('Portal Filed Date'),
                            DatePicker::make('inspection_date')->label('Inspection Date'),
                            TextInput::make('inspection_outcome')->label('Inspection Outcome'),
                            Select::make('fee_type')->options([
                                'fixed' => 'Fixed Fee',
                                'pct_of_subsidy' => '% of Subsidy',
                                'both' => 'Both (Fixed + %)',
                            ])->default('pct_of_subsidy'),
                            TextInput::make('fee_fixed_amt')->numeric()->prefix('₹')->default(0)->required()->minValue(0),
                            TextInput::make('fee_pct')->numeric()->suffix('%')->default(2.00)->required()->minValue(0)->maxValue(100),
                            Textarea::make('remarks')->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('file_no')->searchable()->sortable()->weight('bold'),
                TextColumn::make('client.name')->searchable()->sortable()->limit(28),
                TextColumn::make('taluka.name')->label('Taluka')->searchable()->toggleable(),
                TextColumn::make('taluka_category')->label('Cat.')->badge()
                    ->color(fn (string $state) => $state === 'A' ? 'success' : 'info'),
                TextColumn::make('unit_type')->badge()->formatStateUsing(fn (string $state) => strtoupper($state)),
                TextColumn::make('final_efci')
                    ->label('Final EFCI')
                    ->formatStateUsing(fn ($state) => '₹' . number_format(((float) $state) / 10_000_000, 2) . ' Cr')
                    ->sortable(),
                TextColumn::make('currentStage.code')
                    ->label('Stage')
                    ->formatStateUsing(fn ($record) => $record->currentStage ? "{$record->currentStage->code}: {$record->currentStage->name}" : '—')
                    ->badge()
                    ->color(fn ($record) => $record->isSlaOverdue() ? 'danger' : 'primary'),
                TextColumn::make('sla_age')
                    ->label('Age / SLA')
                    ->getStateUsing(function ($record) {
                        $days = $record->daysInCurrentStage();
                        $sla = $record->currentStage?->sla_days;
                        return $sla ? "{$days}d / {$sla}d" : "{$days}d";
                    })
                    ->badge()
                    ->color(fn ($record) => $record->isSlaOverdue() ? 'danger' : 'gray'),
                TextColumn::make('assignedUser.name')->label('Owner')->toggleable(),
                TextColumn::make('next_action_date')->date('d M Y')
                    ->color(fn ($record) => $record->next_action_date && $record->next_action_date->isPast() ? 'danger' : null),
            ])
            ->filters([
                SelectFilter::make('current_stage_id')->relationship('currentStage', 'name')->label('Stage'),
                SelectFilter::make('unit_type')->options([
                    'micro' => 'Micro', 'small' => 'Small', 'medium' => 'Medium',
                    'large' => 'Large', 'mega' => 'Mega', 'ultra_mega' => 'Ultra-Mega',
                ]),
                SelectFilter::make('taluka_category')->options(['A' => 'Category A', 'B' => 'Category B']),
                SelectFilter::make('assigned_to')->relationship('assignedUser', 'name')->label('Executive'),
            ])
            ->recordActions([
                Action::make('calculate')
                    ->label('Calculate')
                    ->icon(Heroicon::OutlinedCalculator)
                    ->color('success')
                    ->action(function (ClientFile $record) {
                        $result = app(SubsidyCalculatorService::class)->calculate($record, true);
                        $record->save();
                        $payableCr = number_format($result['totals']['total_payable'] / 10_000_000, 2);
                        Notification::make()
                            ->title("Subsidy Calculated: ₹{$payableCr} Cr Payable")
                            ->body("EFCI: ₹" . number_format($result['final_efci'] / 10_000_000, 2) . " Cr | Lapsed: ₹" . number_format($result['totals']['total_lapsed'] / 10_000_000, 2) . " Cr")
                            ->success()
                            ->send();
                    }),
                Action::make('change_stage')
                    ->label('Move Stage')
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->color('warning')
                    ->form([
                        Select::make('target_stage_id')
                            ->label('Target Stage')
                            ->options(Stage::orderBy('sort_order')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->code} - {$s->name}"]))
                            ->required(),
                        Textarea::make('remark')->label('Remark / Reason')->required(),
                        DatePicker::make('next_action_date')->label('Next Action Date'),
                    ])
                    ->action(function (ClientFile $record, array $data) {
                        $target = Stage::findOrFail($data['target_stage_id']);
                        if (! empty($data['next_action_date'])) {
                            $record->next_action_date = $data['next_action_date'];
                        }
                        app(StageWorkflowService::class)->transition($record, $target, auth()->user(), $data['remark']);
                        Notification::make()->title("Moved to {$target->code} - {$target->name}")->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ComponentsRelationManager::class,
            StageHistoryRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientFiles::route('/'),
            'create' => CreateClientFile::route('/create'),
            'edit' => EditClientFile::route('/{record}/edit'),
        ];
    }
}
