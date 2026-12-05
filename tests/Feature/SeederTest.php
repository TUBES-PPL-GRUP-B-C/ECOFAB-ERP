<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\AttendanceSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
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
}
