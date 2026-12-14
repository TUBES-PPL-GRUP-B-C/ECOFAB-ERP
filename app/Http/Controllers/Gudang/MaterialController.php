<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\StoreMaterialRequest;
use App\Http\Requests\Gudang\UpdateMaterialRequest;
use App\Models\EmissionFactor;
use App\Models\Material;
use App\Services\WarehouseReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $searchColumns = ['sku', 'name', 'category'];

        $query = Material::search($request->cari, $searchColumns)
            ->filter($request->only(['category']))
            ->with(['emissionFactor', 'stocks.warehouse']);

        if ($request->input('status_stok') === 'kritis') {
            $query->whereRaw('COALESCE((SELECT SUM(qty) FROM material_stocks WHERE material_stocks.material_id = materials.id), 0) <= materials.min_stock');
        } elseif ($request->input('status_stok') === 'aman') {
            $query->whereRaw('COALESCE((SELECT SUM(qty) FROM material_stocks WHERE material_stocks.material_id = materials.id), 0) > materials.min_stock');
        }

        $materials = $query->orderBy('name')->paginate(15)->withQueryString();

        $categories = Material::select('category')->distinct()->pluck('category');

        $lowStockCount = Material::all()->filter(fn ($m) => $m->is_low_stock)->count();

        return view('gudang.material.index', compact('materials', 'categories', 'lowStockCount'));
    }

    public function create(): View
    {
        $emissionFactors = EmissionFactor::all();

        return view('gudang.material.create', compact('emissionFactors'));
    }

    public function store(StoreMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Material::create($validated);

        return redirect()->route('gudang.material.index')
            ->with('success', "Material '{$validated['name']}' berhasil ditambahkan.");
    }

    public function export(Request $request, WarehouseReportService $reportService): StreamedResponse
    {
        return $reportService->exportMaterialsCsv($request);
    }

    public function show(int $id, WarehouseReportService $reportService): View
    {
        $material = Material::with(['emissionFactor', 'stocks.warehouse', 'movements' => function ($q) {
            $q->with(['fromWarehouse', 'toWarehouse'])->latest('movement_date')->limit(10);
        }])->findOrFail($id);
        $valuation = $reportService->getMaterialValuation($material);

        return view('gudang.material.show', compact('material', 'valuation'));
    }

    public function edit(int $id): View
    {
        $material = Material::findOrFail($id);
        $emissionFactors = EmissionFactor::all();

        return view('gudang.material.edit', compact('material', 'emissionFactors'));
    }

    public function update(UpdateMaterialRequest $request, int $id): RedirectResponse
    {
        $material = Material::findOrFail($id);
        $material->update($request->validated());

        return redirect()->route('gudang.material.index')
            ->with('success', "Data material '{$material->name}' berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $material = Material::with('stocks')->findOrFail($id);

        if ($material->total_stock > 0) {
            return back()->with('error', 'Material tidak dapat dihapus karena masih memiliki saldo stok aktif.');
        }

        $material->delete();

        return redirect()->route('gudang.material.index')
            ->with('success', 'Material berhasil dihapus.');
    }
}
