<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\EmissionFactor;
use App\Models\Machine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MachineController extends Controller
{
    public function index(Request $request): View
    {
        $machines = Machine::with('emissionFactor')
            ->when($request->cari, function ($q, $cari) {
                $q->where(function ($s) use ($cari) {
                    $s->where('code', 'like', "%{$cari}%")
                      ->orWhere('name', 'like', "%{$cari}%");
                });
            })
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        return view('produksi.mesin.index', compact('machines'));
    }

    public function create(): View
    {
        $emissionFactors = EmissionFactor::where('type', 'electricity')->orderBy('name')->get();

        return view('produksi.mesin.create', compact('emissionFactors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        Machine::create($validated);

        return redirect()
            ->route('produksi.mesin.index')
            ->with('success', 'Data mesin berhasil ditambahkan.');
    }

    public function show(Machine $mesin): View
    {
        $mesin->load('emissionFactor');

        return view('produksi.mesin.show', compact('mesin'));
    }

    public function edit(Machine $mesin): View
    {
        $emissionFactors = EmissionFactor::where('type', 'electricity')->orderBy('name')->get();

        return view('produksi.mesin.edit', compact('mesin', 'emissionFactors'));
    }

    public function update(Request $request, Machine $mesin): RedirectResponse
    {
        $validated = $request->validate($this->rules($mesin->id));

        $mesin->update($validated);

        return redirect()
            ->route('produksi.mesin.index')
            ->with('success', 'Data mesin berhasil diperbarui.');
    }

    public function destroy(Machine $mesin): RedirectResponse
    {
        // Proteksi jika mesin sudah dipakai green_bom_machines (tabel belum ada, aman)
        $mesin->delete();

        return redirect()
            ->route('produksi.mesin.index')
            ->with('success', 'Data mesin berhasil dihapus.');
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'code'              => ['required', 'string', 'max:50', Rule::unique('machines', 'code')->ignore($ignoreId)],
            'name'              => ['required', 'string', 'max:150'],
            'power_kw'          => ['required', 'numeric', 'min:0'],
            'power_unit'        => ['required', 'string', 'max:20'],
            'emission_factor_id' => ['nullable', 'integer', 'exists:emission_factors,id'],
            'status'            => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
            'maintenance_due'   => ['nullable', 'date'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ];
    }
}
