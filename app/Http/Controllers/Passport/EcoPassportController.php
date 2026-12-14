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
        $passports = EcoPassport::with('workOrder:id,wo_number,product_name')
            ->latest('id')
            ->paginate(10);

        if ($passports->currentPage() > $passports->lastPage()) {
            $page = $passports->lastPage();

            return redirect()->route('passport.index', $page === 1 ? [] : ['page' => $page]);
        }

        $workOrders = collect();
        if ($request->user()->can('passport.create')) {
            $workOrders = $this->completedWorkOrders();
        }

        return view('passport.index', compact('passports', 'workOrders'));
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

    public function edit(EcoPassport $passport): View
    {
        abort_unless($passport->isDraft(), 409, 'Hanya draft Eco-Passport yang dapat diubah.');

        return view('passport.edit', ['passport' => $passport, 'workOrders' => $this->completedWorkOrders()]);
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

    private function completedWorkOrders(): Collection
    {
        return WorkOrder::where('status', 'completed')
            ->orderByDesc('id')
            ->get(['id', 'wo_number', 'product_name']);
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
