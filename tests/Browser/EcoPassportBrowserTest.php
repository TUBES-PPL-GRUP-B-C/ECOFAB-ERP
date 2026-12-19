<?php

namespace Tests\Browser;

use App\Models\EcoPassport;
use App\Models\WorkOrder;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class EcoPassportBrowserTest extends DuskTestCase
{
    public function test_production_staff_can_create_publish_and_withdraw_a_passport(): void
    {
        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-DUSK-PASSPORT',
            'product_name' => 'Produk Uji Browser',
            'target_quantity' => '10.00',
            'status' => 'completed',
        ]);

        $staff = $this->userWithRole('produksi');

        $this->browse(function (Browser $browser) use ($workOrder, $staff): void {
            $browser->loginAs($staff)
                ->visitRoute('passport.index')
                ->select('work_order_id', (string) $workOrder->id)
                ->press('Simpan draft')
                ->waitForText('Draft Eco-Passport berhasil dibuat.');

            $passport = EcoPassport::where('work_order_id', $workOrder->id)->sole();
            $this->assertSame('draft', $passport->publication_status);

            $browser->assertSeeIn('tbody', $passport->unique_code)
                ->press('Terbitkan')
                ->waitForText('Status Eco-Passport diubah menjadi Terbit.')
                ->assertSeeIn('tbody', 'Terbit');
            $this->assertSame('published', $passport->refresh()->publication_status);

            $browser->press('Tarik')
                ->waitForText('Eco-Passport berhasil ditarik.')
                ->assertSeeIn('tbody', 'Ditarik');
            $this->assertSame('withdrawn', $passport->refresh()->publication_status);
        });
    }
}
