<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemeRate extends Model
{
    protected $fillable = [
        'scheme_id',
        'unit_type',
        'sector_track',
        'taluka_category',
        'capital_subsidy_pct',
        'capital_paid_over_years',
        'capital_lump_sum_year1',
        'interest_subsidy_pct',
        'interest_extra_special_pct',
        'interest_years',
        'interest_cap_pct',
        'power_rate_per_unit',
        'power_years',
        'power_cap_pct',
        'annual_ceiling_pct',
        'annual_ceiling_year1_pct',
        'annual_ceiling_subsequent_pct',
        'annual_ceiling_max_cr',
        'overall_ceiling_pct',
    ];

    protected $casts = [
        'capital_lump_sum_year1' => 'boolean',
        'capital_subsidy_pct' => 'decimal:2',
        'interest_subsidy_pct' => 'decimal:2',
        'interest_extra_special_pct' => 'decimal:2',
        'interest_cap_pct' => 'decimal:2',
        'power_rate_per_unit' => 'decimal:2',
        'power_cap_pct' => 'decimal:2',
        'annual_ceiling_pct' => 'decimal:2',
        'annual_ceiling_year1_pct' => 'decimal:2',
        'annual_ceiling_subsequent_pct' => 'decimal:2',
        'annual_ceiling_max_cr' => 'decimal:2',
        'overall_ceiling_pct' => 'decimal:2',
    ];

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }
}
