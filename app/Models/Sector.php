<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sector extends Model
{
    protected $fillable = ['name', 'track', 'requires_etp_cetp', 'is_active'];

    protected $casts = [
        'requires_etp_cetp' => 'boolean',
        'is_active' => 'boolean',
    ];
}
