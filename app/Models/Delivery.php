<?php

namespace App\Models;

use App\Traits\InteractsWithSalesDocument;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Delivery extends Model
{
    use HasFactory;
    use InteractsWithSalesDocument;
    use Searchable;

    public const STATUSES = [
        'draft' => 'Draft',
        'shipped' => 'Dikirim',
        'delivered' => 'Terkirim',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'delivery_number',
        'sales_order_id',
        'warehouse_id',
        'delivery_date',
        'status',
        'ship_address',
        'driver',
        'vehicle_no',
        'stock_deducted_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'stock_deducted_at' => 'datetime',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'delivery_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->resolveLabel(self::STATUSES, $this->status);
    }

    /**
     * Status badge yang dikenali komponen x-badge.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'shipped' => 'proses',
            'delivered' => 'selesai',
            'cancelled' => 'batal',
            default => 'draft',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'shipped'], true);
    }

    public function isDeletable(): bool
    {
        return in_array($this->status, ['draft', 'cancelled'], true)
            && $this->stock_deducted_at === null
            && $this->invoice?->payment_status !== 'paid';
    }

    public function requiresStockDeduction(): bool
    {
        return in_array($this->status, ['shipped', 'delivered'], true);
    }

    protected static function documentPrefix(): string
    {
        return 'SJ';
    }

    protected static function documentNumberColumn(): string
    {
        return 'delivery_number';
    }
}
