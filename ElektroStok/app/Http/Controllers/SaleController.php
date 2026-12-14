<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientStockException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Penjualan (kasir). Controller sengaja tipis: seluruh aturan bisnis
 * (harga, stok, diskon, pembayaran) ada di App\Services\SaleService.
 */
class SaleController extends Controller
{
    public function __construct(private SaleService $sales)
    {
    }

    /** Riwayat penjualan + pencarian & filter. Kasir hanya melihat transaksinya sendiri. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isCashier = $user->hasRole(User::ROLE_KASIR);

        $term = QueryFilter::string($request, 'q');
        $status = QueryFilter::string($request, 'status', [Sale::STATUS_COMPLETED, Sale::STATUS_CANCELLED]);
        $method = QueryFilter::string($request, 'payment_method', array_keys(Sale::PAYMENT_METHODS));
        $cashierId = QueryFilter::int($request, 'user_id');
        $from = QueryFilter::date($request, 'start_date');
        $to = QueryFilter::date($request, 'end_date');

        $base = Sale::query()
            ->when($isCashier, fn ($query) => $query->where('user_id', $user->id))
            ->when(! $isCashier && $cashierId, fn ($query) => $query->where('user_id', $cashierId))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($method, fn ($query) => $query->where('payment_method', $method))
            ->search($term)
            ->betweenDates($from, $to);

        // Ringkasan untuk hasil filter (hanya transaksi yang tidak dibatalkan)
        $summary = (clone $base)
            ->completed()
            ->selectRaw('COUNT(*) as trx_count, COALESCE(SUM(total), 0) as revenue')
            ->first();

        $sales = (clone $base)
            ->with(['user', 'customer'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $cashiers = $isCashier
            ? collect()
            : User::query()->whereIn('role', [User::ROLE_ADMIN, User::ROLE_KASIR])->orderBy('name')->pluck('name', 'id');

        return view('sales.index', [
            'sales' => $sales,
            'summary' => $summary,
            'cashiers' => $cashiers,
            'paymentMethods' => Sale::PAYMENT_METHODS,
        ]);
    }

    /** Halaman kasir (POS). Data produk dikirim sebagai JSON untuk pencarian cepat di browser. */
    public function create(Request $request): View
    {
        $products = Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'brand', 'selling_price', 'stock']);

        $posData = [
            'products' => $products->map(fn ($product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'brand' => $product->brand,
                'price' => $product->selling_price,
                'stock' => $product->stock,
            ])->values(),
            // Bila simpan gagal (mis. stok kurang), keranjang diisi ulang dari input sebelumnya
            'initialItems' => collect($request->old('items', []))
                ->filter(fn ($row) => is_array($row))
                ->map(fn ($row) => [
                    'product_id' => (int) ($row['product_id'] ?? 0),
                    'quantity' => (int) ($row['quantity'] ?? 1),
                ])
                ->values(),
        ];

        return view('sales.create', [
            'posData' => $posData,
            'customers' => Customer::query()->orderBy('name')->pluck('name', 'id'),
            'paymentMethods' => Sale::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'payment_method' => ['required', Rule::in(array_keys(Sale::PAYMENT_METHODS))],
            'discount' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'paid_amount' => ['nullable', 'integer', 'min:0', 'max:99999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        try {
            $sale = $this->sales->create($request->user(), $data);
        } catch (InsufficientStockException|BusinessRuleException $e) {
            // Input dikembalikan ke form (termasuk isi keranjang) beserta pesan penyebabnya
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)
            ->with('success', 'Penjualan '.$sale->invoice_no.' berhasil disimpan.');
    }

    /** Detail transaksi sekaligus tampilan invoice yang bisa dicetak. */
    public function show(Request $request, Sale $sale): View
    {
        $this->ensureCanView($request->user(), $sale);

        $sale->load(['items.product', 'user', 'customer', 'canceller']);

        return view('sales.show', compact('sale'));
    }

    /** Pembatalan penjualan (hanya Administrator; dibatasi di routes/web.php). */
    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:200'],
        ]);

        try {
            $this->sales->cancel($sale, $request->user(), $data['cancel_reason']);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)
            ->with('success', 'Penjualan '.$sale->invoice_no.' dibatalkan dan stok barang sudah dikembalikan.');
    }

    /** Kasir hanya boleh membuka transaksi miliknya sendiri. */
    private function ensureCanView(User $user, Sale $sale): void
    {
        abort_if(
            $user->hasRole(User::ROLE_KASIR) && (int) $sale->user_id !== (int) $user->id,
            403,
            'Anda hanya dapat melihat transaksi penjualan milik Anda sendiri.'
        );
    }
}
