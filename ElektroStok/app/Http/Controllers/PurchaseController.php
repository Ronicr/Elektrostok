<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pembelian / barang masuk dari supplier (Administrator & Petugas Gudang). */
class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases)
    {
    }

    public function index(Request $request): View
    {
        $term = QueryFilter::string($request, 'q');
        $supplierId = QueryFilter::int($request, 'supplier_id');
        $from = QueryFilter::date($request, 'start_date');
        $to = QueryFilter::date($request, 'end_date');

        $base = Purchase::query()
            ->when($supplierId, fn ($query) => $query->where('supplier_id', $supplierId))
            ->search($term)
            ->betweenDates($from, $to);

        $summary = (clone $base)
            ->selectRaw('COUNT(*) as trx_count, COALESCE(SUM(total), 0) as spending')
            ->first();

        $purchases = (clone $base)
            ->with(['supplier', 'user'])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $suppliers = Supplier::query()->orderBy('name')->pluck('name', 'id');

        return view('purchases.index', compact('purchases', 'summary', 'suppliers'));
    }

    public function create(Request $request): View
    {
        $products = Product::query()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'stock', 'purchase_price']);

        $purchaseData = [
            'products' => $products->map(fn ($product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'stock' => $product->stock,
                'price' => $product->purchase_price,
            ])->values(),
            // Bila simpan gagal, baris barang diisi ulang dari input sebelumnya
            'initialItems' => collect($request->old('items', []))
                ->filter(fn ($row) => is_array($row))
                ->map(fn ($row) => [
                    'product_id' => (int) ($row['product_id'] ?? 0),
                    'quantity' => (int) ($row['quantity'] ?? 1),
                    'price' => (int) ($row['purchase_price'] ?? 0),
                ])
                ->values(),
        ];

        return view('purchases.create', [
            'purchaseData' => $purchaseData,
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.purchase_price' => ['required', 'integer', 'min:0', 'max:999999999'],
        ]);

        try {
            $purchase = $this->purchases->create($request->user(), $data);
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $redirect = redirect()->route('purchases.show', $purchase)
            ->with('success', 'Pembelian '.$purchase->reference_no.' berhasil disimpan. Stok produk sudah bertambah.');

        // Peringatan bila harga beli baru melampaui harga jual (margin negatif)
        $risky = $purchase->items
            ->filter(fn ($item) => $item->purchase_price > $item->product->selling_price)
            ->map(fn ($item) => $item->product->name);

        if ($risky->isNotEmpty()) {
            $redirect->with('warning', 'Periksa harga jual: harga beli melebihi harga jual pada '.$risky->implode(', ').'.');
        }

        return $redirect;
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['items.product', 'supplier', 'user']);

        return view('purchases.show', compact('purchase'));
    }
}
