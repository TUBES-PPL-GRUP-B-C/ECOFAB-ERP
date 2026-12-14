<?php

namespace Tests\Feature;

use App\Models\GreenBom;
use App\Models\Product;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_product_list_can_be_searched_and_filtered_by_category(): void
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        Product::create(['sku' => 'PRD-KRS', 'name' => 'Kursi Rotan', 'category' => 'Furnitur', 'unit' => 'pcs', 'selling_price' => 850000]);
        Product::create(['sku' => 'PRD-TAS', 'name' => 'Tas Daur Ulang', 'category' => 'Aksesori', 'unit' => 'pcs', 'selling_price' => 1250000]);

        $this->actingAs($user)->get('/produksi/produk?cari=rotan')
            ->assertOk()
            ->assertSee('Kursi Rotan')
            ->assertDontSee('Tas Daur Ulang');

        $this->actingAs($user)->get('/produksi/produk?cari=PRD-TAS')
            ->assertOk()
            ->assertSee('Tas Daur Ulang')
            ->assertDontSee('Kursi Rotan');

        $this->actingAs($user)->get('/produksi/produk?category=Aksesori')
            ->assertOk()
            ->assertSee('Tas Daur Ulang')
            ->assertSee('Rp 1.250.000')
            ->assertDontSee('Kursi Rotan');
    }

    public function test_product_list_offers_existing_categories_as_filter_options(): void
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        Product::create(['sku' => 'PRD-A', 'name' => 'Kursi', 'category' => 'Furnitur', 'unit' => 'pcs', 'selling_price' => 0]);
        Product::create(['sku' => 'PRD-B', 'name' => 'Meja', 'category' => 'Furnitur', 'unit' => 'pcs', 'selling_price' => 0]);
        Product::create(['sku' => 'PRD-C', 'name' => 'Tas', 'category' => 'Aksesori', 'unit' => 'pcs', 'selling_price' => 0]);
        Product::create(['sku' => 'PRD-D', 'name' => 'Tanpa Kategori', 'unit' => 'pcs', 'selling_price' => 0]);

        $this->actingAs($user)->get('/produksi/produk?category=Aksesori')
            ->assertOk()
            ->assertSee('Semua Kategori')
            ->assertSeeInOrder(['<option value="Aksesori" selected', '<option value="Furnitur"'], false)
            ->assertViewHas('categories', fn ($categories) => $categories->all() === ['Aksesori', 'Furnitur']);
    }

    public function test_guest_and_unauthorized_roles_cannot_manage_products(): void
    {
        $product = Product::create(['sku' => 'PRD-AUTH', 'name' => 'Rak Bambu', 'unit' => 'pcs', 'selling_price' => 0]);

        $this->get('/produksi/produk')->assertRedirect('/login');

        $user = User::factory()->create();
        $user->assignRole('penjualan');

        $this->actingAs($user)->get('/produksi/produk')->assertForbidden();
        $this->actingAs($user)->post('/produksi/produk', ['sku' => 'PRD-X', 'name' => 'X', 'unit' => 'pcs'])->assertForbidden();
        $this->actingAs($user)->delete("/produksi/produk/{$product->id}")->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_crud_and_photo_upload(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $user->assignRole('produksi');

        // Index & Create
        $this->actingAs($user)->get('/produksi/produk')->assertStatus(200);
        $this->actingAs($user)->get('/produksi/produk/create')->assertStatus(200);

        // Store
        $file = UploadedFile::fake()->image('kemeja.jpg');
        $postRes = $this->actingAs($user)->post('/produksi/produk', [
            'sku'           => 'PRD-LNN-01',
            'name'          => 'Kemeja Linen Daur Ulang',
            'category'      => 'Pakaian Pria',
            'unit'          => 'pcs',
            'selling_price' => 175000,
            'description'   => '100% serat alami',
            'photo'         => $file,
        ]);
        $postRes->assertRedirect('/produksi/produk');
        $this->assertDatabaseHas('products', ['sku' => 'PRD-LNN-01', 'selling_price' => 175000]);

        $product = Product::where('sku', 'PRD-LNN-01')->first();
        $this->assertNotNull($product->photo);
        Storage::disk('public')->assertExists($product->photo);

        // Show & Edit
        $this->actingAs($user)->get("/produksi/produk/{$product->id}")->assertStatus(200);
        $this->actingAs($user)->get("/produksi/produk/{$product->id}/edit")->assertStatus(200);

        // Update
        $putRes = $this->actingAs($user)->put("/produksi/produk/{$product->id}", [
            'sku'           => 'PRD-LNN-01',
            'name'          => 'Kemeja Linen Daur Ulang Rev',
            'category'      => 'Pakaian Pria',
            'unit'          => 'pcs',
            'selling_price' => 195000,
        ]);
        $putRes->assertRedirect('/produksi/produk');
        $this->assertDatabaseHas('products', ['name' => 'Kemeja Linen Daur Ulang Rev', 'selling_price' => 195000]);

        // Destroy
        $photoPath = $product->photo;
        $delRes = $this->actingAs($user)->delete("/produksi/produk/{$product->id}");
        $delRes->assertRedirect('/produksi/produk');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($photoPath);
    }

    public function test_invalid_product_input_and_non_image_photo_are_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->produksiUser())->post('/produksi/produk', [
            'sku' => '',
            'name' => '',
            'unit' => 'pcs',
            'selling_price' => -1,
            'photo' => UploadedFile::fake()->create('katalog.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['sku', 'name', 'selling_price', 'photo']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_with_green_bom_cannot_be_deleted(): void
    {
        $product = $this->product();
        GreenBom::create(['product_id' => $product->id, 'version' => 'v1', 'output_qty' => 1]);

        $this->actingAs($this->produksiUser())
            ->delete("/produksi/produk/{$product->id}")
            ->assertRedirect('/produksi/produk')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_used_by_work_order_cannot_be_deleted(): void
    {
        $product = $this->product();
        WorkOrder::forceCreate([
            'wo_number' => 'WO-UJI-001',
            'product_name' => $product->name,
            'product_id' => $product->id,
            'target_quantity' => 10,
        ]);

        $this->actingAs($this->produksiUser())
            ->delete("/produksi/produk/{$product->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    private function product(): Product
    {
        return Product::create(['sku' => 'PRD-DEL', 'name' => 'Produk uji', 'unit' => 'pcs', 'selling_price' => 0]);
    }

    private function produksiUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        return $user;
    }
}
