<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Manajemen stok: ringkasan stok, penyesuaian (stok opname), dan kartu stok. */
class StockController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** Ringkasan stok seluruh produk beserta nilai persediaan. */
    public function index(Request $request): View
    {
        $term = QueryFilter::string($request, 'q');
        $categoryId = QueryFilter::int($request, 'category_id');
        $status = QueryFilter::string($request, 'stock_status', ['aman', 'menipis', 'habis']);

        $base = Product::query()
            ->search($term)
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($status === 'habis', fn ($query) => $query->outOfStock())
            ->when($status === 'menipis', fn ($query) => $query->lowStock())
            ->when($status === 'aman', fn ($query) => $query->safeStock());

        $summary = (clone $base)
            ->selectRaw('COUNT(*) as product_count, COALESCE(SUM(stock), 0) as unit_total, COALESCE(SUM(stock * purchase_price), 0) as stock_value')
            ->first();

        $products = (clone $base)
            ->with('category')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->pluck('name', 'id');

        return view('stock.index', compact('products', 'summary', 'categories'));
    }

    /** Formulir penyesuaian stok. */
    public function adjust(Request $request): View
    {
        $options = Product::query()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'stock'])
            ->mapWithKeys(fn ($product) => [$product->id => $product->sku.' - '.$product->name.' (stok sistem: '.$product->stock.')']);

        return view('stock.adjust', [
            'options' => $options,
            'selected' => QueryFilter::int($request, 'product_id'),
        ]);
    }

    public function storeAdjustment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'new_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['required', 'string', 'min:5', 'max:200'],
        ]);

        try {
            $movement = $this->stock->adjustTo(
                (int) $data['product_id'],
                (int) $data['new_stock'],
                $request->user()->id,
                $data['notes']
            );
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('stock.movements', ['product_id' => $movement->product_id])
            ->with('success', 'Stok berhasil disesuaikan menjadi '.$movement->stock_after.' unit.');
    }

    /** Kartu stok: riwayat semua perubahan stok (bisa difilter per produk). */
    public function movements(Request $request): View
    {
        $productId = QueryFilter::int($request, 'product_id');
        $type = QueryFilter::string($request, 'type', array_keys(StockMovement::TYPES));
        $from = QueryFilter::date($request, 'start_date');
        $to = QueryFilter::date($request, 'end_date');

        $movements = StockMovement::query()
            ->with(['product', 'user'])
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to->copy()->endOfDay()))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $products = Product::query()
            ->orderBy('name')
            ->get(['id', 'sku', 'name'])
            ->mapWithKeys(fn ($product) => [$product->id => $product->sku.' - '.$product->name]);

        $product = $productId ? Product::query()->find($productId) : null;

        return view('stock.movements', compact('movements', 'products', 'product'));
    }
}
