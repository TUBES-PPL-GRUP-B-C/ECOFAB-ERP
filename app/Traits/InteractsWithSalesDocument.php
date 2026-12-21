<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait InteractsWithSalesDocument
{
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param array<string, string> $map
     */
    protected function resolveLabel(array $map, ?string $value): string
    {
        return $map[$value] ?? ucfirst((string) $value);
    }

    /**
     * Nomor dokumen penjualan berurutan per hari: <PREFIX>-YYYYMMDD-001.
     */
    public static function generateNumber(): string
    {
        $column = static::documentNumberColumn();
        $prefix = static::documentPrefix() . '-' . now()->format('Ymd') . '-';

        $last = static::where($column, 'like', $prefix . '%')
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $next = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    abstract protected static function documentPrefix(): string;

    abstract protected static function documentNumberColumn(): string;
}
