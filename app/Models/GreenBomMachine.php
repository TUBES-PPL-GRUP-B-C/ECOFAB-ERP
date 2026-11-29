<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GreenBomMachine extends Model
{
    protected $fillable = [
        'green_bom_id',
        'machine_id',
        'hours',
        'power_kw',
        'rate_per_hour',
        'subtotal_emission',
        'subtotal_cost',
    ];

    protected function casts(): array
    {
        return [
            'hours'             => 'decimal:3',
            'power_kw'          => 'decimal:3',
            'rate_per_hour'     => 'decimal:2',
            'subtotal_emission' => 'decimal:4',
            'subtotal_cost'     => 'decimal:2',
        ];
    }

    public function greenBom(): BelongsTo
    {
        return $this->belongsTo(GreenBom::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }
}
