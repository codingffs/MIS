<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class ClientFile extends Model
{
    use Auditable;

    protected $table = 'files';

    protected $fillable = [
        'file_no',
        'client_id',
        'scheme_id',
        'application_type',
        'unit_type',
        'sector_id',
        'sector_track',
        'thrust_flag',
        'product',
        'taluka_id',
        'taluka_category',
        'docp',
        'scheme_option',
        'is_self_financed',
        'project_cost',
        'pm_all_units_india',
        'connected_load_mw',
        'direct_jobs',
        'has_etp_cetp',
        'gujarat_workforce_pct',
        'gujarat_managerial_pct',
        'efci_land',
        'efci_building',
        'efci_pm',
        'efci_other',
        'efci_total',
        'gfci_actual',
        'bank_pcc_amt',
        'ca_cert_amt',
        'dic_verified_amt',
        'final_efci',
        'term_loan_bank',
        'term_loan_amount',
        'term_loan_rate',
        'annual_power_units',
        'chosen_capital_pct',
        'chosen_interest_pct',
        'chosen_power_pct',
        'current_stage_id',
        'stage_entered_at',
        'assigned_to',
        'next_action_date',
        'status',
        'status_reason',
        'pec_deadline',
        'extended_investment_end',
        'fec_deadline',
        'ic_registration_no',
        'ic_registration_date',
        'portal_app_no',
        'portal_filed_date',
        'inspection_date',
        'inspection_outcome',
        'fee_type',
        'fee_fixed_amt',
        'fee_pct',
        'remarks',
    ];

    protected $casts = [
        'thrust_flag' => 'boolean',
        'is_self_financed' => 'boolean',
        'has_etp_cetp' => 'boolean',
        'docp' => 'date',
        'stage_entered_at' => 'datetime',
        'next_action_date' => 'date',
        'pec_deadline' => 'date',
        'extended_investment_end' => 'date',
        'fec_deadline' => 'date',
        'ic_registration_date' => 'date',
        'portal_filed_date' => 'date',
        'inspection_date' => 'date',
        'project_cost' => 'decimal:2',
        'pm_all_units_india' => 'decimal:2',
        'connected_load_mw' => 'decimal:2',
        'gujarat_workforce_pct' => 'decimal:2',
        'gujarat_managerial_pct' => 'decimal:2',
        'efci_land' => 'decimal:2',
        'efci_building' => 'decimal:2',
        'efci_pm' => 'decimal:2',
        'efci_other' => 'decimal:2',
        'efci_total' => 'decimal:2',
        'gfci_actual' => 'decimal:2',
        'bank_pcc_amt' => 'decimal:2',
        'ca_cert_amt' => 'decimal:2',
        'dic_verified_amt' => 'decimal:2',
        'final_efci' => 'decimal:2',
        'term_loan_amount' => 'decimal:2',
        'term_loan_rate' => 'decimal:2',
        'chosen_capital_pct' => 'decimal:2',
        'chosen_interest_pct' => 'decimal:2',
        'chosen_power_pct' => 'decimal:2',
        'fee_fixed_amt' => 'decimal:2',
        'fee_pct' => 'decimal:2',
    ];

    public static function nextFileNo(): string
    {
        $nextId = (static::max('id') ?? 0) + 1;
        return sprintf('GIP26/%04d', $nextId);
    }

    protected static function booted(): void
    {
        static::creating(function (ClientFile $file) {
            if (empty($file->file_no)) {
                $file->file_no = static::nextFileNo();
            }
            if (empty($file->current_stage_id)) {
                $s01 = Stage::where('code', 'S01')->first();
                if ($s01) {
                    $file->current_stage_id = $s01->id;
                }
            }
            if (empty($file->stage_entered_at)) {
                $file->stage_entered_at = now();
            }
        });

        static::saving(function (ClientFile $file) {
            if ($file->taluka_id) {
                $taluka = Taluka::find($file->taluka_id);
                if ($taluka) {
                    $file->taluka_category = $taluka->category;
                }
            }
            $file->efci_total = (float) ($file->efci_building ?? 0) + (float) ($file->efci_pm ?? 0) + (float) ($file->efci_other ?? 0);
            foreach ([
                'project_cost', 'pm_all_units_india', 'connected_load_mw', 'direct_jobs',
                'gujarat_workforce_pct', 'gujarat_managerial_pct', 'efci_land', 'efci_building',
                'efci_pm', 'efci_other', 'efci_total', 'gfci_actual', 'final_efci',
                'term_loan_amount', 'term_loan_rate', 'annual_power_units',
                'chosen_capital_pct', 'chosen_interest_pct', 'chosen_power_pct',
                'fee_fixed_amt', 'fee_pct',
            ] as $numCol) {
                if ($file->{$numCol} === null) {
                    $file->{$numCol} = 0;
                }
            }
            if ($file->status === null) {
                $file->status = 'active';
            }
        });

        static::created(function (ClientFile $file) {
            if ($file->current_stage_id) {
                StageHistory::create([
                    'file_id' => $file->id,
                    'from_stage_id' => null,
                    'to_stage_id' => $file->current_stage_id,
                    'user_id' => auth()->id(),
                    'remark' => 'File created',
                    'changed_at' => now(),
                ]);
            }

            if ($file->scheme_id) {
                $items = ChecklistItem::where('scheme_id', $file->scheme_id)->get();
                foreach ($items as $item) {
                    Document::create([
                        'file_id' => $file->id,
                        'checklist_item_id' => $item->id,
                        'title' => $item->name,
                        'status' => 'pending',
                        'version' => 1,
                    ]);
                }
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function taluka(): BelongsTo
    {
        return $this->belongsTo(Taluka::class);
    }

    public function currentStage(): BelongsTo
    {
        return $this->belongsTo(Stage::class, 'current_stage_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(FileAsset::class, 'file_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(FileComponent::class, 'file_id');
    }

    public function stageHistory(): HasMany
    {
        return $this->hasMany(StageHistory::class, 'file_id')->orderByDesc('changed_at');
    }

    public function latestStageHistory(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(StageHistory::class, 'file_id')->latestOfMany('changed_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'file_id');
    }

    public function queries(): HasMany
    {
        return $this->hasMany(GovQuery::class, 'file_id');
    }

    public function claims(): HasManyThrough
    {
        return $this->hasManyThrough(Claim::class, FileComponent::class, 'file_id', 'file_component_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'file_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'file_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'file_id');
    }

    public static function applyUserScope(\Illuminate\Database\Eloquent\Builder $query, ?User $user): \Illuminate\Database\Eloquent\Builder
    {
        if (! $user) {
            return $query;
        }
        if ($user->hasRole([User::ROLE_FILE_EXECUTIVE, User::ROLE_DOCUMENT_STAFF])) {
            return $query->where('assigned_to', $user->id);
        }
        if ($user->role === User::ROLE_CLIENT && $user->client_id) {
            return $query->where('client_id', $user->client_id);
        }
        return $query;
    }

    public function daysInCurrentStage(): int
    {
        if (! $this->stage_entered_at) {
            return 0;
        }
        return (int) Carbon::parse($this->stage_entered_at)->diffInDays(now());
    }

    public function isSlaOverdue(): bool
    {
        $sla = $this->currentStage?->sla_days;
        if (! $sla) {
            return false;
        }
        return $this->daysInCurrentStage() > $sla;
    }
}
