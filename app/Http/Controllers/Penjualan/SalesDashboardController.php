<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\SalesOrder;
use App\Services\SalesReportService;
use Illuminate\View\View;

class SalesDashboardController extends Controller
{
    public function __construct(private readonly SalesReportService $reportService)
    {
    }

    public function __invoke(): View
    {
        $summary = $this->reportService->getSalesSummary();
        $recentSalesOrders = SalesOrder::with('customer')
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('penjualan.index', [
            'totalCustomers' => $summary['total_customers'],
            'totalSalesOrders' => $summary['total_sales_orders'],
            'confirmedSalesOrders' => $summary['confirmed_sales_orders'],
            'totalSalesValue' => $summary['total_sales_value'],
            'totalDeliveries' => $summary['total_deliveries'],
            'unpaidInvoices' => $summary['unpaid_invoices'],
            'paidInvoiceValue' => $summary['paid_invoice_value'],
            'unpaidInvoiceValue' => $summary['unpaid_invoice_value'],
            'recentSalesOrders' => $recentSalesOrders,
        ]);
    }
}
