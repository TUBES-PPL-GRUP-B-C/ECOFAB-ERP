<?php

namespace Tests\Browser;

use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PurchaseOrderBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_master_detail_po_crud_submission_by_staff_and_approval_by_admin(): void
    {
        $supplier = Supplier::create([
            'code' => 'SUP-PO-DUSK',
            'name' => 'CV Kayu Lestari Dusk',
            'city' => 'Jepara',
            'province' => 'Jawa Tengah',
            'country' => 'Indonesia',
            'status' => 'active',
        ]);

        $wood = Material::create([
            'sku' => 'MAT-DUSK-01',
            'name' => 'Kayu Jati FSC Dusk',
            'category' => 'Kayu',
            'unit' => 'kg',
            'min_stock' => 20,
            'unit_cost' => 50000,
        ]);

        $rattan = Material::create([
            'sku' => 'MAT-DUSK-02',
            'name' => 'Rotan Alam Dusk',
            'category' => 'Rotan',
            'unit' => 'kg',
            'min_stock' => 30,
            'unit_cost' => 25000,
        ]);

        $this->browse(function (Browser $staff, Browser $admin) use ($supplier, $wood, $rattan) {
            // 1. Staf Pembelian membuat, mengubah, dan mengajukan Purchase Order master-detail
            $this->loginViaForm($staff, 'pembelian@ecofab.local');

            $staff->visit('/pembelian/po')
                ->waitForText('Purchase Order / PO (FR-07)')
                ->clickLink('Buat Purchase Order')
                ->waitForLocation('/pembelian/po/create')
                ->waitFor('input[name="po_number"]')
                ->clear('po_number')
                ->type('po_number', 'PO-DUSK-001')
                ->select('supplier_id', (string) $supplier->id)
                ->type('notes', 'Pengadaan bahan baku pengujian Dusk.');

            $this->setInputValue($staff, '#order_date', '2026-11-18');

            $staff->select('items[0][material_id]', (string) $wood->id)
                ->clear('items[0][qty]')
                ->type('items[0][qty]', '10')
                ->clear('items[0][unit_price]')
                ->type('items[0][unit_price]', '50000')
                ->press('+ Tambah Item')
                ->waitFor('select[name="items[1][material_id]"]')
                ->select('items[1][material_id]', (string) $rattan->id)
                ->clear('items[1][qty]')
                ->type('items[1][qty]', '4')
                ->clear('items[1][unit_price]')
                ->type('items[1][unit_price]', '25000')
                ->assertSeeIn('#po-total', 'Rp 600.000')
                ->press('Simpan Purchase Order')
                ->waitForText('Purchase Order PO-DUSK-001 berhasil dibuat.');

            $po = PurchaseOrder::where('po_number', 'PO-DUSK-001')->firstOrFail();

            $staff->assertPathIs("/pembelian/po/{$po->id}")
                ->assertSee('Kayu Jati FSC Dusk')
                ->assertSee('Rotan Alam Dusk')
                ->assertSee('Rp 600.000')
                ->assertSee('Draft')
                ->clickLink('Ubah Purchase Order')
                ->waitForLocation("/pembelian/po/{$po->id}/edit")
                ->waitFor('input[name="items[0][qty]"]')
                ->clear('items[0][qty]')
                ->type('items[0][qty]', '12')
                ->assertSeeIn('#po-total', 'Rp 700.000')
                ->press('Simpan Perubahan')
                ->waitForLocation("/pembelian/po/{$po->id}")
                ->waitForText('Purchase Order PO-DUSK-001 berhasil diperbarui.')
                ->assertSee('Rp 700.000')
                ->assertDontSee('Setujui PO')
                ->press('Ajukan PO')
                ->acceptDialog()
                ->waitForText('Purchase Order PO-DUSK-001 berhasil diajukan untuk persetujuan Admin.')
                ->assertSee('Diajukan')
                ->assertDontSee('Ubah Purchase Order');

            // 2. Admin menyetujui PO yang berstatus Diajukan (permission: po.approve)
            $this->loginViaForm($admin, 'admin@ecofab.local');

            $admin->visit("/pembelian/po/{$po->id}")
                ->waitForText('Keputusan Persetujuan Purchase Order (Admin)')
                ->assertSee('PO-DUSK-001')
                ->assertSee('Diajukan')
                ->type('approval_notes', 'Disetujui pada pengujian Laravel Dusk.')
                ->press('Setujui Purchase Order')
                ->acceptDialog()
                ->waitForText('Purchase Order PO-DUSK-001 berhasil disetujui.')
                ->assertSee('Disetujui')
                ->assertSee('Disetujui pada pengujian Laravel Dusk.')
                ->assertDontSee('Setujui Purchase Order');

            // 3. Staf Pembelian membuat dan menghapus PO Draft via modal konfirmasi
            $draftToDelete = PurchaseOrder::create([
                'po_number' => 'PO-DUSK-DEL',
                'supplier_id' => $supplier->id,
                'order_date' => '2026-11-19',
                'status' => PurchaseOrder::STATUS_DRAFT,
                'total_amount' => 100000,
            ]);

            $staff->visit('/pembelian/po?cari=PO-DUSK-DEL')
                ->waitForText($draftToDelete->po_number);

            $this->confirmDeleteModal($staff);

            $staff->waitForLocation('/pembelian/po')
                ->waitForText('Purchase Order PO-DUSK-DEL berhasil dihapus.')
                ->assertDontSeeIn('table', 'PO-DUSK-DEL');
        });

        $this->assertDatabaseMissing('purchase_orders', ['po_number' => 'PO-DUSK-DEL']);
    }
}
