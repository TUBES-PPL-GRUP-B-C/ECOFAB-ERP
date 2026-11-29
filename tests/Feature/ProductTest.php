<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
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
}
