<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);

        $seeders = [
            DepartmentSeeder::class => ['departments'],
            EmployeeSeeder::class => ['departments', 'employees'],
            AttendanceSeeder::class => ['employees', 'attendances'],
            EmissionFactorSeeder::class => ['emission_factors'],
            WarehouseSeeder::class => ['warehouses'],
            MaterialSeeder::class => ['materials', 'warehouses', 'material_stocks', 'stock_movements'],
            SupplierSeeder::class => ['suppliers'],
            PurchaseOrderSeeder::class => ['suppliers', 'materials', 'purchase_orders', 'purchase_order_items'],
            CustomerSeeder::class => ['customers'],
            ProductSeeder::class => ['products'],
            SalesOrderSeeder::class => ['customers', 'sales_orders', 'sales_order_items'],
            DeliveryInvoiceSeeder::class => ['sales_orders', 'deliveries', 'invoices'],
            MachineSeeder::class => ['emission_factors', 'machines'],
            GreenBomSeeder::class => ['products', 'machines', 'emission_factors', 'green_boms', 'green_bom_materials', 'green_bom_machines'],
        ];

        foreach ($seeders as $seederClass => $requiredTables) {
            if (! class_exists($seederClass)) {
                continue;
            }

            if ($this->allTablesExist($requiredTables)) {
                $this->call($seederClass);
            }
        }
    }

    /**
     * @param array<int, string> $tables
     */
    private function allTablesExist(array $tables): bool
    {
        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }
}
