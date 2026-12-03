<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Claim extends Model
{
    use Auditable;

    protected $fillable = [
        'file_component_id',
        'claim_year',
        'period_from',
        'period_to',
        'due_date',
        'claimed_amt',
        'filed_on',
        'sanctioned_amt',
        'received_amt',
        'utr',
        'received_on',
        'status',
        'remarks',
    ];

    protected $casts = [
        'period_from' => 'date',
        'period_to' => 'date',
        'due_date' => 'date',
        'filed_on' => 'date',
        'received_on' => 'date',
        'claimed_amt' => 'decimal:2',
        'sanctioned_amt' => 'decimal:2',
        'received_amt' => 'decimal:2',
    ];

    public function fileComponent(): BelongsTo
    {
        return $this->belongsTo(FileComponent::class);
    }
}
