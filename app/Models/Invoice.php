<?php

namespace App\Models;

use App\Traits\InteractsWithSalesDocument;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;
    use InteractsWithSalesDocument;
    use Searchable;

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Belum Lunas',
        'paid' => 'Lunas',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'invoice_number',
        'sales_order_id',
        'delivery_id',
        'issue_date',
        'due_date',
        'total_amount',
        'payment_status',
        'paid_at',
        'pdf_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return $this->resolveLabel(self::PAYMENT_STATUSES, $this->payment_status);
    }

    /**
     * Status badge yang dikenali komponen x-badge.
     */
    public function getPaymentStatusBadgeAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'selesai',
            'cancelled' => 'batal',
            default => 'menunggu',
        };
    }

    protected static function documentPrefix(): string
    {
        return 'INV';
    }

    protected static function documentNumberColumn(): string
    {
        return 'invoice_number';
    }
}
