<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class PurchaseOrder extends Model
{
    use Auditable;
    use Searchable;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RECEIVED = 'received';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SUBMITTED => 'Diajukan',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_RECEIVED => 'Diterima',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'total_amount' => 0,
    ];

    protected $fillable = [
        'po_number',
        'supplier_id',
        'order_date',
        'status',
        'total_amount',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'total_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function canBeSubmitted(): bool
    {
        return $this->isDraft() && ! $this->hasGoodsReceipts();
    }

    public function canBeApproved(): bool
    {
        return $this->isSubmitted() && ! $this->hasGoodsReceipts();
    }

    public function hasGoodsReceipts(): bool
    {
        return Schema::hasTable('goods_receipts') && $this->goodsReceipts()->exists();
    }

    public function recalculateTotal(): string
    {
        $total = round((float) $this->items()->sum('subtotal'), 2);
        $formatted = number_format($total, 2, '.', '');

        $this->update([
            'total_amount' => $formatted,
        ]);

        return $formatted;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getBadgeStatusAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'draft',
            self::STATUS_SUBMITTED => 'menunggu',
            self::STATUS_APPROVED => 'disetujui',
            self::STATUS_REJECTED => 'ditolak',
            self::STATUS_RECEIVED => 'selesai',
            default => 'default',
        };
    }

    public static function generateNumber(): string
    {
        $prefix = 'PO-' . now()->format('Ymd') . '-';

        $last = static::where('po_number', 'like', $prefix . '%')
            ->orderByDesc('po_number')
            ->lockForUpdate()
            ->value('po_number');

        $next = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
