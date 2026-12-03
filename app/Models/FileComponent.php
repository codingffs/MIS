<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileComponent extends Model
{
    use Auditable;

    protected $fillable = [
        'file_id',
        'component',
        'addon_name',
        'chosen_pct',
        'eligible_amt',
        'sanctioned_amt',
        'sanction_letter_no',
        'sanction_letter_date',
        'yearly_schedule',
    ];

    protected $casts = [
        'chosen_pct' => 'decimal:2',
        'eligible_amt' => 'decimal:2',
        'sanctioned_amt' => 'decimal:2',
        'sanction_letter_date' => 'date',
        'yearly_schedule' => 'array',
    ];

    public function file(): BelongsTo
    {
        return $this->belongsTo(ClientFile::class, 'file_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'file_component_id')->orderBy('claim_year');
    }
}
