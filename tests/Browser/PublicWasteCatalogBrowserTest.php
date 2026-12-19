<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PublicWasteCatalogBrowserTest extends DuskTestCase
{
    use WasteFixtures;

    public function test_guest_can_find_published_listing_and_open_its_details(): void
    {
        $published = $this->listing('Kayu katalog Dusk');
        $draft = $this->listing('Kayu draft Dusk', 'draft');
        $other = $this->listing('Logam katalog Dusk');

        $this->browse(function (Browser $browser) use ($published, $draft, $other): void {
            $browser->logout()
                ->visitRoute('public.bursa.index')
                ->assertSeeLink($published->category)
                ->assertSeeLink($other->category)
                ->assertDontSee($draft->category)
                ->type('cari', 'Kayu')
                ->press('Cari')
                ->assertQueryStringHas('cari', 'Kayu')
                ->assertDontSeeLink($other->category)
                ->clickLink($published->category)
                ->waitForRoute('public.bursa.show', [$published->id])
                ->assertSee($published->category)
                ->assertSeeLink('Pesan limbah ini');
        });
    }
}
