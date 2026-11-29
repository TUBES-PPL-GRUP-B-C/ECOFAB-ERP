<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->when($request->cari, function ($q, $cari) {
                $q->where(function ($s) use ($cari) {
                    $s->where('sku', 'like', "%{$cari}%")
                      ->orWhere('name', 'like', "%{$cari}%")
                      ->orWhere('category', 'like', "%{$cari}%");
                });
            })
            ->when($request->category, fn ($q, $cat) => $q->where('category', $cat))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('produksi.produk.index', compact('products'));
    }

    public function create(): View
    {
        return view('produksi.produk.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('products', 'public');
        }

        Product::create($validated);

        return redirect()
            ->route('produksi.produk.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $produk): View
    {
        $produk->load('greenBoms');

        return view('produksi.produk.show', ['product' => $produk]);
    }

    public function edit(Product $produk): View
    {
        return view('produksi.produk.edit', ['product' => $produk]);
    }

    public function update(Request $request, Product $produk): RedirectResponse
    {
        $validated = $request->validate($this->rules($produk->id));

        if ($request->hasFile('photo')) {
            if ($produk->photo) {
                Storage::disk('public')->delete($produk->photo);
            }
            $validated['photo'] = $request->file('photo')->store('products', 'public');
        }

        $produk->update($validated);

        return redirect()
            ->route('produksi.produk.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $produk): RedirectResponse
    {
        if ($produk->greenBoms()->exists()) {
            abort(409, 'Produk yang memiliki Green BoM tidak dapat dihapus.');
        }

        if ($produk->photo) {
            Storage::disk('public')->delete($produk->photo);
        }

        $produk->delete();

        return redirect()
            ->route('produksi.produk.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'sku'           => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'name'          => ['required', 'string', 'max:150'],
            'category'      => ['nullable', 'string', 'max:60'],
            'unit'          => ['required', 'string', 'max:30'],
            'photo'         => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'description'   => ['nullable', 'string', 'max:1000'],
        ];
    }
}
