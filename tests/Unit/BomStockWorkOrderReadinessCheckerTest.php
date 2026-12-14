<?php

namespace Tests\Unit;

use App\Models\GreenBom;
use App\Models\GreenBomMaterial;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Services\BomStockWorkOrderReadinessChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BomStockWorkOrderReadinessCheckerTest extends TestCase
{
    use RefreshDatabase;

    private BomStockWorkOrderReadinessChecker $checker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checker = new BomStockWorkOrderReadinessChecker();
    }

    public function test_it_rejects_work_order_without_bom(): void
    {
        $workOrder = $this->makeWorkOrder();

        $this->expectException(ValidationException::class);
        $this->checker->assertCanStart($workOrder);
    }

    public function test_it_rejects_bom_without_materials(): void
    {
        $bom = $this->makeBom();
        $workOrder = $this->makeWorkOrder(['bom_id' => $bom->id, 'product_id' => $bom->product_id]);

        $this->expectException(ValidationException::class);
        $this->checker->assertCanStart($workOrder);
    }

    public function test_it_rejects_when_material_is_not_registered_in_warehouse(): void
    {
        $bom = $this->makeBom();
        GreenBomMaterial::create([
            'green_bom_id' => $bom->id,
            'material_name' => 'Serat Bambu Organik',
            'quantity' => 2,
            'unit' => 'kg',
        ]);

        $workOrder = $this->makeWorkOrder(['bom_id' => $bom->id, 'product_id' => $bom->product_id]);

        $this->expectException(ValidationException::class);
        $this->checker->assertCanStart($workOrder);
    }

    public function test_it_rejects_when_material_stock_is_insufficient_for_target_quantity(): void
    {
        $bom = $this->makeBom(outputQty: 2);
        GreenBomMaterial::create([
            'green_bom_id' => $bom->id,
            'material_name' => 'Benang Katun',
            'quantity' => 5,
            'unit' => 'kg',
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-CHK-01',
            'name' => 'Gudang Utama',
            'status' => 'active',
        ]);
        $material = Material::create([
            'sku' => 'MAT-CHK-01',
            'name' => 'Benang Katun',
            'category' => 'Benang',
            'unit' => 'kg',
            'min_stock' => 5,
        ]);
        MaterialStock::create([
            'material_id' => $material->id,
            'warehouse_id' => $warehouse->id,
            'qty' => 20,
        ]);

        // Target 10 / output 2 = scale 5; needs 5 * 5 = 25 kg, only 20 kg available.
        $workOrder = $this->makeWorkOrder([
            'bom_id' => $bom->id,
            'product_id' => $bom->product_id,
            'target_quantity' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $this->checker->assertCanStart($workOrder);
    }

    public function test_it_passes_when_combined_warehouse_stock_meets_bom_requirement(): void
    {
        $bom = $this->makeBom(outputQty: 2);
        GreenBomMaterial::create([
            'green_bom_id' => $bom->id,
            'material_name' => 'Benang Katun',
            'quantity' => 5,
            'unit' => 'kg',
        ]);

        $wh1 = Warehouse::create(['code' => 'WH-CHK-A', 'name' => 'Gudang A', 'status' => 'active']);
        $wh2 = Warehouse::create(['code' => 'WH-CHK-B', 'name' => 'Gudang B', 'status' => 'active']);
        $material = Material::create([
            'sku' => 'MAT-CHK-02',
            'name' => 'Benang Katun',
            'category' => 'Benang',
            'unit' => 'kg',
            'min_stock' => 5,
        ]);
        MaterialStock::create(['material_id' => $material->id, 'warehouse_id' => $wh1->id, 'qty' => 15]);
        MaterialStock::create(['material_id' => $material->id, 'warehouse_id' => $wh2->id, 'qty' => 10]);

        $workOrder = $this->makeWorkOrder([
            'bom_id' => $bom->id,
            'product_id' => $bom->product_id,
            'target_quantity' => 10,
        ]);

        $this->checker->assertCanStart($workOrder);
        $this->assertTrue(true);
    }

    private function makeBom(float $outputQty = 1): GreenBom
    {
        $product = Product::create([
            'sku' => 'PRD-CHK-' . uniqid(),
            'name' => 'Produk Uji BoM',
            'unit' => 'pcs',
            'selling_price' => 50000,
        ]);

        return GreenBom::create([
            'product_id' => $product->id,
            'version' => 'v1.0',
            'output_qty' => $outputQty,
        ]);
    }

    private function makeWorkOrder(array $overrides = []): WorkOrder
    {
        $user = User::factory()->create();

        return WorkOrder::create(array_merge([
            'wo_number' => 'WO-CHK-' . uniqid(),
            'product_name' => 'Produk Uji WO',
            'target_quantity' => 10,
            'status' => 'draft',
            'created_by' => $user->id,
        ], $overrides));
    }
}
