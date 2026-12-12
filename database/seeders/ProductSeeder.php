<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'sku' => 'PRD-KRS-ROTAN',
                'name' => 'Kursi Rotan Ramah Lingkungan',
                'category' => 'Furnitur',
                'unit' => 'pcs',
                'selling_price' => 850000,
                'description' => 'Kursi rotan alam dengan rangka kayu jati FSC dan lem berbasis air.',
            ],
            [
                'sku' => 'PRD-MJA-JATI',
                'name' => 'Meja Kopi Jati FSC',
                'category' => 'Furnitur',
                'unit' => 'pcs',
                'selling_price' => 1250000,
                'description' => 'Meja kopi dari kayu jati bersertifikat FSC.',
            ],
            [
                'sku' => 'PRD-RAK-BAMBU',
                'name' => 'Rak Buku Bambu Laminasi',
                'category' => 'Furnitur',
                'unit' => 'pcs',
                'selling_price' => 650000,
                'description' => 'Rak buku tiga susun dari bambu laminasi.',
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['sku' => $product['sku']], $product);
        }
    }
}
