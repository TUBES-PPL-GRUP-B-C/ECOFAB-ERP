<?php

namespace App\Http\Controllers\Green;

use App\Http\Controllers\Controller;
use App\Models\EmissionFactor;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmissionFactorController extends Controller
{
    public function index(Request $request): View
    {
        $factors = EmissionFactor::query()
            ->when($request->cari, function ($q, $cari) {
                $q->where(function ($s) use ($cari) {
                    $s->where('name', 'like', "%{$cari}%")
                      ->orWhere('type', 'like', "%{$cari}%")
                      ->orWhere('unit', 'like', "%{$cari}%")
                      ->orWhere('source', 'like', "%{$cari}%");
                });
            })
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('green.faktor_emisi.index', compact('factors'));
    }

    public function create(): View
    {
        return view('green.faktor_emisi.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        EmissionFactor::create($validated);

        return redirect()
            ->route('green.faktor-emisi.index')
            ->with('success', 'Faktor emisi berhasil ditambahkan.');
    }

    public function show(EmissionFactor $faktorEmisi): View
    {
        return view('green.faktor_emisi.show', ['factor' => $faktorEmisi]);
    }

    public function edit(EmissionFactor $faktorEmisi): View
    {
        return view('green.faktor_emisi.edit', ['factor' => $faktorEmisi]);
    }

    public function update(Request $request, EmissionFactor $faktorEmisi): RedirectResponse
    {
        $validated = $request->validate($this->rules($faktorEmisi->id));

        $faktorEmisi->update($validated);

        return redirect()
            ->route('green.faktor-emisi.index')
            ->with('success', 'Faktor emisi berhasil diperbarui.');
    }

    public function destroy(EmissionFactor $faktorEmisi): RedirectResponse
    {
        if ($faktorEmisi->isInUse()) {
            return redirect()
                ->route('green.faktor-emisi.index')
                ->with('error', "Faktor emisi {$faktorEmisi->name} masih dipakai oleh mesin, Green BoM, atau material sehingga tidak dapat dihapus.");
        }

        $faktorEmisi->delete();

        return redirect()
            ->route('green.faktor-emisi.index')
            ->with('success', 'Faktor emisi berhasil dihapus.');
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'name'          => ['required', 'string', 'max:150'],
            'type'          => ['required', 'string', Rule::in(['material', 'electricity', 'fuel', 'other'])],
            'unit'          => ['required', 'string', 'max:20', $this->electricityUnitRule()],
            'value_kg_co2e' => ['required', 'numeric', 'min:0'],
            'source'        => ['nullable', 'string', 'max:200'],
            'year'          => ['nullable', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
        ];
    }

    /**
     * Emisi mesin dihitung jam × kW × faktor, sehingga faktor listrik wajib
     * bersatuan per kWh (contoh: kg CO2e/kWh) agar hasilnya kg CO2e.
     */
    private function electricityUnitRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (request('type') !== EmissionFactor::TYPE_ELECTRICITY) {
                return;
            }

            if (! preg_match('/kwh\s*$/i', (string) $value)) {
                $fail('Satuan faktor emisi listrik harus per kWh, contoh: kg CO2e/kWh.');
            }
        };
    }
}
