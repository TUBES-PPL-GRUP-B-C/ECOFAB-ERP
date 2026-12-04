<?php

namespace App\Services;

use App\Contracts\ProductStockDispatcher;
use App\Models\Delivery;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProductStockDispatchService implements ProductStockDispatcher
{
    public function isIntegrated(): bool
    {
        return Schema::hasTable('product_stocks');
    }

    public function deductForDelivery(Delivery $delivery): bool
    {
        $locked = Delivery::query()->lockForUpdate()->findOrFail($delivery->id);

        if ($locked->stock_deducted_at !== null || ! $this->isIntegrated()) {
            return false;
        }

        $salesOrder = $locked->salesOrder()->with('items')->firstOrFail();
        $demands = [];

        foreach ($salesOrder->items as $item) {
            if (! filled($item->product_id)) {
                continue;
            }

            $productId = (int) $item->product_id;
            $qty = round((float) $item->qty, 3);

            if (! isset($demands[$productId])) {
                $demands[$productId] = [
                    'qty' => 0.0,
                    'name' => (string) $item->product_name,
                ];
            }

            $demands[$productId]['qty'] = round($demands[$productId]['qty'] + $qty, 3);
        }

        if ($demands === []) {
            return false;
        }

        foreach ($demands as $productId => $demand) {
            $query = DB::table('product_stocks')->where('product_id', $productId);

            if ($locked->warehouse_id !== null) {
                $query->where('warehouse_id', $locked->warehouse_id);
            }

            $rows = $query->orderBy('warehouse_id')->lockForUpdate()->get();
            $available = round((float) $rows->sum('qty'), 3);
            $requested = $demand['qty'];

            if ($available < $requested) {
                throw ValidationException::withMessages([
                    'status' => "Stok produk jadi '{$demand['name']}' tidak mencukupi untuk dikirim (tersedia: "
                        . format_angka($available, 3)
                        . ', dibutuhkan: '
                        . format_angka($requested, 3)
                        . ').',
                ]);
            }

            $remaining = $requested;

            foreach ($rows as $row) {
                if ($remaining <= 0) {
                    break;
                }

                $rowQty = round((float) $row->qty, 3);

                if ($rowQty <= 0) {
                    continue;
                }

                $take = min($remaining, $rowQty);
                $newQty = round($rowQty - $take, 3);

                DB::table('product_stocks')
                    ->where('id', $row->id)
                    ->update(['qty' => $newQty]);

                StockMovement::create([
                    'movement_date' => now(),
                    'material_id' => null,
                    'product_id' => $productId,
                    'from_warehouse_id' => $row->warehouse_id,
                    'type' => 'out',
                    'qty' => $take,
                    'reference_type' => 'DO',
                    'reference_id' => $locked->id,
                    'notes' => "Pengiriman Penjualan #{$locked->delivery_number}",
                    'created_by' => auth()->id() ?? $locked->created_by,
                ]);

                $remaining = round($remaining - $take, 3);
            }
        }

        $locked->stock_deducted_at = now();
        $locked->save();
        $delivery->stock_deducted_at = $locked->stock_deducted_at;

        return true;
    }

    public function restoreForDelivery(Delivery $delivery): bool
    {
        $locked = Delivery::query()->lockForUpdate()->findOrFail($delivery->id);

        if ($locked->stock_deducted_at === null || ! $this->isIntegrated()) {
            return false;
        }

        $movements = StockMovement::query()
            ->where('reference_type', 'DO')
            ->where('reference_id', $locked->id)
            ->where('type', 'out')
            ->whereNotNull('product_id')
            ->get();

        foreach ($movements as $mov) {
            $qty = round((float) $mov->qty, 3);

            $stockRow = DB::table('product_stocks')
                ->where('product_id', $mov->product_id)
                ->where('warehouse_id', $mov->from_warehouse_id)
                ->lockForUpdate()
                ->first();

            if ($stockRow) {
                DB::table('product_stocks')
                    ->where('id', $stockRow->id)
                    ->update(['qty' => round((float) $stockRow->qty + $qty, 3)]);
            } elseif ($mov->from_warehouse_id !== null) {
                DB::table('product_stocks')->insert([
                    'product_id' => $mov->product_id,
                    'warehouse_id' => $mov->from_warehouse_id,
                    'qty' => $qty,
                ]);
            }

            StockMovement::create([
                'movement_date' => now(),
                'material_id' => null,
                'product_id' => $mov->product_id,
                'to_warehouse_id' => $mov->from_warehouse_id,
                'type' => 'in',
                'qty' => $qty,
                'reference_type' => 'DO_CANCEL',
                'reference_id' => $locked->id,
                'notes' => "Pembatalan Pengiriman #{$locked->delivery_number}",
                'created_by' => auth()->id() ?? $locked->created_by,
            ]);
        }

        $locked->stock_deducted_at = null;
        $locked->save();
        $delivery->stock_deducted_at = null;

        return true;
    }
}
