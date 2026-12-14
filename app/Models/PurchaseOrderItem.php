<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderItem extends Model
{
    protected $attributes = [
        'received_qty' => 0,
    ];

    protected $fillable = [
        'purchase_order_id',
        'material_id',
        'qty',
        'unit_price',
        'subtotal',
        'received_qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'received_qty' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            if ($item->subtotal === null || $item->isDirty(['qty', 'unit_price'])) {
                $item->subtotal = number_format(
                    round((float) $item->qty * (float) $item->unit_price, 2),
                    2,
                    '.',
                    ''
                );
            }
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}
