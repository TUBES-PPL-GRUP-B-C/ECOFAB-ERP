<?php

namespace App\Models;

use App\Services\CarbonCalculatorService;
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
        return $this->perUnit((float) $this->total_emission, CarbonCalculatorService::EMISSION_SCALE);
    }

    public function getCostPerUnitAttribute(): float
    {
        return $this->perUnit((float) $this->total_cost, CarbonCalculatorService::COST_SCALE);
    }

    /**
     * Pembagian per unit tetap di CarbonCalculatorService. Data lama dengan
     * output 0 (sebelum validasi > 0 berlaku) diperlakukan sebagai 1 unit
     * agar halaman tidak error.
     */
    private function perUnit(float $total, int $scale): float
    {
        $outputQty = (float) $this->output_qty > 0 ? (float) $this->output_qty : 1.0;

        return app(CarbonCalculatorService::class)->perUnit($total, $outputQty, $scale);
    }
}
