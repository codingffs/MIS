<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use Auditable;

    protected $fillable = [
        'invoice_no',
        'client_id',
        'file_id',
        'invoice_date',
        'due_date',
        'amount',
        'tax_amount',
        'total_amount',
        'description',
        'status',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public static function nextInvoiceNo(): string
    {
        $next = (static::max('id') ?? 0) + 1;
        return sprintf('INV-26-%04d', $next);
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            if (empty($invoice->invoice_no)) {
                $invoice->invoice_no = static::nextInvoiceNo();
            }
        });

        static::saving(function (Invoice $invoice) {
            $invoice->total_amount = (float) $invoice->amount + (float) $invoice->tax_amount;
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(ClientFile::class, 'file_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function refreshPaymentStatus(): void
    {
        $paid = (float) $this->receipts()->sum('amount');
        if ($paid <= 0) {
            $this->status = 'unpaid';
        } elseif ($paid + 0.01 < (float) $this->total_amount) {
            $this->status = 'partial';
        } else {
            $this->status = 'paid';
        }
        $this->saveQuietly();
    }
}
