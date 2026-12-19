<?php

namespace Tests\Browser;

use App\Models\WasteOrder;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class WasteOrderBrowserTest extends DuskTestCase
{
    use WasteFixtures;

    public function test_guest_can_submit_an_order_and_admin_can_approve_it(): void
    {
        $listing = $this->listing('Kayu order Dusk');

        $admin = $this->userWithRole('admin');

        $this->browse(function (Browser $browser) use ($listing, $admin): void {
            $browser->logout()
                ->visitRoute('public.bursa.order.create', ['listing' => $listing->id])
                ->type('buyer_name', 'Pembeli Uji Dusk')
                ->type('buyer_contact', 'buyer@example.test')
                ->type('requested_weight', '2')
                ->press('Kirim pesanan')
                ->waitForRoute('public.bursa.order.success')
                ->assertSee('Pesanan diterima');

            $order = WasteOrder::where('waste_listing_id', $listing->id)->sole();
            $this->assertSame('pending', $order->status);
            $this->assertSame('10.000', $listing->refresh()->available_weight);

            $browser->loginAs($admin)
                ->visitRoute('bursa.order.show', [$order->id])
                ->assertSee('Menunggu persetujuan')
                ->press('Setujui pesanan')
                ->waitForText('Disetujui');

            $this->assertSame('approved', $order->refresh()->status);
            $this->assertSame('8.000', $listing->refresh()->available_weight);
        });
    }
}
