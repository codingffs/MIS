<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use Auditable;

    protected $fillable = [
        'file_id',
        'user_id',
        'title',
        'description',
        'priority',
        'due_on',
        'done_on',
        'created_by',
    ];

    protected $casts = [
        'due_on' => 'date',
        'done_on' => 'datetime',
    ];

    public function file(): BelongsTo
    {
        return $this->belongsTo(ClientFile::class, 'file_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
