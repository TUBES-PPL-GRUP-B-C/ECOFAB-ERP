<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Models\User;
use App\Services\SalesReportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesReportAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_sales_report_service_calculates_module_and_customer_summaries_accurately(): void
    {
        $customerA = Customer::factory()->create(['code' => 'CUST-101', 'name' => 'PT Hijau A']);
        $customerB = Customer::factory()->create(['code' => 'CUST-102', 'name' => 'CV Bambu B']);

        $soConfirmedA = SalesOrder::factory()->confirmed()->create([
            'customer_id' => $customerA->id,
            'total_amount' => 3000000,
        ]);
        $soDraftA = SalesOrder::factory()->create([
            'customer_id' => $customerA->id,
            'status' => 'draft',
            'total_amount' => 1500000,
        ]);
        SalesOrder::factory()->cancelled()->create([
            'customer_id' => $customerA->id,
            'total_amount' => 9000000,
        ]);
        $soConfirmedB = SalesOrder::factory()->confirmed()->create([
            'customer_id' => $customerB->id,
            'total_amount' => 2000000,
        ]);

        $deliveryA = Delivery::factory()->delivered()->create(['sales_order_id' => $soConfirmedA->id]);
        $deliveryB = Delivery::factory()->shipped()->create(['sales_order_id' => $soConfirmedB->id]);

        Invoice::factory()->paid()->create([
            'sales_order_id' => $soConfirmedA->id,
            'delivery_id' => $deliveryA->id,
            'total_amount' => 3000000,
        ]);
        Invoice::factory()->create([
            'sales_order_id' => $soConfirmedB->id,
            'delivery_id' => $deliveryB->id,
            'payment_status' => 'unpaid',
            'total_amount' => 2000000,
        ]);

        $service = app(SalesReportService::class);
        $summary = $service->getSalesSummary();

        $this->assertSame(2, $summary['total_customers']);
        $this->assertSame(4, $summary['total_sales_orders']);
        $this->assertSame(2, $summary['confirmed_sales_orders']);
        $this->assertSame(1, $summary['draft_sales_orders']);
        $this->assertEquals(6500000.0, $summary['total_sales_value']);
        $this->assertSame(2, $summary['total_deliveries']);
        $this->assertSame(1, $summary['unpaid_invoices']);
        $this->assertEquals(3000000.0, $summary['paid_invoice_value']);
        $this->assertEquals(2000000.0, $summary['unpaid_invoice_value']);

        $customerSummary = $service->getCustomerSummary($customerA);
        $this->assertSame(3, $customerSummary['total_orders']);
        $this->assertSame(1, $customerSummary['confirmed_orders']);
        $this->assertEquals(4500000.0, $customerSummary['total_spent']);
        $this->assertSame(0, $customerSummary['unpaid_invoices']);

        $customerBSummary = $service->getCustomerSummary($customerB);
        $this->assertSame(1, $customerBSummary['unpaid_invoices']);
        $this->assertNotNull($soDraftA->id);
    }

    public function test_sales_order_index_and_csv_export_respect_filters_and_date_range(): void
    {
        $user = User::factory()->create();
        $user->assignRole('penjualan');
        $this->actingAs($user);

        $customerA = Customer::factory()->create(['name' => 'PT Mebel Sirkular']);
        $customerB = Customer::factory()->create(['name' => 'CV Rotan Alam']);

        $matchingSo = SalesOrder::factory()->confirmed()->create([
            'so_number' => 'SO-20261210-101',
            'customer_id' => $customerA->id,
            'order_date' => '2026-12-10',
            'total_amount' => 4200000,
        ]);
        $excludedSo = SalesOrder::factory()->create([
            'so_number' => 'SO-20261201-999',
            'customer_id' => $customerB->id,
            'order_date' => '2026-12-01',
            'status' => 'draft',
            'total_amount' => 1100000,
        ]);

        $filterQuery = [
            'status' => 'confirmed',
            'customer_id' => $customerA->id,
            'tanggal_dari' => '2026-12-08',
            'tanggal_sampai' => '2026-12-12',
        ];

        $this->get(route('penjualan.so.index', $filterQuery))
            ->assertOk()
            ->assertSee($matchingSo->so_number)
            ->assertDontSee($excludedSo->so_number);

        $response = $this->get(route('penjualan.so.export', $filterQuery));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Nomor SO', $csv);
        $this->assertStringContainsString($matchingSo->so_number, $csv);
        $this->assertStringNotContainsString($excludedSo->so_number, $csv);
    }

    public function test_delivery_index_and_csv_export_respect_filters_and_date_range(): void
    {
        $user = User::factory()->create();
        $user->assignRole('penjualan');
        $this->actingAs($user);

        $soA = SalesOrder::factory()->confirmed()->create(['so_number' => 'SO-20261211-001']);
        $soB = SalesOrder::factory()->confirmed()->create(['so_number' => 'SO-20261202-002']);

        $matchingDelivery = Delivery::factory()->delivered()->create([
            'delivery_number' => 'SJ-20261212-101',
            'sales_order_id' => $soA->id,
            'delivery_date' => '2026-12-12',
        ]);
        $matchingInvoice = Invoice::factory()->paid()->create([
            'invoice_number' => 'INV-20261212-101',
            'sales_order_id' => $soA->id,
            'delivery_id' => $matchingDelivery->id,
        ]);

        $excludedDelivery = Delivery::factory()->shipped()->create([
            'delivery_number' => 'SJ-20261202-999',
            'sales_order_id' => $soB->id,
            'delivery_date' => '2026-12-02',
        ]);
        Invoice::factory()->create([
            'invoice_number' => 'INV-20261202-999',
            'sales_order_id' => $soB->id,
            'delivery_id' => $excludedDelivery->id,
            'payment_status' => 'unpaid',
        ]);

        $filterQuery = [
            'status' => 'delivered',
            'payment_status' => 'paid',
            'tanggal_dari' => '2026-12-10',
            'tanggal_sampai' => '2026-12-15',
        ];

        $this->get(route('penjualan.pengiriman.index', $filterQuery))
            ->assertOk()
            ->assertSee($matchingDelivery->delivery_number)
            ->assertSee($matchingInvoice->invoice_number)
            ->assertDontSee($excludedDelivery->delivery_number);

        $response = $this->get(route('penjualan.pengiriman.export', $filterQuery));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('No. Surat Jalan', $csv);
        $this->assertStringContainsString($matchingDelivery->delivery_number, $csv);
        $this->assertStringContainsString($matchingInvoice->invoice_number, $csv);
        $this->assertStringNotContainsString($excludedDelivery->delivery_number, $csv);
    }

    public function test_export_routes_enforce_authentication_and_penjualan_view_permission(): void
    {
        $this->get(route('penjualan.so.export'))->assertRedirect('/login');
        $this->get(route('penjualan.pengiriman.export'))->assertRedirect('/login');

        $hrUser = User::factory()->create();
        $hrUser->assignRole('hr');
        $this->actingAs($hrUser);

        $this->get(route('penjualan.so.export'))->assertForbidden();
        $this->get(route('penjualan.pengiriman.export'))->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('penjualan.view');
        $this->actingAs($viewer);

        $this->get(route('penjualan.so.export'))->assertOk();
        $this->get(route('penjualan.pengiriman.export'))->assertOk();
    }

    public function test_customer_show_displays_summary_and_customer_csv_export_respects_search_and_rbac(): void
    {
        $this->get(route('penjualan.customer.export'))->assertRedirect('/login');

        $hrUser = User::factory()->create();
        $hrUser->assignRole('hr');
        $this->actingAs($hrUser)
            ->get(route('penjualan.customer.export'))
            ->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('penjualan.view');
        $this->actingAs($viewer)
            ->get(route('penjualan.customer.export'))
            ->assertOk();

        $salesUser = User::factory()->create();
        $salesUser->assignRole('penjualan');
        $this->actingAs($salesUser);

        $customerA = Customer::factory()->create([
            'code' => 'CUST-201',
            'name' => 'PT Eco Furnitur Sejahtera',
        ]);
        $customerB = Customer::factory()->create([
            'code' => 'CUST-202',
            'name' => 'CV Sirkular Mandiri',
        ]);

        SalesOrder::factory()->confirmed()->create([
            'customer_id' => $customerA->id,
            'total_amount' => 3000000,
        ]);
        SalesOrder::factory()->cancelled()->create([
            'customer_id' => $customerA->id,
            'total_amount' => 5000000,
        ]);

        $this->get(route('penjualan.customer.show', $customerA))
            ->assertOk()
            ->assertSee('Total Belanja Aktif')
            ->assertSee('3.000.000');

        $response = $this->get(route('penjualan.customer.export', ['cari' => 'CUST-201']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Kode Customer', $csv);
        $this->assertStringContainsString($customerA->code, $csv);
        $this->assertStringContainsString('3000000', $csv);
        $this->assertStringNotContainsString($customerB->code, $csv);
    }
}
