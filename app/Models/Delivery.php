<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Delivery extends Model
{
    use HasFactory;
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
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

    /**
     * Nomor Surat Jalan berurutan per hari: SJ-YYYYMMDD-001.
     */
    public static function generateNumber(): string
    {
        $prefix = 'SJ-' . now()->format('Ymd') . '-';

        $last = static::where('delivery_number', 'like', $prefix . '%')
            ->orderByDesc('delivery_number')
            ->lockForUpdate()
            ->value('delivery_number');

        $next = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
