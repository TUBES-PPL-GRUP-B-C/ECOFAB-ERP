<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GreenBom extends Model
{
    protected $fillable = [
        'product_id',
        'version',
        'output_qty',
        'total_emission',
        'total_cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'output_qty'     => 'decimal:3',
            'total_emission' => 'decimal:4',
            'total_cost'     => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(GreenBomMaterial::class);
    }

    public function machines(): HasMany
    {
        return $this->hasMany(GreenBomMachine::class);
    }

    public function getEmissionPerUnitAttribute(): float
    {
        $divisor = (float) $this->output_qty > 0 ? (float) $this->output_qty : 1.0;
        return round((float) $this->total_emission / $divisor, 4);
    }

    public function getCostPerUnitAttribute(): float
    {
        $divisor = (float) $this->output_qty > 0 ? (float) $this->output_qty : 1.0;
        return round((float) $this->total_cost / $divisor, 2);
    }
}
