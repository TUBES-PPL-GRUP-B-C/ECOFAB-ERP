<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Produksi\GreenBomRequest;
use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Product;
use App\Services\CarbonCalculatorService;
use App\Services\GreenBomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GreenBomController extends Controller
{
    public function __construct(
        protected GreenBomService $greenBoms,
        protected CarbonCalculatorService $calculator
    ) {
    }

    public function index(Request $request): View
    {
        $boms = GreenBom::with('product')
            ->when($request->cari, function ($q, $cari) {
                // Dikelompokkan agar orWhere tidak lolos dari filter produk.
                $q->where(function ($s) use ($cari) {
                    $s->whereHas('product', function ($p) use ($cari) {
                        $p->where('name', 'like', "%{$cari}%")
                            ->orWhere('sku', 'like', "%{$cari}%");
                    })->orWhere('version', 'like', "%{$cari}%");
                });
            })
            ->when($request->product_id, fn ($q, $pid) => $q->where('product_id', $pid))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('produksi.bom.index', compact('boms'));
    }

    public function create(): View
    {
        return view('produksi.bom.create', [
            'products' => Product::orderBy('name')->get(),
            'machines' => Machine::where('status', 'active')->orderBy('name')->get(),
            'materialFactors' => $this->materialFactors(),
        ]);
    }

    public function store(GreenBomRequest $request): RedirectResponse
    {
        $bom = $this->greenBoms->create($request->validated());

        return redirect()
            ->route('produksi.bom.show', $bom)
            ->with('success', "Green BoM versi {$bom->version} berhasil dibuat.");
    }

    public function show(GreenBom $bom): View
    {
        $bom->load(['product', 'materials.emissionFactor', 'machines.machine.emissionFactor']);

        return view('produksi.bom.show', [
            'bom' => $bom,
            'isLocked' => $this->greenBoms->isLocked($bom),
            'otherVersions' => GreenBom::where('product_id', $bom->product_id)
                ->whereKeyNot($bom->id)
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function edit(GreenBom $bom): View|RedirectResponse
    {
        if ($this->greenBoms->isLocked($bom)) {
            return $this->lockedResponse($bom);
        }

        $bom->load(['product', 'materials', 'machines']);

        // Mesin yang sudah nonaktif tetap ditampilkan bila masih dipakai resep ini.
        $machines = Machine::where('status', 'active')
            ->orWhereIn('id', $bom->machines->pluck('machine_id'))
            ->orderBy('name')
            ->get();

        return view('produksi.bom.edit', [
            'bom' => $bom,
            'machines' => $machines,
            'materialFactors' => $this->materialFactors(),
        ]);
    }

    public function update(GreenBomRequest $request, GreenBom $bom): RedirectResponse
    {
        if ($this->greenBoms->isLocked($bom)) {
            return $this->lockedResponse($bom);
        }

        $this->greenBoms->update($bom, $request->validated());

        return redirect()
            ->route('produksi.bom.show', $bom)
            ->with('success', 'Green BoM berhasil diperbarui.');
    }

    public function destroy(GreenBom $bom): RedirectResponse
    {
        if ($this->greenBoms->isUsedByWorkOrder($bom)) {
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
     * Buat versi baru dari resep yang ada (pengelolaan versi FR-15).
     */
    public function createVersion(Request $request, GreenBom $bom): RedirectResponse
    {
        $validated = $request->validate([
            'new_version' => [
                'required',
                'string',
                'max:30',
                Rule::unique('green_boms', 'version')->where('product_id', $bom->product_id),
            ],
        ], [
            'new_version.unique' => 'Versi ini sudah dipakai untuk produk yang sama.',
        ], [
            'new_version' => 'versi baru',
        ]);

        $newBom = $this->greenBoms->createVersion($bom, $validated['new_version']);

        return redirect()
            ->route('produksi.bom.edit', $newBom)
            ->with('success', "Versi {$newBom->version} dibuat dari versi {$bom->version}. Silakan sesuaikan resepnya.");
    }

    /**
     * Endpoint proposal POST /produksi/bom/{id}/hitung untuk kalkulasi ulang emisi
     */
    public function hitung(GreenBom $bom): RedirectResponse
    {
        if ($this->greenBoms->isLocked($bom)) {
            return $this->lockedResponse($bom);
        }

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

    private function materialFactors()
    {
        return EmissionFactor::where('type', 'material')->orderBy('name')->get();
    }

    private function lockedResponse(GreenBom $bom): RedirectResponse
    {
        return redirect()
            ->route('produksi.bom.show', $bom)
            ->with('error', "Green BoM versi {$bom->version} sudah dipakai Work Order yang berjalan atau selesai sehingga tidak dapat diubah. Buat versi baru untuk perubahan resep.");
    }
}
