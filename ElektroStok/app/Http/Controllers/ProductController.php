<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    /** Daftar produk + pencarian + filter kategori/status stok/status aktif. */
    public function index(Request $request): View
    {
        $products = Product::with('category')
            ->search($request->q)
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->category_id))
            ->when($request->stock_status === 'habis', fn ($query) => $query->outOfStock())
            ->when($request->stock_status === 'menipis', fn ($query) => $query->lowStock())
            ->when($request->stock_status === 'aman', fn ($query) => $query->safeStock())
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->status === 'aktif'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->pluck('name', 'id');

        return view('products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        return view('products.form', [
            'product' => new Product(['min_stock' => 5, 'warranty_months' => 12, 'is_active' => true]),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request, StockService $stockService): RedirectResponse
    {
        $this->normalizeSku($request);

        $data = $request->validate($this->rules() + [
            // Stok awal hanya diisi saat produk dibuat. Selanjutnya stok berubah lewat transaksi (penjualan, pembelian, penyesuaian).
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        // Produk dan catatan saldo awal stok (kartu stok) disimpan bersama dalam satu transaksi database
        DB::transaction(function () use ($data, $stockService, $request) {
            $product = Product::create($data);

            if ($product->stock > 0) {
                $stockService->recordOpening($product, $request->user()->id);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $product): View
    {
        $product->load('category');

        return view('products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        return view('products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->normalizeSku($request);

        // Field 'stok' sengaja tidak divalidasi/di-update di sini: stok tidak boleh diubah langsung lewat form.
        $data = $request->validate($this->rules($product));
        $data['is_active'] = $request->boolean('is_active');

        $product->update($data);

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        try {
            $product->delete();
        } catch (QueryException $e) {
            // Produk yang sudah pernah dipakai di transaksi tidak boleh dihapus (foreign key)
            return back()->with('error', 'Produk tidak dapat dihapus karena sudah memiliki riwayat transaksi. Nonaktifkan produk saja.');
        }

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    /** Aturan validasi dipakai bersama oleh store() dan update(). */
    private function rules(?Product $product = null): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product)],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'purchase_price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'selling_price' => ['required', 'integer', 'min:0', 'max:999999999', 'gte:purchase_price'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:120'],
        ];
    }

    /** SKU selalu disimpan huruf besar tanpa spasi di pinggir. */
    private function normalizeSku(Request $request): void
    {
        $request->merge(['sku' => strtoupper(trim((string) $request->input('sku')))]);
    }
}
