<?php

namespace App\Http\Controllers;

use App\Models\GreenBom;
use App\Models\Material;
use App\Models\Product;
use App\Models\WasteListing;
use App\Models\WasteOrder;
use App\Models\WasteRecord;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard ringkasan eksekutif manufaktur sirkular (FR-02).
     */
    public function __invoke(): View
    {
        $emissionSummary = $this->buildEmissionSummary();
        $workOrderSummary = $this->buildWorkOrderSummary();
        $lowStockSummary = $this->buildLowStockSummary();
        $wasteSummary = $this->buildWasteSummary();
        $productEmissions = $this->buildProductEmissions();
        $wasteTrend = $this->buildWasteTrend();

        return view('dashboard', [
            'emissionSummary' => $emissionSummary,
            'workOrderSummary' => $workOrderSummary,
            'lowStockSummary' => $lowStockSummary,
            'wasteSummary' => $wasteSummary,
            'productEmissions' => $productEmissions,
            'wasteTrend' => $wasteTrend,
        ]);
    }

    /**
     * Ringkasan jejak karbon dari Work Order selesai bulan ini dan keseluruhan.
     *
     * @return array<string, float|int>
     */
    private function buildEmissionSummary(): array
    {
        if (! Schema::hasTable('work_orders')) {
            return [
                'monthly_kg' => 0.0,
                'total_kg' => 0.0,
                'completed_count' => 0,
            ];
        }

        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $monthlyEmission = (float) WorkOrder::query()
            ->where('status', 'completed')
            ->where(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->whereBetween('completed_at', [$startOfMonth, $endOfMonth])
                    ->orWhere(function ($fallback) use ($startOfMonth, $endOfMonth) {
                        $fallback->whereNull('completed_at')
                            ->whereBetween('updated_at', [$startOfMonth, $endOfMonth]);
                    });
            })
            ->sum('actual_emission');

        $totalEmission = (float) WorkOrder::query()
            ->where('status', 'completed')
            ->sum('actual_emission');

        $completedCount = WorkOrder::query()
            ->where('status', 'completed')
            ->count();

        return [
            'monthly_kg' => round($monthlyEmission, 1),
            'total_kg' => round($totalEmission, 1),
            'completed_count' => $completedCount,
        ];
    }

    /**
     * Ringkasan Work Order aktif (draft & in_progress) serta 5 WO terbaru.
     *
     * @return array{active: int, in_progress: int, draft: int, completed: int, recent: Collection<int, WorkOrder>}
     */
    private function buildWorkOrderSummary(): array
    {
        if (! Schema::hasTable('work_orders')) {
            return [
                'active' => 0,
                'in_progress' => 0,
                'draft' => 0,
                'completed' => 0,
                'recent' => collect(),
            ];
        }

        $inProgress = WorkOrder::query()->where('status', 'in_progress')->count();
        $draft = WorkOrder::query()->where('status', 'draft')->count();
        $completed = WorkOrder::query()->where('status', 'completed')->count();
        $recent = WorkOrder::query()
            ->with('creator')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'active' => $inProgress + $draft,
            'in_progress' => $inProgress,
            'draft' => $draft,
            'completed' => $completed,
            'recent' => $recent,
        ];
    }

    /**
     * Daftar material dengan stok saat ini <= min_stock (FR-10 & FR-02).
     *
     * @return array{count: int, total_materials: int, items: Collection<int, array<string, mixed>>}
     */
    private function buildLowStockSummary(): array
    {
        if (! Schema::hasTable('materials') || ! Schema::hasTable('material_stocks')) {
            return [
                'count' => 0,
                'total_materials' => 0,
                'items' => collect(),
            ];
        }

        $materials = Material::query()
            ->withSum('stocks', 'qty')
            ->orderBy('name')
            ->get();

        $lowStockItems = $materials
            ->map(function (Material $material): array {
                $current = (float) ($material->stocks_sum_qty ?? 0);
                $minimum = (float) $material->min_stock;
                $ratio = $minimum > 0 ? $current / $minimum : ($current > 0 ? 1.0 : 0.0);

                return [
                    'id' => $material->id,
                    'sku' => $material->sku,
                    'name' => $material->name,
                    'category' => $material->category,
                    'unit' => $material->unit,
                    'current_stock' => $current,
                    'min_stock' => $minimum,
                    'is_low' => $current <= $minimum,
                    'is_critical' => $current <= 0 || ($minimum > 0 && $current <= ($minimum * 0.5)),
                    'ratio' => $ratio,
                ];
            })
            ->filter(fn (array $item): bool => $item['is_low'])
            ->sortBy('ratio')
            ->values();

        return [
            'count' => $lowStockItems->count(),
            'total_materials' => $materials->count(),
            'items' => $lowStockItems->take(5),
        ];
    }

    /**
     * Ringkasan limbah tersedia di bursa & order limbah menunggu persetujuan.
     *
     * @return array<string, float|int>
     */
    private function buildWasteSummary(): array
    {
        $availableListingWeight = 0.0;
        $activeListingsCount = 0;

        if (Schema::hasTable('waste_listings') && Schema::hasTable('waste_records')) {
            $availableListingWeight = (float) WasteListing::query()
                ->publiclyAvailable()
                ->sum('available_weight');

            $activeListingsCount = WasteListing::query()
                ->publiclyAvailable()
                ->count();
        }

        $availableRecordWeight = Schema::hasTable('waste_records')
            ? (float) WasteRecord::query()->where('status', 'available')->sum('weight_kg')
            : 0.0;

        $pendingOrdersCount = 0;
        $pendingOrdersWeight = 0.0;
        $pendingOrdersValue = 0.0;

        if (Schema::hasTable('waste_orders')) {
            $pendingQuery = WasteOrder::query()->where('status', 'pending');
            $pendingOrdersCount = (clone $pendingQuery)->count();
            $pendingOrdersWeight = (float) (clone $pendingQuery)->sum('requested_weight');
            $pendingOrdersValue = (float) (clone $pendingQuery)
                ->selectRaw('COALESCE(SUM(requested_weight * price_per_kg), 0) as total_value')
                ->value('total_value');
        }

        return [
            'available_listing_kg' => round($availableListingWeight, 1),
            'active_listings_count' => $activeListingsCount,
            'available_record_kg' => round($availableRecordWeight, 1),
            'pending_orders_count' => $pendingOrdersCount,
            'pending_orders_kg' => round($pendingOrdersWeight, 1),
            'pending_orders_value' => round($pendingOrdersValue, 0),
        ];
    }

    /**
     * Emisi karbon per unit dari resep Green BoM terbaru untuk setiap produk jadi.
     *
     * @return array{items: Collection<int, array<string, mixed>>, average_kg: float}
     */
    private function buildProductEmissions(): array
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('green_boms')) {
            return [
                'items' => collect(),
                'average_kg' => 0.0,
            ];
        }

        $items = Product::query()
            ->with(['greenBoms' => fn ($query) => $query->latest('id')])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product): ?array {
                /** @var GreenBom|null $latestBom */
                $latestBom = $product->greenBoms->first();
                if (! $latestBom) {
                    return null;
                }

                return [
                    'id' => $product->id,
                    'bom_id' => $latestBom->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'version' => $latestBom->version,
                    'emission_per_unit' => $latestBom->emission_per_unit,
                    'cost_per_unit' => $latestBom->cost_per_unit,
                ];
            })
            ->filter()
            ->sortByDesc('emission_per_unit')
            ->values();

        $average = $items->isNotEmpty() ? round((float) $items->avg('emission_per_unit'), 2) : 0.0;

        return [
            'items' => $items->take(5),
            'average_kg' => $average,
        ];
    }

    /**
     * Tren pemulihan limbah 6 bulan terakhir (limbah tercatat vs terserap order disetujui).
     *
     * @return array{labels: array<int, string>, recorded: array<int, float>, absorbed: array<int, float>, total_recorded: float, total_absorbed: float, absorption_rate: float}
     */
    private function buildWasteTrend(): array
    {
        $months = collect(range(5, 0))
            ->map(fn (int $offset): Carbon => now()->subMonths($offset)->startOfMonth());

        $labels = $months
            ->map(fn (Carbon $month): string => $month->copy()->locale('id')->translatedFormat('M Y'))
            ->all();

        $recordedSeries = array_fill(0, 6, 0.0);
        $absorbedSeries = array_fill(0, 6, 0.0);

        $windowStart = $months->first()->copy()->startOfMonth();
        $windowEnd = now()->endOfMonth();

        $monthIndexMap = [];
        foreach ($months as $index => $month) {
            $monthIndexMap[$month->format('Y-m')] = $index;
        }

        if (Schema::hasTable('waste_records')) {
            $records = WasteRecord::query()
                ->whereBetween('created_at', [$windowStart, $windowEnd])
                ->get(['weight_kg', 'created_at']);

            foreach ($records as $record) {
                if (! $record->created_at) {
                    continue;
                }
                $key = $record->created_at->format('Y-m');
                if (isset($monthIndexMap[$key])) {
                    $recordedSeries[$monthIndexMap[$key]] += (float) $record->weight_kg;
                }
            }
        }

        if (Schema::hasTable('waste_orders')) {
            $orders = WasteOrder::query()
                ->where('status', 'approved')
                ->where(function ($query) use ($windowStart, $windowEnd) {
                    $query->whereBetween('approved_at', [$windowStart, $windowEnd])
                        ->orWhere(function ($fallback) use ($windowStart, $windowEnd) {
                            $fallback->whereNull('approved_at')
                                ->whereBetween('updated_at', [$windowStart, $windowEnd]);
                        });
                })
                ->get(['requested_weight', 'approved_at', 'updated_at']);

            foreach ($orders as $order) {
                $date = $order->approved_at ?? $order->updated_at;
                if (! $date) {
                    continue;
                }
                $key = $date->format('Y-m');
                if (isset($monthIndexMap[$key])) {
                    $absorbedSeries[$monthIndexMap[$key]] += (float) $order->requested_weight;
                }
            }
        }

        $recordedSeries = array_map(fn (float $val): float => round($val, 2), $recordedSeries);
        $absorbedSeries = array_map(fn (float $val): float => round($val, 2), $absorbedSeries);

        $totalRecorded = round(array_sum($recordedSeries), 1);
        $totalAbsorbed = round(array_sum($absorbedSeries), 1);
        $absorptionRate = $totalRecorded > 0
            ? min(100.0, round(($totalAbsorbed / $totalRecorded) * 100, 1))
            : 0.0;

        return [
            'labels' => $labels,
            'recorded' => $recordedSeries,
            'absorbed' => $absorbedSeries,
            'total_recorded' => $totalRecorded,
            'total_absorbed' => $totalAbsorbed,
            'absorption_rate' => $absorptionRate,
        ];
    }
}
