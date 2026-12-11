<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Product;
use App\Models\WorkOrder;
use App\Services\CarbonCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GreenBomController extends Controller
{
    public function __construct(
        protected CarbonCalculatorService $calculator
    ) {
    }

    public function index(Request $request): View
    {
        $boms = GreenBom::with(['product', 'materials.emissionFactor', 'machines.machine'])
            ->when($request->cari, function ($q, $cari) {
                $q->whereHas('product', function ($p) use ($cari) {
                    $p->where('name', 'like', "%{$cari}%")
                      ->orWhere('sku', 'like', "%{$cari}%");
                })->orWhere('version', 'like', "%{$cari}%");
            })
            ->when($request->product_id, fn ($q, $pid) => $q->where('product_id', $pid))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('produksi.bom.index', compact('boms'));
    }

    public function create(): View
    {
        $products = Product::orderBy('name')->get();
        $machines = Machine::where('status', 'active')->orderBy('name')->get();
        $materialFactors = EmissionFactor::where('type', 'material')->orderBy('name')->get();

        return view('produksi.bom.create', compact('products', 'machines', 'materialFactors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id'             => ['required', 'exists:products,id'],
            'version'                => ['required', 'string', 'max:30', Rule::unique('green_boms')->where('product_id', $request->product_id)],
            'output_qty'             => ['required', 'numeric', 'min:0.001'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
            'materials'              => ['nullable', 'array'],
            'materials.*.material_name'   => ['required', 'string', 'max:150'],
            'materials.*.emission_factor_id' => ['nullable', 'exists:emission_factors,id'],
            'materials.*.quantity'   => ['required', 'numeric', 'min:0'],
            'materials.*.unit'       => ['required', 'string', 'max:30'],
            'materials.*.unit_cost'  => ['nullable', 'numeric', 'min:0'],
            'machines'               => ['nullable', 'array'],
            'machines.*.machine_id'  => ['required', 'exists:machines,id'],
            'machines.*.hours'       => ['required', 'numeric', 'min:0'],
            'machines.*.rate_per_hour' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated) {
            $outputQty = (float) $validated['output_qty'];

            // Prepare payload for CarbonCalculatorService
            $calcMaterials = [];
            $materialsData = [];
            foreach ($validated['materials'] ?? [] as $mat) {
                $factorVal = 0.0;
                if (!empty($mat['emission_factor_id'])) {
                    $ef = EmissionFactor::find($mat['emission_factor_id']);
                    $factorVal = $ef ? (float) $ef->value_kg_co2e : 0.0;
                }
                $qty = (float) $mat['quantity'];
                $cost = (float) ($mat['unit_cost'] ?? 0);

                $calcMaterials[] = [
                    'quantity' => $qty,
                    'factor'   => $factorVal,
                    'cost'     => $cost,
                ];

                $materialsData[] = [
                    'material_name'      => $mat['material_name'],
                    'emission_factor_id' => $mat['emission_factor_id'] ?? null,
                    'quantity'           => $qty,
                    'unit'               => $mat['unit'],
                    'unit_cost'          => $cost,
                    'subtotal_emission'  => round($qty * $factorVal, 4),
                    'subtotal_cost'      => round($qty * $cost, 2),
                ];
            }

            $calcMachines = [];
            $machinesData = [];
            foreach ($validated['machines'] ?? [] as $mch) {
                $machine = Machine::with('emissionFactor')->find($mch['machine_id']);
                $hours = (float) $mch['hours'];
                $kw = $machine ? (float) $machine->power_kw : 0.0;
                $rate = (float) ($mch['rate_per_hour'] ?? 0);
                $factorVal = ($machine && $machine->emissionFactor) ? (float) $machine->emissionFactor->value_kg_co2e : 0.0;

                $calcMachines[] = [
                    'hours'     => $hours,
                    'power_kwh' => $kw, // CarbonCalculatorService treats power_kwh as kW consumed per hour
                    'factor'    => $factorVal,
                    'cost'      => $rate,
                ];

                $machinesData[] = [
                    'machine_id'        => $machine->id,
                    'hours'             => $hours,
                    'power_kw'          => $kw,
                    'rate_per_hour'     => $rate,
                    'subtotal_emission' => round($hours * $kw * $factorVal, 4),
                    'subtotal_cost'     => round($hours * $rate, 2),
                ];
            }

            $calcResult = $this->calculator->calculateBomEmissions($calcMaterials, $calcMachines, $outputQty);

            $bom = GreenBom::create([
                'product_id'     => $validated['product_id'],
                'version'        => $validated['version'],
                'output_qty'     => $outputQty,
                'total_emission' => $calcResult['total_emission'],
                'total_cost'     => $calcResult['total_cost'],
                'notes'          => $validated['notes'] ?? null,
            ]);

            foreach ($materialsData as $mData) {
                $bom->materials()->create($mData);
            }

            foreach ($machinesData as $mcData) {
                $bom->machines()->create($mcData);
            }
        });

        return redirect()
            ->route('produksi.bom.index')
            ->with('success', 'Green BoM berhasil dibuat.');
    }

    public function show(GreenBom $bom): View
    {
        $bom->load(['product', 'materials.emissionFactor', 'machines.machine.emissionFactor']);

        return view('produksi.bom.show', compact('bom'));
    }

    public function edit(GreenBom $bom): View
    {
        $bom->load(['materials', 'machines']);
        $products = Product::orderBy('name')->get();
        $machines = Machine::where('status', 'active')->orderBy('name')->get();
        $materialFactors = EmissionFactor::where('type', 'material')->orderBy('name')->get();

        return view('produksi.bom.edit', compact('bom', 'products', 'machines', 'materialFactors'));
    }

    public function update(Request $request, GreenBom $bom): RedirectResponse
    {
        $validated = $request->validate([
            'output_qty'             => ['required', 'numeric', 'min:0.001'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
            'materials'              => ['nullable', 'array'],
            'materials.*.material_name'   => ['required', 'string', 'max:150'],
            'materials.*.emission_factor_id' => ['nullable', 'exists:emission_factors,id'],
            'materials.*.quantity'   => ['required', 'numeric', 'min:0'],
            'materials.*.unit'       => ['required', 'string', 'max:30'],
            'materials.*.unit_cost'  => ['nullable', 'numeric', 'min:0'],
            'machines'               => ['nullable', 'array'],
            'machines.*.machine_id'  => ['required', 'exists:machines,id'],
            'machines.*.hours'       => ['required', 'numeric', 'min:0'],
            'machines.*.rate_per_hour' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($bom, $validated) {
            $outputQty = (float) $validated['output_qty'];

            $calcMaterials = [];
            $materialsData = [];
            foreach ($validated['materials'] ?? [] as $mat) {
                $factorVal = 0.0;
                if (!empty($mat['emission_factor_id'])) {
                    $ef = EmissionFactor::find($mat['emission_factor_id']);
                    $factorVal = $ef ? (float) $ef->value_kg_co2e : 0.0;
                }
                $qty = (float) $mat['quantity'];
                $cost = (float) ($mat['unit_cost'] ?? 0);

                $calcMaterials[] = [
                    'quantity' => $qty,
                    'factor'   => $factorVal,
                    'cost'     => $cost,
                ];

                $materialsData[] = [
                    'material_name'      => $mat['material_name'],
                    'emission_factor_id' => $mat['emission_factor_id'] ?? null,
                    'quantity'           => $qty,
                    'unit'               => $mat['unit'],
                    'unit_cost'          => $cost,
                    'subtotal_emission'  => round($qty * $factorVal, 4),
                    'subtotal_cost'      => round($qty * $cost, 2),
                ];
            }

            $calcMachines = [];
            $machinesData = [];
            foreach ($validated['machines'] ?? [] as $mch) {
                $machine = Machine::with('emissionFactor')->find($mch['machine_id']);
                $hours = (float) $mch['hours'];
                $kw = $machine ? (float) $machine->power_kw : 0.0;
                $rate = (float) ($mch['rate_per_hour'] ?? 0);
                $factorVal = ($machine && $machine->emissionFactor) ? (float) $machine->emissionFactor->value_kg_co2e : 0.0;

                $calcMachines[] = [
                    'hours'     => $hours,
                    'power_kwh' => $kw,
                    'factor'    => $factorVal,
                    'cost'      => $rate,
                ];

                $machinesData[] = [
                    'machine_id'        => $machine->id,
                    'hours'             => $hours,
                    'power_kw'          => $kw,
                    'rate_per_hour'     => $rate,
                    'subtotal_emission' => round($hours * $kw * $factorVal, 4),
                    'subtotal_cost'     => round($hours * $rate, 2),
                ];
            }

            $calcResult = $this->calculator->calculateBomEmissions($calcMaterials, $calcMachines, $outputQty);

            $bom->update([
                'output_qty'     => $outputQty,
                'total_emission' => $calcResult['total_emission'],
                'total_cost'     => $calcResult['total_cost'],
                'notes'          => $validated['notes'] ?? null,
            ]);

            $bom->materials()->delete();
            foreach ($materialsData as $mData) {
                $bom->materials()->create($mData);
            }

            $bom->machines()->delete();
            foreach ($machinesData as $mcData) {
                $bom->machines()->create($mcData);
            }
        });

        return redirect()
            ->route('produksi.bom.index')
            ->with('success', 'Green BoM berhasil diperbarui.');
    }

    public function destroy(GreenBom $bom): RedirectResponse
    {
        // Kolom rujukan di tabel work_orders bernama bom_id (tanpa FK).
        if (WorkOrder::where('bom_id', $bom->id)->exists()) {
            return redirect()
                ->route('produksi.bom.index')
                ->with('error', "Green BoM versi {$bom->version} sudah digunakan oleh Work Order sehingga tidak dapat dihapus.");
        }

        $bom->delete();

        return redirect()
            ->route('produksi.bom.index')
            ->with('success', 'Green BoM berhasil dihapus.');
    }

    /**
     * Endpoint proposal POST /produksi/bom/{id}/hitung untuk kalkulasi ulang emisi
     */
    public function hitung(GreenBom $bom): RedirectResponse
    {
        $bom->load(['materials.emissionFactor', 'machines.machine.emissionFactor']);

        $calcMaterials = [];
        foreach ($bom->materials as $mat) {
            $factorVal = $mat->emissionFactor ? (float) $mat->emissionFactor->value_kg_co2e : 0.0;
            $calcMaterials[] = [
                'quantity' => (float) $mat->quantity,
                'factor'   => $factorVal,
                'cost'     => (float) $mat->unit_cost,
            ];
        }

        $calcMachines = [];
        foreach ($bom->machines as $mch) {
            $machine = $mch->machine;
            $factorVal = ($machine && $machine->emissionFactor) ? (float) $machine->emissionFactor->value_kg_co2e : 0.0;
            $calcMachines[] = [
                'hours'     => (float) $mch->hours,
                'power_kwh' => (float) $mch->power_kw,
                'factor'    => $factorVal,
                'cost'      => (float) $mch->rate_per_hour,
            ];
        }

        $calcResult = $this->calculator->calculateBomEmissions(
            $calcMaterials,
            $calcMachines,
            (float) $bom->output_qty
        );

        $bom->update([
            'total_emission' => $calcResult['total_emission'],
            'total_cost'     => $calcResult['total_cost'],
        ]);

        return redirect()
            ->back()
            ->with('success', "Kalkulasi emisi berhasil diperbarui: {$calcResult['emission_per_unit']} kg CO₂e / unit.");
    }
}
