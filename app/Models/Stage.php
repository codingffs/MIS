<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    protected $fillable = [
        'code',
        'name',
        'sort_order',
        'owner_role',
        'sla_days',
        'exit_criteria_summary',
        'is_side_state',
        'is_repeatable',
        'requires_partner_approval',
    ];

    protected $casts = [
        'is_side_state' => 'boolean',
        'is_repeatable' => 'boolean',
        'requires_partner_approval' => 'boolean',
    ];

    public function files(): HasMany
    {
        return $this->hasMany(ClientFile::class, 'current_stage_id');
    }
}
