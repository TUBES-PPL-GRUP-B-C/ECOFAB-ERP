<?php

namespace App\Models;

use App\Traits\InteractsWithSalesDocument;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class SalesOrder extends Model
{
    use HasFactory;
    use InteractsWithSalesDocument;
    use Searchable;

    public const STATUSES = [
        'draft' => 'Draft',
        'confirmed' => 'Dikonfirmasi',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'so_number',
        'customer_id',
        'order_date',
        'status',
        'total_amount',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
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
            'confirmed' => 'disetujui',
            'cancelled' => 'batal',
            default => 'draft',
        };
    }

    public function hasDeliveries(): bool
    {
        return Schema::hasTable('deliveries') && $this->deliveries()->exists();
    }

    public function hasActiveDelivery(): bool
    {
        return Schema::hasTable('deliveries')
            && $this->deliveries()->where('status', '!=', 'cancelled')->exists();
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'confirmed'], true) && ! $this->hasDeliveries();
    }

    public function isDeletable(): bool
    {
        return in_array($this->status, ['draft', 'cancelled'], true) && ! $this->hasDeliveries();
    }

    protected static function documentPrefix(): string
    {
        return 'SO';
    }

    protected static function documentNumberColumn(): string
    {
        return 'so_number';
    }
}
