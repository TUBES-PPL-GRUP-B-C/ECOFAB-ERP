<?php

namespace Tests\Browser;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGreenModule;
use Tests\DuskTestCase;

/** SCRUM-28 · FR-14 Kelola Produk Jadi */
class ProductTest extends DuskTestCase
{
    use InteractsWithGreenModule;

    public function test_staff_can_create_a_product_with_photo(): void
    {
        $staff = $this->userWithRole('produksi');
        $photo = UploadedFile::fake()->image('kursi.png', 80, 80);

        try {
            $this->browse(function (Browser $browser) use ($staff, $photo) {
                $browser->loginAs($staff)
                    ->visit('/produksi/produk')
                    ->assertSee('Belum ada produk')
                    ->clickLink('Tambah Produk')
                    ->waitForLocation('/produksi/produk/create')
                    ->type('sku', 'PRD-KRS-01')
                    ->type('name', 'Kursi Rotan Dusk')
                    ->type('category', 'Furnitur')
                    ->type('selling_price', '850000.50')
                    ->attach('photo', $photo->getPathname())
                    ->press('Simpan Produk')
                    ->waitForLocation('/produksi/produk')
                    ->assertSee('Produk berhasil ditambahkan.')
                    ->assertSee('PRD-KRS-01')
                    ->assertSee('Kursi Rotan Dusk');
            });

            $product = Product::where('sku', 'PRD-KRS-01')->firstOrFail();
            $this->assertEquals(850000.50, $product->selling_price);
            $this->assertNotNull($product->photo);
            Storage::disk('public')->assertExists($product->photo);
        } finally {
            // Server test menulis ke storage asli, jadi foto percobaan dibersihkan.
            Storage::disk('public')->delete(Product::whereNotNull('photo')->pluck('photo')->all());
        }
    }

    public function test_duplicate_sku_is_rejected_and_input_is_kept(): void
    {
        $staff = $this->userWithRole('produksi');
        $this->product();

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)
                ->visit('/produksi/produk/create')
                ->type('sku', 'PRD-01')
                ->type('name', 'Kursi Kembar')
                ->type('selling_price', '1000')
                ->press('Simpan Produk')
                ->waitForText('sudah terdaftar')
                ->assertInputValue('name', 'Kursi Kembar');
        });

        $this->assertDatabaseCount('products', 1);
    }

    public function test_staff_can_update_a_product(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();

        $this->browse(function (Browser $browser) use ($staff, $product) {
            $browser->loginAs($staff)
                ->visit("/produksi/produk/{$product->id}/edit")
                ->type('name', 'Kursi Rotan Premium')
                ->type('selling_price', '1250000')
                ->press('Perbarui Produk')
                ->waitForLocation('/produksi/produk')
                ->assertSee('Produk berhasil diperbarui.')
                ->assertSee('Kursi Rotan Premium')
                ->assertSee('Rp 1.250.000');
        });
    }

    public function test_list_can_be_searched_and_filtered_by_category(): void
    {
        $staff = $this->userWithRole('produksi');
        $this->product();
        $this->product(['sku' => 'PRD-02', 'name' => 'Tas Daur Ulang', 'category' => 'Aksesori']);

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)
                ->visit('/produksi/produk')
                ->select('category', 'Aksesori')
                ->press('Cari')
                ->waitForText('Reset')
                ->assertSee('Tas Daur Ulang')
                ->assertDontSee('Kursi Rotan')
                ->clickLink('Reset')
                ->waitForText('Kursi Rotan')
                ->type('cari', 'PRD-01')
                ->press('Cari')
                ->waitUntilMissingText('Tas Daur Ulang')
                ->assertSee('Kursi Rotan');
        });
    }

    public function test_unused_product_can_be_deleted(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)->visit('/produksi/produk');
            $this->confirmDelete($browser, 'produk Kursi Rotan');
            $browser->waitForText('Produk berhasil dihapus.');
        });

        $this->assertModelMissing($product);
    }

    public function test_product_with_green_bom_cannot_be_deleted(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();
        $this->greenBom($product, $this->materialFactor());

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)->visit('/produksi/produk');
            $this->confirmDelete($browser, 'produk Kursi Rotan');
            $browser->waitForText('masih memiliki Green BoM sehingga tidak dapat dihapus');
        });

        $this->assertModelExists($product);
    }
}
