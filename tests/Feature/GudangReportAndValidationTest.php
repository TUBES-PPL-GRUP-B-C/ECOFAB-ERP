<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\Material;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Services\WarehouseReportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GudangReportAndValidationTest extends TestCase
{
    use RefreshDatabase;

    protected User $gudangUser;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->gudangUser = User::factory()->create();
        $this->gudangUser->assignRole('gudang');
    }

    public function test_form_request_validation_messages_in_indonesian(): void
    {
        $this->actingAs($this->gudangUser)
            ->post(route('gudang.gudang.store'), [])
            ->assertSessionHasErrors(['code', 'name', 'status']);

        $this->actingAs($this->gudangUser)
            ->post(route('gudang.material.store'), [])
            ->assertSessionHasErrors(['sku', 'name', 'category', 'unit', 'min_stock', 'unit_cost']);

        $this->actingAs($this->gudangUser)
            ->post(route('gudang.grn.store'), [])
            ->assertSessionHasErrors(['grn_number', 'warehouse_id', 'received_date', 'items']);
    }

    public function test_csv_exports_for_materials_and_stock_movements(): void
    {
        $wh = Warehouse::factory()->create(['code' => 'GDG-CSV-01', 'name' => 'Gudang CSV']);
        $mat = Material::factory()->create(['sku' => 'MAT-CSV-01', 'name' => 'Rotan Ekspor', 'unit_cost' => 50000]);

        app(StockService::class)->addStock($mat->id, $wh->id, 30.0, 'INITIAL');

        $matResponse = $this->actingAs($this->gudangUser)->get(route('gudang.material.export'));
        $matResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $matResponse->headers->get('content-type'));
        $this->assertStringContainsString('MAT-CSV-01', $matResponse->streamedContent());

        $movResponse = $this->actingAs($this->gudangUser)->get(route('gudang.mutasi.export'));
        $movResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $movResponse->headers->get('content-type'));
        $this->assertStringContainsString('INITIAL', $movResponse->streamedContent());
    }

    public function test_grn_print_page_and_warehouse_report_service(): void
    {
        $wh = Warehouse::factory()->create(['code' => 'GDG-PRT-01', 'capacity' => 200]);
        $mat = Material::factory()->create(['sku' => 'MAT-PRT-01', 'unit_cost' => 40000]);

        $this->actingAs($this->gudangUser)->post(route('gudang.grn.store'), [
            'grn_number'    => 'GRN-PRINT-001',
            'warehouse_id'  => $wh->id,
            'received_date' => date('Y-m-d'),
            'items'         => [
                ['material_id' => $mat->id, 'qty_received' => 50.0],
            ],
        ])->assertRedirect(route('gudang.grn.index'));

        $grn = GoodsReceipt::where('grn_number', 'GRN-PRINT-001')->firstOrFail();

        $this->actingAs($this->gudangUser)
            ->get(route('gudang.grn.print', $grn->id))
            ->assertOk()
            ->assertSee('GRN-PRINT-001')
            ->assertSee('MAT-PRT-01');

        $reportService = app(WarehouseReportService::class);
        $summary = $reportService->getWarehouseSummary($wh);
        $this->assertEquals(1, $summary['total_items']);
        $this->assertEquals(50.0, $summary['total_qty']);
        $this->assertEquals(2000000.0, $summary['total_value']);
        $this->assertEquals(25.0, $summary['utilization_percent']);

        $valuation = $reportService->getMaterialValuation($mat);
        $this->assertEquals(50.0, $valuation['total_stock']);
        $this->assertEquals(2000000.0, $valuation['total_value']);
    }
}
