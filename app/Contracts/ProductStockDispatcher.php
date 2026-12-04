<?php

namespace App\Contracts;

use App\Models\Delivery;

interface ProductStockDispatcher
{
    public function isIntegrated(): bool;

    /**
     * Memotong stok produk jadi ketika pengiriman memasuki status kirim/terkirim.
     * Harus idempoten (mengembalikan false jika sudah pernah dipotong atau belum terintegrasi).
     */
    public function deductForDelivery(Delivery $delivery): bool;

    /**
     * Mengembalikan stok produk jadi ketika pengiriman yang sudah memotong stok dibatalkan.
     */
    public function restoreForDelivery(Delivery $delivery): bool;
}
