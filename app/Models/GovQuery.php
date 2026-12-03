<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GovQuery extends Model
{
    use Auditable;

    protected $table = 'queries';

    protected $fillable = [
        'file_id',
        'query_no',
        'raised_on',
        'raised_by',
        'query_text',
        'reply_on',
        'reply_text',
        'reply_path',
        'status',
        'sla_due_on',
        'created_by',
    ];

    protected $casts = [
        'raised_on' => 'date',
        'reply_on' => 'date',
        'sla_due_on' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (GovQuery $query) {
            if (empty($query->sla_due_on) && $query->raised_on) {
                $query->sla_due_on = $query->raised_on->copy()->addDays(15);
            }
        });
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(ClientFile::class, 'file_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
