<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use Auditable;

    protected $fillable = [
        'file_id',
        'checklist_item_id',
        'title',
        'status',
        'path',
        'version',
        'expiry_date',
        'uploaded_by',
        'verified_by',
        'verified_at',
        'remarks',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (Document $doc) {
            if ($doc->isDirty('path') && $doc->getOriginal('path') && $doc->path) {
                $doc->version = ((int) $doc->getOriginal('version')) + 1;
                if ($doc->status === 'pending' || $doc->status === 'rejected') {
                    $doc->status = 'received';
                }
            }
        });
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(ClientFile::class, 'file_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
