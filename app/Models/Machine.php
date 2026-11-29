<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Machine extends Model
{
    protected $fillable = [
        'code',
        'name',
        'power_kw',
        'power_unit',
        'emission_factor_id',
        'status',
        'maintenance_due',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'power_kw'         => 'decimal:3',
            'maintenance_due'  => 'date',
        ];
    }

    public function emissionFactor(): BelongsTo
    {
        return $this->belongsTo(EmissionFactor::class);
    }

    /**
     * Label status untuk tampilan.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'active'      => 'Aktif',
            'maintenance' => 'Maintenance',
            'inactive'    => 'Nonaktif',
            default       => ucfirst($this->status),
        };
    }
}
