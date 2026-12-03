<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileAsset extends Model
{
    protected $fillable = [
        'file_id',
        'asset_head',
        'description',
        'vendor',
        'invoice_no',
        'invoice_date',
        'payment_date',
        'amount',
        'rb_schedule_amt',
        'is_inside_premises',
        'tag',
        'eligible_amount',
        'exclusion_reason',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'payment_date' => 'date',
        'is_inside_premises' => 'boolean',
        'amount' => 'decimal:2',
        'rb_schedule_amt' => 'decimal:2',
        'eligible_amount' => 'decimal:2',
    ];

    public function file(): BelongsTo
    {
        return $this->belongsTo(ClientFile::class, 'file_id');
    }
}
