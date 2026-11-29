<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GreenBomMaterial extends Model
{
    protected $fillable = [
        'green_bom_id',
        'material_name',
        'emission_factor_id',
        'quantity',
        'unit',
        'unit_cost',
        'subtotal_emission',
        'subtotal_cost',
    ];

    protected function casts(): array
    {
        return [
            'quantity'          => 'decimal:4',
            'unit_cost'         => 'decimal:2',
            'subtotal_emission' => 'decimal:4',
            'subtotal_cost'     => 'decimal:2',
        ];
    }

    public function greenBom(): BelongsTo
    {
        return $this->belongsTo(GreenBom::class);
    }

    public function emissionFactor(): BelongsTo
    {
        return $this->belongsTo(EmissionFactor::class);
    }
}
