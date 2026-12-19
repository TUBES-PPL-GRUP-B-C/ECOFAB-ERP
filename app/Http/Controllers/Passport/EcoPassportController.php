<?php

namespace App\Http\Controllers\Passport;

use App\Http\Controllers\Controller;
use App\Models\EcoPassport;
use App\Models\WorkOrder;
use App\Services\EcoPassportService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EcoPassportController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $canCreate = $request->user()->can('passport.create');
        $workOrderSearch = $canCreate ? $this->workOrderSearch($request) : '';
        $searchParams = $workOrderSearch === '' ? [] : ['work_order_search' => $workOrderSearch];
        $passports = EcoPassport::with('workOrder:id,wo_number,product_name')
            ->latest('id')
            ->paginate(10)
            ->appends($searchParams);

        if ($passports->currentPage() > $passports->lastPage()) {
            $page = $passports->lastPage();
            $pageParams = $page === 1 ? [] : ['page' => $page];

            return redirect()->route('passport.index', $pageParams + $searchParams);
        }

        $workOrders = $canCreate ? $this->completedWorkOrders($workOrderSearch) : collect();

        return view('passport.index', compact('passports', 'workOrders', 'workOrderSearch'));
    }

    public function store(Request $request, EcoPassportService $service): RedirectResponse
    {
        $service->createDraft($this->validatedWorkOrder($request));

        return redirect()->route('passport.index')->with('success', 'Draft Eco-Passport berhasil dibuat.');
    }

    public function show(EcoPassport $passport, EcoPassportService $service): View
    {
        $passport->load('workOrder:id,wo_number,product_name');
        $qrImage = 'data:image/svg+xml;base64,' . base64_encode($service->generateQrCode($passport->unique_code));

        return view('passport.show', compact('passport', 'qrImage'));
    }

    public function edit(Request $request, EcoPassport $passport): View
    {
        abort_unless($passport->isDraft(), 409, 'Hanya draft Eco-Passport yang dapat diubah.');

        $workOrderSearch = $this->workOrderSearch($request);
        $workOrders = $this->completedWorkOrders($workOrderSearch, $passport->work_order_id);

        return view('passport.edit', compact('passport', 'workOrders', 'workOrderSearch'));
    }

    public function update(Request $request, EcoPassport $passport, EcoPassportService $service): RedirectResponse
    {
        abort_unless($passport->isDraft(), 409, 'Hanya draft Eco-Passport yang dapat diubah.');
        $service->updateDraft($passport, $this->validatedWorkOrder($request));

        return redirect()->route('passport.show', $passport)->with('success', 'Draft Eco-Passport berhasil diperbarui.');
    }

    public function destroy(EcoPassport $passport, EcoPassportService $service): RedirectResponse
    {
        $service->deleteDraft($passport);

        return redirect()->route('passport.index')->with('success', 'Draft Eco-Passport berhasil dihapus.');
    }

    public function publish(EcoPassport $passport, EcoPassportService $service): RedirectResponse
    {
        $service->publish($passport);

        return redirect()->route('passport.index')->with('success', 'Status Eco-Passport diubah menjadi Terbit.');
    }

    public function withdraw(EcoPassport $passport, EcoPassportService $service): RedirectResponse
    {
        $service->withdraw($passport);

        return redirect()->route('passport.index')->with('success', 'Eco-Passport berhasil ditarik.');
    }

    private function workOrderSearch(Request $request): string
    {
        $validated = $request->validate(['work_order_search' => ['nullable', 'string', 'max:100']]);

        return trim($validated['work_order_search'] ?? '');
    }

    private function completedWorkOrders(string $search, ?int $currentId = null): Collection
    {
        $query = WorkOrder::where('status', 'completed')->select(['id', 'wo_number', 'product_name']);
        $matches = (clone $query)
            ->when($search !== '', fn ($query) => $query->whereAny(['wo_number', 'product_name'], 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $selectedId = filter_var(old('work_order_id', $currentId), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($selectedId !== false && ! $matches->contains('id', $selectedId)) {
            $selected = $query->find($selectedId);
            if ($selected !== null) {
                $matches->prepend($selected);
            }
        }

        return $matches;
    }

    private function validatedWorkOrder(Request $request): WorkOrder
    {
        $validated = $request->validate([
            'work_order_id' => ['bail', 'required', 'integer', Rule::exists('work_orders', 'id')->where('status', 'completed')],
        ], [
            'work_order_id.required' => 'Pilih Work Order.',
            'work_order_id.integer' => 'Pilihan Work Order tidak valid.',
            'work_order_id.exists' => 'Pilih Work Order yang sudah selesai.',
        ]);

        return WorkOrder::findOrFail($validated['work_order_id']);
    }
}
