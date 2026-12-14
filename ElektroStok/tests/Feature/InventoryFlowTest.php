<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientStockException;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian alur inti Increment 2: penjualan, pembelian, stok, pembatalan, dan hak akses.
 *
 * Memakai database SQLite in-memory (lihat phpunit.xml), sehingga TIDAK menyentuh database XAMPP Anda.
 * Bila muncul "could not find driver", aktifkan extension=pdo_sqlite dan extension=sqlite3 di php.ini.
 */
class InventoryFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $cashier;
    private User $warehouse;
    private Product $laptop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser('admin', 'admin@uji.test');
        $this->cashier = $this->makeUser('kasir', 'kasir@uji.test');
        $this->warehouse = $this->makeUser('gudang', 'gudang@uji.test');

        $category = Category::create(['name' => 'Laptop Uji']);

        $this->laptop = Product::create([
            'category_id' => $category->id,
            'sku' => 'TST-LPT-001',
            'name' => 'Laptop Uji',
            'brand' => 'Uji',
            'purchase_price' => 5000000,
            'selling_price' => 6000000,
            'stock' => 10,
            'min_stock' => 2,
            'warranty_months' => 12,
            'is_active' => true,
        ]);
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => 'Pengguna '.$role,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    /** Jual $quantity unit laptop uji; $overrides menimpa data standar. */
    private function sell(User $cashier, int $quantity, array $overrides = []): Sale
    {
        return app(SaleService::class)->create($cashier, array_merge([
            'payment_method' => 'qris',
            'items' => [['product_id' => $this->laptop->id, 'quantity' => $quantity]],
        ], $overrides));
    }

    /* ----------------------------- Penjualan ----------------------------- */

    public function test_sale_reduces_stock_and_writes_stock_card(): void
    {
        $sale = $this->sell($this->cashier, 2, [
            'payment_method' => 'tunai',
            'discount' => 100000,
            'paid_amount' => 12000000,
        ]);

        $this->assertSame(12000000, $sale->subtotal);
        $this->assertSame(11900000, $sale->total);
        $this->assertSame(100000, $sale->change_amount);
        $this->assertSame('INV-'.now()->format('Ymd').'-0001', $sale->invoice_no);
        $this->assertSame(8, $this->laptop->fresh()->stock);

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $this->laptop->id,
            'quantity' => 2,
            'price' => 6000000,
            'cost_price' => 5000000,
            'subtotal' => 12000000,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->laptop->id,
            'type' => 'sale',
            'quantity' => -2,
            'stock_before' => 10,
            'stock_after' => 8,
            'reference_no' => $sale->invoice_no,
        ]);
    }

    public function test_invoice_numbers_increase_within_the_same_day(): void
    {
        $first = $this->sell($this->cashier, 1);
        $second = $this->sell($this->cashier, 1);

        $this->assertStringEndsWith('-0001', $first->invoice_no);
        $this->assertStringEndsWith('-0002', $second->invoice_no);
    }

    public function test_sale_is_rejected_when_stock_is_not_enough(): void
    {
        try {
            $this->sell($this->cashier, 11);
            $this->fail('Seharusnya InsufficientStockException dilempar.');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('Laptop Uji', $e->getMessage());
        }

        // Semua perubahan dibatalkan: stok utuh, tidak ada penjualan, tidak ada kartu stok
        $this->assertSame(10, $this->laptop->fresh()->stock);
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_sale_business_rules_are_enforced(): void
    {
        // Diskon melebihi subtotal
        try {
            $this->sell($this->cashier, 1, ['discount' => 7000000]);
            $this->fail('Diskon berlebih seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('Diskon', $e->getMessage());
        }

        // Tunai tetapi uang yang diterima kurang
        try {
            $this->sell($this->cashier, 1, ['payment_method' => 'tunai', 'paid_amount' => 1000]);
            $this->fail('Uang kurang seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('kurang', $e->getMessage());
        }

        // Produk nonaktif tidak boleh dijual
        $this->laptop->update(['is_active' => false]);
        try {
            $this->sell($this->cashier, 1);
            $this->fail('Produk nonaktif seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('nonaktif', $e->getMessage());
        }

        $this->assertSame(10, $this->laptop->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_cancelling_a_sale_restores_stock_only_once(): void
    {
        $sale = $this->sell($this->cashier, 3);
        $this->assertSame(7, $this->laptop->fresh()->stock);

        app(SaleService::class)->cancel($sale, $this->admin, 'Salah input barang');

        $this->assertSame(10, $this->laptop->fresh()->stock);
        $this->assertSame('cancelled', $sale->fresh()->status);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->laptop->id,
            'type' => 'sale_cancel',
            'quantity' => 3,
            'stock_before' => 7,
            'stock_after' => 10,
        ]);

        // Pembatalan kedua harus ditolak
        $this->expectException(BusinessRuleException::class);
        app(SaleService::class)->cancel($sale, $this->admin, 'Dibatalkan lagi');
    }

    /* ----------------------------- Pembelian & stok ----------------------------- */

    public function test_purchase_adds_stock_and_updates_purchase_price(): void
    {
        $supplier = Supplier::create(['name' => 'Supplier Uji']);

        $purchase = app(PurchaseService::class)->create($this->warehouse, [
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-01',
            'items' => [['product_id' => $this->laptop->id, 'quantity' => 5, 'purchase_price' => 5200000]],
        ]);

        $this->assertSame('PO-20261201-0001', $purchase->reference_no);
        $this->assertSame(26000000, $purchase->total);

        $product = $this->laptop->fresh();
        $this->assertSame(15, $product->stock);
        $this->assertSame(5200000, $product->purchase_price);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->laptop->id,
            'type' => 'purchase',
            'quantity' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
            'reference_no' => 'PO-20261201-0001',
        ]);
    }

    public function test_stock_adjustment_records_the_difference(): void
    {
        $movement = app(StockService::class)->adjustTo($this->laptop->id, 7, $this->warehouse->id, 'Hasil stok opname');

        $this->assertSame(-3, $movement->quantity);
        $this->assertSame(10, $movement->stock_before);
        $this->assertSame(7, $movement->stock_after);
        $this->assertSame(7, $this->laptop->fresh()->stock);

        // Stok fisik sama dengan stok sistem -> tidak ada yang disimpan
        $this->expectException(BusinessRuleException::class);
        app(StockService::class)->adjustTo($this->laptop->id, 7, $this->warehouse->id, 'Sama lagi');
    }

    public function test_new_product_with_initial_stock_gets_an_opening_balance(): void
    {
        $response = $this->actingAs($this->warehouse)->post(route('products.store'), [
            'category_id' => $this->laptop->category_id,
            'sku' => 'tst-new-001',
            'name' => 'Produk Baru Uji',
            'purchase_price' => 1000,
            'selling_price' => 2000,
            'stock' => 5,
            'min_stock' => 1,
            'warranty_months' => 0,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'TST-NEW-001')->firstOrFail();
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'opening',
            'quantity' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
        ]);
    }

    /* ----------------------------- Lewat browser (HTTP) ----------------------------- */

    public function test_pos_form_saves_a_sale(): void
    {
        $response = $this->actingAs($this->cashier)->post(route('sales.store'), [
            'payment_method' => 'qris',
            'discount' => 0,
            'items' => [['product_id' => $this->laptop->id, 'quantity' => 1]],
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));
        $this->assertSame(9, $this->laptop->fresh()->stock);
        $this->assertEquals($this->cashier->id, $sale->user_id);
    }

    public function test_pos_form_rejects_overselling(): void
    {
        $response = $this->actingAs($this->cashier)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'payment_method' => 'qris',
                'items' => [['product_id' => $this->laptop->id, 'quantity' => 99]],
            ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHas('error');
        $this->assertSame(10, $this->laptop->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_role_access_rules(): void
    {
        $this->actingAs($this->cashier)->get(route('purchases.index'))->assertForbidden();
        $this->actingAs($this->cashier)->get(route('stock.index'))->assertForbidden();
        $this->actingAs($this->warehouse)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($this->warehouse)->get(route('purchases.index'))->assertOk();
        $this->actingAs($this->cashier)->get(route('sales.create'))->assertOk();
    }

    public function test_cashier_only_sees_own_sales_and_only_admin_can_cancel(): void
    {
        $otherCashier = $this->makeUser('kasir', 'kasir2@uji.test');
        $sale = $this->sell($otherCashier, 1);

        $this->actingAs($this->cashier)->get(route('sales.show', $sale))->assertForbidden();
        $this->actingAs($otherCashier)->get(route('sales.show', $sale))->assertOk()->assertSee($sale->invoice_no);
        $this->actingAs($this->admin)->get(route('sales.show', $sale))->assertOk();

        // Kasir tidak boleh membatalkan; Administrator boleh
        $this->actingAs($otherCashier)
            ->post(route('sales.cancel', $sale), ['cancel_reason' => 'Coba membatalkan'])
            ->assertForbidden();
        $this->assertSame('completed', $sale->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('sales.cancel', $sale), ['cancel_reason' => 'Pelanggan batal'])
            ->assertRedirect(route('sales.show', $sale));
        $this->assertSame('cancelled', $sale->fresh()->status);
        $this->assertSame(10, $this->laptop->fresh()->stock);
    }

    public function test_cashier_list_contains_only_own_sales(): void
    {
        $otherCashier = $this->makeUser('kasir', 'kasir2@uji.test');
        $mine = $this->sell($this->cashier, 1);
        $theirs = $this->sell($otherCashier, 1);

        $this->actingAs($this->cashier)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($mine->invoice_no)
            ->assertDontSee($theirs->invoice_no);
    }

    public function test_main_pages_render_for_admin(): void
    {
        $this->sell($this->cashier, 1); // beri data agar tabel terisi

        foreach (['dashboard', 'sales.index', 'sales.create', 'purchases.index', 'purchases.create', 'stock.index', 'stock.adjust', 'stock.movements'] as $name) {
            $this->actingAs($this->admin)->get(route($name))->assertOk();
        }
    }

    public function test_list_pages_ignore_malformed_filters(): void
    {
        $this->actingAs($this->admin)
            ->get(route('sales.index', ['status' => ['x'], 'start_date' => 'bukan-tanggal', 'user_id' => 'abc']))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('stock.movements', ['type' => ['x'], 'end_date' => '2026-02-31']))
            ->assertOk();
    }

    /* ----------------------------- Seeder ----------------------------- */

    public function test_database_seeder_builds_consistent_demo_data(): void
    {
        $this->seed();

        $this->assertGreaterThan(0, Sale::count());
        $this->assertSame(0, Product::where('stock', '<', 0)->count());

        // Kartu stok konsisten: stok produk = stok akhir pada pergerakan terakhirnya
        foreach (Product::all() as $product) {
            $last = StockMovement::where('product_id', $product->id)->orderByDesc('id')->first();

            if ($last) {
                $this->assertSame($product->stock, $last->stock_after, 'Kartu stok tidak cocok untuk '.$product->sku);
            }
        }
    }
}
