<?php

namespace Tests\Browser;

use App\Models\WasteListing;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class WasteListingBrowserTest extends DuskTestCase
{
    use WasteFixtures;

    public function test_sales_staff_can_create_and_publish_a_listing(): void
    {
        $source = $this->wasteSource();
        $category = 'Kayu listing Dusk';

        $staff = $this->userWithRole('penjualan');

        $this->browse(function (Browser $browser) use ($source, $category, $staff): void {
            $browser->loginAs($staff)
                ->visitRoute('bursa.listing.create')
                ->select('waste_record_id', (string) $source->id)
                ->type('category', $category)
                ->type('price_per_kg', '1500')
                ->type('available_weight', '10')
                ->select('publication_status', 'published')
                ->press('Simpan listing')
                ->waitForRoute('bursa.listing.index')
                ->assertSee($category);

            $listing = WasteListing::where('waste_record_id', $source->id)->sole();
            $this->assertSame('published', $listing->status);
            $this->assertSame('10.000', $listing->available_weight);
        });
    }
}
