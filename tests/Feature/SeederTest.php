<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Customer;
use App\Models\Department;
use App\Models\EmissionFactor;
use App\Models\Employee;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\AttendanceSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EmissionFactorSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\GreenBomSeeder;
use Database\Seeders\MachineSeeder;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\PurchaseOrderSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SupplierSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\WarehouseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    public function test_hr_seeders_populate_realistic_linked_master_and_attendance_data(): void
    {
        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            DepartmentSeeder::class,
            EmployeeSeeder::class,
            AttendanceSeeder::class,
        ]);

        $this->assertSame(6, Department::count());
        $this->assertSame(8, Employee::count());
        $this->assertSame(40, Attendance::count());

        $hrUser = User::where('email', 'hr@ecofab.local')->firstOrFail();
        $hrEmployee = Employee::where('employee_code', 'EMP-2026-002')->firstOrFail();
        $this->assertSame($hrUser->id, $hrEmployee->user_id);
        $this->assertSame('DEP-HR', $hrEmployee->department->code);

        $operator = Employee::where('employee_code', 'EMP-2026-007')->firstOrFail();
        $this->assertNull($operator->user_id);
        $this->assertSame('DEP-PRD', $operator->department->code);

        foreach (Attendance::STATUSES as $status) {
            $this->assertTrue(
                Attendance::where('status', $status)->exists(),
                "Expected seeded attendance data to include status '{$status}'."
            );
        }

        $currentMonth = now()->format('Y-m');
        $this->actingAs($hrUser)
            ->get("/hr/absensi?bulan={$currentMonth}")
            ->assertOk()
            ->assertSee('Siti Rahmawati')
            ->assertSee('Rangga Pratama');
    }

    public function test_hr_seeders_are_idempotent_when_executed_twice(): void
    {
        $seeders = [
            RolePermissionSeeder::class,
            UserSeeder::class,
            DepartmentSeeder::class,
            EmployeeSeeder::class,
            AttendanceSeeder::class,
        ];

        $this->seed($seeders);
        $this->seed($seeders);

        $this->assertSame(6, Department::count());
        $this->assertSame(8, Employee::count());
        $this->assertSame(40, Attendance::count());
    }

    public function test_hr_seeders_succeed_gracefully_without_user_seeder(): void
    {
        $this->seed([
            DepartmentSeeder::class,
            EmployeeSeeder::class,
            AttendanceSeeder::class,
        ]);

        $this->assertSame(6, Department::count());
        $this->assertSame(8, Employee::count());
        $this->assertSame(40, Attendance::count());
        $this->assertSame(0, Employee::whereNotNull('user_id')->count());
    }

    public function test_procurement_seeders_populate_suppliers_with_origin_location_and_purchase_orders(): void
    {
        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            EmissionFactorSeeder::class,
            WarehouseSeeder::class,
            MaterialSeeder::class,
            SupplierSeeder::class,
            PurchaseOrderSeeder::class,
        ]);

        $this->assertSame(5, Supplier::count());
        $this->assertSame(4, PurchaseOrder::count());
        $this->assertSame(6, PurchaseOrderItem::count());

        $cirebonSupplier = Supplier::where('code', 'SUP-CRB-001')->firstOrFail();
        $this->assertSame('Cirebon, Jawa Barat, Indonesia', $cirebonSupplier->origin_location);

        $approvedPo = PurchaseOrder::where('po_number', 'PO-202611-001')->firstOrFail();
        $submittedPo = PurchaseOrder::where('po_number', 'PO-202611-002')->firstOrFail();
        $draftPo = PurchaseOrder::where('po_number', 'PO-202611-003')->firstOrFail();
        $rejectedPo = PurchaseOrder::where('po_number', 'PO-202611-004')->firstOrFail();

        $this->assertSame(PurchaseOrder::STATUS_APPROVED, $approvedPo->status);
        $this->assertSame('8100000.00', $approvedPo->total_amount);
        $this->assertNotNull($approvedPo->approved_by);

        $this->assertSame(PurchaseOrder::STATUS_SUBMITTED, $submittedPo->status);
        $this->assertSame('5400000.00', $submittedPo->total_amount);

        $this->assertSame(PurchaseOrder::STATUS_DRAFT, $draftPo->status);
        $this->assertSame('3400000.00', $draftPo->total_amount);

        $this->assertSame(PurchaseOrder::STATUS_REJECTED, $rejectedPo->status);
        $this->assertSame('3800000.00', $rejectedPo->total_amount);

        $pembelianUser = User::where('email', 'pembelian@ecofab.local')->firstOrFail();
        $this->actingAs($pembelianUser)
            ->get('/pembelian/supplier')
            ->assertOk()
            ->assertSee('CV Rotan Lestari Cirebon')
            ->assertSee('Cirebon, Jawa Barat, Indonesia');

        $this->get('/pembelian/po')
            ->assertOk()
            ->assertSee('PO-202611-001')
            ->assertSee('PO-202611-002')
            ->assertSee('PO-202611-003');
    }

    public function test_database_seeder_runs_end_to_end_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, User::count());
        $this->assertSame(6, Department::count());
        $this->assertSame(8, Employee::count());
        $this->assertSame(40, Attendance::count());
        $this->assertSame(6, EmissionFactor::count());
        $this->assertSame(3, Warehouse::count());
        $this->assertSame(5, Material::count());
        $this->assertSame(5, Supplier::count());
        $this->assertSame(4, PurchaseOrder::count());
        $this->assertSame(6, PurchaseOrderItem::count());
        $this->assertSame(5, Customer::count());
        $this->assertSame(3, Product::count());
        $this->assertSame(3, Machine::count());
        $this->assertSame(4, GreenBom::count());
    }

    public function test_green_manufacturing_seeders_create_calculated_green_boms(): void
    {
        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            EmissionFactorSeeder::class,
            ProductSeeder::class,
            MachineSeeder::class,
            GreenBomSeeder::class,
        ]);

        $electricity = EmissionFactor::where('type', EmissionFactor::TYPE_ELECTRICITY)->firstOrFail();
        $this->assertSame('kg CO2e/kWh', $electricity->unit);
        $this->assertSame(3, Machine::where('emission_factor_id', $electricity->id)->count());

        $chair = Product::where('sku', 'PRD-KRS-ROTAN')->firstOrFail();
        $this->assertEqualsCanonicalizing(['v1.0', 'v1.1'], $chair->greenBoms()->pluck('version')->all());

        // Rotan 6×2.1 + Jati 8×0.45 + Lem 0.5×1.25 + Gergaji 2×3.5×0.87 + Amplas 1.5×0.75×0.87
        $bom = $chair->greenBoms()->where('version', 'v1.0')->firstOrFail();
        $this->assertEqualsWithDelta(23.8938, (float) $bom->total_emission, 0.0001);
        $this->assertEqualsWithDelta(855000, (float) $bom->total_cost, 0.01);
        $this->assertCount(3, $bom->materials);
        $this->assertCount(2, $bom->machines);

        $this->actingAs(User::where('email', 'produksi@ecofab.local')->firstOrFail())
            ->get('/produksi/bom/create')
            ->assertOk()
            ->assertSee('Kursi Rotan Ramah Lingkungan')
            ->assertSee('Meja Kopi Jati FSC')
            ->assertSee('Rak Buku Bambu Laminasi');
    }

    public function test_purchase_order_seeder_skips_gracefully_when_materials_are_absent(): void
    {
        $this->seed([
            SupplierSeeder::class,
            PurchaseOrderSeeder::class,
        ]);

        $this->assertSame(5, Supplier::count());
        $this->assertSame(0, PurchaseOrder::count());
    }
}
