<?php

namespace App\Http\Controllers\Pembelian;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $searchColumns = ['po_number', 'notes', 'supplier.code', 'supplier.name'];

        $purchaseOrders = PurchaseOrder::with(['supplier', 'creator'])
            ->withCount('items')
            ->search($request->cari, $searchColumns)
            ->filter($request->only(['supplier_id', 'status']))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $suppliers = Supplier::orderBy('name')->get(['id', 'code', 'name']);

        return view('pembelian.po.index', compact('purchaseOrders', 'suppliers'));
    }

    public function create(): View
    {
        $suppliers = Supplier::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $materialsAvailable = Schema::hasTable('materials');
        $materials = $materialsAvailable
            ? Material::orderBy('name')->get(['id', 'sku', 'name', 'unit', 'unit_cost'])
            : collect();

        $poNumber = PurchaseOrder::generateNumber();

        return view('pembelian.po.create', compact(
            'suppliers',
            'materials',
            'materialsAvailable',
            'poNumber'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureMaterialsAvailable();
        $validated = $request->validate($this->rules());

        $purchaseOrder = DB::transaction(function () use ($validated) {
            $poNumber = filled($validated['po_number'] ?? null)
                ? trim((string) $validated['po_number'])
                : PurchaseOrder::generateNumber();

            $purchaseOrder = PurchaseOrder::create([
                'po_number' => $poNumber,
                'supplier_id' => $validated['supplier_id'],
                'order_date' => $validated['order_date'],
                'status' => PurchaseOrder::STATUS_DRAFT,
                'total_amount' => 0,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->syncItems($purchaseOrder, $validated['items']);

            return $purchaseOrder;
        });

        return redirect()
            ->route('pembelian.po.show', $purchaseOrder)
            ->with('success', "Purchase Order {$purchaseOrder->po_number} berhasil dibuat.");
    }

    public function show(PurchaseOrder $po): View
    {
        $relations = ['supplier', 'creator', 'approver', 'items'];
        if (Schema::hasTable('materials')) {
            $relations[] = 'items.material';
        }
        $po->load($relations);

        $goodsReceipts = Schema::hasTable('goods_receipts')
            ? DB::table('goods_receipts')
                ->where('purchase_order_id', $po->id)
                ->orderByDesc('received_date')
                ->get()
            : collect();

        return view('pembelian.po.show', [
            'purchaseOrder' => $po,
            'goodsReceipts' => $goodsReceipts,
        ]);
    }

    public function edit(PurchaseOrder $po): View
    {
        $this->ensureEditable($po);

        $po->load('items');

        $suppliers = Supplier::where(function ($query) use ($po) {
            $query->where('status', 'active')
                ->orWhere('id', $po->supplier_id);
        })
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $materialsAvailable = Schema::hasTable('materials');
        $materials = $materialsAvailable
            ? Material::orderBy('name')->get(['id', 'sku', 'name', 'unit', 'unit_cost'])
            : collect();

        return view('pembelian.po.edit', [
            'purchaseOrder' => $po,
            'suppliers' => $suppliers,
            'materials' => $materials,
            'materialsAvailable' => $materialsAvailable,
        ]);
    }

    public function update(Request $request, PurchaseOrder $po): RedirectResponse
    {
        $this->ensureEditable($po);
        $this->ensureMaterialsAvailable();

        $validated = $request->validate($this->rules($po->id));

        DB::transaction(function () use ($po, $validated) {
            $poNumber = filled($validated['po_number'] ?? null)
                ? trim((string) $validated['po_number'])
                : $po->po_number;

            $po->update([
                'po_number' => $poNumber,
                'supplier_id' => $validated['supplier_id'],
                'order_date' => $validated['order_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $po->items()->delete();
            $this->syncItems($po, $validated['items']);
        });

        return redirect()
            ->route('pembelian.po.show', $po)
            ->with('success', "Purchase Order {$po->po_number} berhasil diperbarui.");
    }

    public function destroy(PurchaseOrder $po): RedirectResponse
    {
        if ($po->hasGoodsReceipts()) {
            abort(409, 'Purchase Order yang sudah memiliki penerimaan barang (GRN) tidak dapat dihapus.');
        }

        if (! $po->isDraft()) {
            abort(409, 'Hanya Purchase Order berstatus Draft yang dapat dihapus.');
        }

        $poNumber = $po->po_number;

        DB::transaction(function () use ($po) {
            $po->items()->delete();
            $po->delete();
        });

        return redirect()
            ->route('pembelian.po.index')
            ->with('success', "Purchase Order {$poNumber} berhasil dihapus.");
    }

    public function submit(PurchaseOrder $po): RedirectResponse
    {
        if ($po->hasGoodsReceipts()) {
            abort(409, 'Purchase Order yang sudah memiliki penerimaan barang (GRN) tidak dapat diajukan kembali.');
        }

        if (! $po->isDraft()) {
            abort(409, 'Hanya Purchase Order berstatus Draft yang dapat diajukan untuk persetujuan.');
        }

        if (! $po->items()->exists()) {
            abort(409, 'Purchase Order harus memiliki minimal satu item bahan baku sebelum diajukan.');
        }

        DB::transaction(function () use ($po): void {
            $updated = PurchaseOrder::query()
                ->whereKey($po->getKey())
                ->where('status', PurchaseOrder::STATUS_DRAFT)
                ->update([
                    'status' => PurchaseOrder::STATUS_SUBMITTED,
                    'updated_at' => now(),
                ]);

            abort_unless($updated === 1, 409, 'Status Purchase Order sudah berubah dan tidak dapat diajukan.');
        });

        return redirect()
            ->route('pembelian.po.show', $po)
            ->with('success', "Purchase Order {$po->po_number} berhasil diajukan untuk persetujuan Admin.");
    }

    public function approve(Request $request, PurchaseOrder $po): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => [
                'nullable',
                'string',
                Rule::in([
                    PurchaseOrder::STATUS_APPROVED,
                    PurchaseOrder::STATUS_REJECTED,
                    'approve',
                    'reject',
                ]),
            ],
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($po->hasGoodsReceipts()) {
            abort(409, 'Purchase Order yang sudah memiliki penerimaan barang (GRN) tidak dapat diproses persetujuannya.');
        }

        if (! $po->isSubmitted()) {
            abort(409, 'Hanya Purchase Order berstatus Diajukan yang dapat diproses persetujuannya.');
        }

        $decision = $validated['decision'] ?? PurchaseOrder::STATUS_APPROVED;
        $targetStatus = in_array($decision, [PurchaseOrder::STATUS_REJECTED, 'reject'], true)
            ? PurchaseOrder::STATUS_REJECTED
            : PurchaseOrder::STATUS_APPROVED;

        $approvalNotes = isset($validated['approval_notes']) ? trim((string) $validated['approval_notes']) : '';
        $updatedNotes = $po->notes;
        if ($approvalNotes !== '') {
            $prefix = $targetStatus === PurchaseOrder::STATUS_REJECTED
                ? '[Alasan Penolakan]: '
                : '[Catatan Persetujuan]: ';
            $updatedNotes = filled($po->notes)
                ? $po->notes . "\n" . $prefix . $approvalNotes
                : $prefix . $approvalNotes;
        }

        DB::transaction(function () use ($po, $targetStatus, $updatedNotes): void {
            $updated = PurchaseOrder::query()
                ->whereKey($po->getKey())
                ->where('status', PurchaseOrder::STATUS_SUBMITTED)
                ->update([
                    'status' => $targetStatus,
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                    'notes' => $updatedNotes,
                    'updated_at' => now(),
                ]);

            abort_unless($updated === 1, 409, 'Status Purchase Order sudah berubah dan tidak dapat diproses.');
        });

        $message = $targetStatus === PurchaseOrder::STATUS_REJECTED
            ? "Purchase Order {$po->po_number} telah ditolak."
            : "Purchase Order {$po->po_number} berhasil disetujui.";

        return redirect()
            ->route('pembelian.po.show', $po)
            ->with('success', $message);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function syncItems(PurchaseOrder $purchaseOrder, array $items): void
    {
        $total = 0.0;

        foreach ($items as $item) {
            $qty = round((float) $item['qty'], 3);
            $unitPrice = round((float) $item['unit_price'], 2);
            $subtotal = round($qty * $unitPrice, 2);
            $total += $subtotal;

            $purchaseOrder->items()->create([
                'material_id' => (int) $item['material_id'],
                'qty' => number_format($qty, 3, '.', ''),
                'unit_price' => number_format($unitPrice, 2, '.', ''),
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'received_qty' => '0.000',
            ]);
        }

        $purchaseOrder->update([
            'total_amount' => number_format(round($total, 2), 2, '.', ''),
        ]);
    }

    private function ensureEditable(PurchaseOrder $po): void
    {
        if ($po->hasGoodsReceipts()) {
            abort(409, 'Purchase Order yang sudah memiliki penerimaan barang (GRN) tidak dapat diubah.');
        }

        if (! $po->isDraft()) {
            abort(409, 'Hanya Purchase Order berstatus Draft yang dapat diubah.');
        }
    }

    private function ensureMaterialsAvailable(): void
    {
        if (! Schema::hasTable('materials')) {
            abort(503, 'Data material bahan baku (FR-10) belum tersedia.');
        }
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'po_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('purchase_orders', 'po_number')->ignore($ignoreId),
            ],
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'order_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['required', 'integer', Rule::exists('materials', 'id')],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999999999.999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }
}
