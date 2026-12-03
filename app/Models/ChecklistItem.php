<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends Model
{
    protected $fillable = [
        'scheme_id',
        'name',
        'category',
        'mandatory',
        'has_expiry',
        'sort_order',
    ];

    protected $casts = [
        'mandatory' => 'boolean',
        'has_expiry' => 'boolean',
    ];

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }
}
