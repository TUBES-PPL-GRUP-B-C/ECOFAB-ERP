<?php

namespace Tests\Unit;

use App\Contracts\WorkOrderReadinessChecker;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\CarbonCalculatorService;
use App\Services\WasteRecordService;
use App\Services\WorkOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class WorkOrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private WorkOrderService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WorkOrderService(
            $this->app->make(WorkOrderReadinessChecker::class),
            new CarbonCalculatorService(),
            $this->app->make(WasteRecordService::class),
        );
    }

    public function test_create_initializes_draft_work_order_with_creator(): void
    {
        $creator = User::factory()->create();

        $workOrder = $this->service->create([
            'wo_number' => 'WO-UNIT-001',
            'product_name' => 'Kain Organik',
            'target_quantity' => 50,
        ], $creator);

        $this->assertSame('draft', $workOrder->status);
        $this->assertSame($creator->id, $workOrder->created_by);
        $this->assertDatabaseHas('work_orders', [
            'id' => $workOrder->id,
            'wo_number' => 'WO-UNIT-001',
            'status' => 'draft',
        ]);
    }

    public function test_update_and_delete_reject_non_draft_work_order(): void
    {
        $creator = User::factory()->create();
        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-UNIT-002',
            'product_name' => 'Tas Kanvas',
            'target_quantity' => 20,
            'status' => 'in_progress',
            'created_by' => $creator->id,
        ]);

        try {
            $this->service->update($workOrder, ['product_name' => 'Ubah']);
            $this->fail('Expected HttpException 409 for update on non-draft WO.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }

        try {
            $this->service->delete($workOrder);
            $this->fail('Expected HttpException 409 for delete on non-draft WO.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }

    public function test_start_updates_status_to_in_progress_when_readiness_passes(): void
    {
        $readiness = new class () implements WorkOrderReadinessChecker {
            public function assertCanStart(WorkOrder $workOrder): void
            {
                // Ready to start.
            }
        };

        $service = new WorkOrderService(
            $readiness,
            new CarbonCalculatorService(),
            $this->app->make(WasteRecordService::class),
        );

        $creator = User::factory()->create();
        $workOrder = $service->create([
            'wo_number' => 'WO-UNIT-003',
            'product_name' => 'Jaket Denim Daur Ulang',
            'target_quantity' => 15,
        ], $creator);

        $started = $service->start($workOrder);

        $this->assertSame('in_progress', $started->status);
        $this->assertNotNull($started->start_date);
    }

    public function test_finish_calculates_actual_emission_from_materials_and_machines(): void
    {
        $creator = User::factory()->create();
        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-UNIT-004',
            'product_name' => 'Serat Bambu',
            'target_quantity' => 10,
            'status' => 'in_progress',
            'created_by' => $creator->id,
        ]);

        $finished = $this->service->finish($workOrder, [
            'actual_quantity' => 10,
            'materials' => [
                ['quantity' => 5, 'factor' => 0.4, 'cost' => 10000],
            ],
            'machines' => [
                ['hours' => 2, 'power_kwh' => 1.5, 'factor' => 0.8, 'cost' => 15000],
            ],
        ]);

        // (5 * 0.4) + (2 * 1.5 * 0.8) = 2.0 + 2.4 = 4.4000
        $this->assertSame('completed', $finished->status);
        $this->assertSame('4.4000', $finished->actual_emission);
        $this->assertCount(0, $finished->wasteRecords);
    }

    public function test_finish_creates_waste_record_when_waste_data_is_provided(): void
    {
        $creator = User::factory()->create();
        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-UNIT-005',
            'product_name' => 'Kaos Katun Organik',
            'target_quantity' => 25,
            'status' => 'in_progress',
            'created_by' => $creator->id,
        ]);

        $finished = $this->service->finish($workOrder, [
            'actual_quantity' => 24,
            'actual_emission' => 8.5,
            'waste_type' => 'Perca Katun',
            'waste_weight_kg' => 1.75,
            'waste_condition' => 'Kering',
        ]);

        $this->assertSame('completed', $finished->status);
        $this->assertCount(1, $finished->wasteRecords);
        $this->assertSame('Perca Katun', $finished->wasteRecords->first()->waste_type);
        $this->assertSame('Kering', $finished->wasteRecords->first()->condition);
    }
}
