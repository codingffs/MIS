<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use Auditable;

    protected $fillable = [
        'receipt_no',
        'invoice_id',
        'client_id',
        'file_id',
        'amount',
        'receipt_date',
        'mode',
        'reference_no',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public static function nextReceiptNo(): string
    {
        $next = (static::max('id') ?? 0) + 1;
        return sprintf('RCP-26-%04d', $next);
    }

    protected static function booted(): void
    {
        static::creating(function (Receipt $receipt) {
            if (empty($receipt->receipt_no)) {
                $receipt->receipt_no = static::nextReceiptNo();
            }
        });

        static::saved(function (Receipt $receipt) {
            $receipt->invoice?->refreshPaymentStatus();
        });

        static::deleted(function (Receipt $receipt) {
            $receipt->invoice?->refreshPaymentStatus();
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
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
