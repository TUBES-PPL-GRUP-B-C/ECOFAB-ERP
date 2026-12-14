<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmissionFactor extends Model
{
    public const TYPE_ELECTRICITY = 'electricity';

    protected $fillable = [
        'name',
        'type',
        'unit',
        'value_kg_co2e',
        'source',
        'year',
    ];

    protected function casts(): array
    {
        return [
            'value_kg_co2e' => 'decimal:5',
            'year' => 'integer',
        ];
    }

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }

    public function greenBomMaterials(): HasMany
    {
        return $this->hasMany(GreenBomMaterial::class);
    }

    /**
     * Material gudang (modul FR-10) hanya dibaca untuk mengecek pemakaian.
     */
    public function warehouseMaterials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    /**
     * Faktor yang masih dirujuk data lain tidak boleh dihapus, karena FK-nya
     * nullOnDelete akan mengosongkan rujukan dan mengubah hasil hitung emisi.
     */
    public function isInUse(): bool
    {
        return $this->machines()->exists()
            || $this->greenBomMaterials()->exists()
            || $this->warehouseMaterials()->exists();
    }
}
