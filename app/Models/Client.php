<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'constitution',
        'gstin',
        'udyam_no',
        'pan',
        'promoters',
        'contact_person',
        'contact_email',
        'contact_phone',
        'address',
        'district_id',
        'taluka_id',
        'taluka_category',
        'women_flag',
        'first_gen_flag',
        'startup_flag',
        'thrust_flag',
        'created_by',
    ];

    protected $casts = [
        'women_flag' => 'boolean',
        'first_gen_flag' => 'boolean',
        'startup_flag' => 'boolean',
        'thrust_flag' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Client $client) {
            if ($client->taluka_id) {
                $taluka = Taluka::find($client->taluka_id);
                if ($taluka) {
                    $client->taluka_category = $taluka->category;
                    if (! $client->district_id) {
                        $client->district_id = $taluka->district_id;
                    }
                }
            }
        });
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function taluka(): BelongsTo
    {
        return $this->belongsTo(Taluka::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ClientFile::class, 'client_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }
}
