<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\StoreWarehouseRequest;
use App\Http\Requests\Gudang\UpdateWarehouseRequest;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\WarehouseReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $searchColumns = ['code', 'name', 'address'];

        $warehouses = Warehouse::search($request->cari, $searchColumns)
            ->filter($request->only(['status']))
            ->withCount('materialStocks')
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('gudang.gudang.index', compact('warehouses'));
    }

    public function create(): View
    {
        return view('gudang.gudang.create');
    }

    public function store(StoreWarehouseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Warehouse::create($validated);

        return redirect()->route('gudang.gudang.index')
            ->with('success', "Gudang '{$validated['name']}' berhasil ditambahkan.");
    }

    public function show(int $id, WarehouseReportService $reportService): View
    {
        $warehouse = Warehouse::with(['materialStocks.material'])->findOrFail($id);
        $summary = $reportService->getWarehouseSummary($warehouse);
        $recentMovements = StockMovement::with(['material', 'fromWarehouse', 'toWarehouse'])
            ->where(function ($q) use ($warehouse) {
                $q->where('from_warehouse_id', $warehouse->id)
                    ->orWhere('to_warehouse_id', $warehouse->id);
            })
            ->latest('movement_date')
            ->limit(10)
            ->get();

        return view('gudang.gudang.show', compact('warehouse', 'summary', 'recentMovements'));
    }

    public function edit(int $id): View
    {
        $warehouse = Warehouse::findOrFail($id);

        return view('gudang.gudang.edit', compact('warehouse'));
    }

    public function update(UpdateWarehouseRequest $request, int $id): RedirectResponse
    {
        $warehouse = Warehouse::findOrFail($id);
        $warehouse->update($request->validated());

        return redirect()->route('gudang.gudang.index')
            ->with('success', "Data gudang '{$warehouse->name}' berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $warehouse = Warehouse::with('materialStocks')->findOrFail($id);

        if ($warehouse->materialStocks()->where('qty', '>', 0)->exists()) {
            return back()->with('error', 'Gudang tidak dapat dihapus karena masih memiliki saldo stok bahan aktif.');
        }

        $warehouse->delete();

        return redirect()->route('gudang.gudang.index')
            ->with('success', 'Gudang berhasil dihapus.');
    }
}
