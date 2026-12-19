<?php

namespace Tests\Browser;

use App\Models\WasteListing;
use App\Models\WasteRecord;

trait WasteFixtures
{
    private function wasteSource(): WasteRecord
    {
        return WasteRecord::create([
            'waste_type' => 'Sisa kayu',
            'weight_kg' => '10.000',
            'condition' => 'Bagus',
            'status' => 'available',
        ]);
    }

    private function listing(string $category, string $status = 'published'): WasteListing
    {
        $listing = WasteListing::create([
            'waste_record_id' => $this->wasteSource()->id,
            'category' => $category,
            'price_per_kg' => '1500.00',
            'available_weight' => '10.000',
        ]);
        $listing->forceFill(['status' => $status])->save();

        return $listing;
    }
}
