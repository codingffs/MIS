<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scheme extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'is_addon',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected $casts = [
        'is_addon' => 'boolean',
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    public function rates(): HasMany
    {
        return $this->hasMany(SchemeRate::class);
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('sort_order');
    }
}
