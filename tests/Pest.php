<?php

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\User;
use App\Services\SaleService;
use App\Services\SupplierBillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Fungsi pembantu untuk semua tes
|--------------------------------------------------------------------------
*/

function buatKasir(): User
{
    return User::factory()->create(['role' => User::ROLE_KASIR]);
}

function buatPemilik(): User
{
    return User::factory()->create(['role' => User::ROLE_PEMILIK]);
}

/**
 * Barang dengan satu satuan jual. Isi bawaan boleh ditimpa.
 *
 * @param  array<string, mixed>  $barang
 * @param  array<string, mixed>  $satuan
 */
function buatBarang(array $barang = [], array $satuan = []): Product
{
    $product = Product::factory()->create($barang);

    ProductUnit::factory()->for($product)->create($satuan);

    return $product;
}

/**
 * Semen contoh: stok 2.500 kg, dijual per sak (50 kg), kresek (5 kg), dan kg.
 * Angka hanya untuk tes, bukan harga toko.
 *
 * @return array{product: Product, sak: int, kresek: int, kg: int}
 */
function siapkanSemen(): array
{
    $semen = Product::factory()->create([
        'code' => 'SMN-001',
        'name' => 'Semen Contoh',
        'base_unit' => 'kg',
        'stock' => 2500,
    ]);

    $sak = $semen->units()->create(['name' => 'sak', 'qty_in_base' => 50, 'price' => 77000]);
    $kresek = $semen->units()->create(['name' => 'kresek', 'qty_in_base' => 5, 'price' => 13000]);
    $kg = $semen->units()->create(['name' => 'kg', 'qty_in_base' => 1, 'price' => 1540]);

    return ['product' => $semen, 'sak' => $sak->id, 'kresek' => $kresek->id, 'kg' => $kg->id];
}

/**
 * Pasir contoh: stoknya tidak dihitung, dijual per seperempat kolbak.
 */
function siapkanPasir(): int
{
    $pasir = Product::factory()->create(['name' => 'Pasir Contoh', 'base_unit' => 'kolbak', 'stock' => 0, 'track_stock' => false]);

    return $pasir->units()->create(['name' => 'seperempat', 'qty_in_base' => 0.25, 'price' => 100000])->id;
}

/**
 * Isian formulir nota yang sah. Isi bawaan boleh ditimpa.
 *
 * @param  array<int, array<string, mixed>>  $lines
 * @param  array<string, mixed>  $timpa
 * @return array<string, mixed>
 */
function isianNota(array $lines, int $paid, array $timpa = []): array
{
    return array_merge(['lines' => $lines, 'paid' => $paid], $timpa);
}

/**
 * Membuat nota lewat SaleService (seperti kasir menekan Simpan) untuk bahan tes.
 *
 * @param  array{product: Product, sak: int, kresek: int, kg: int}  $semen
 */
function buatNotaSemen(array $semen, int $sak, int $paid, ?int $customerId = null, ?string $dueDate = null): Sale
{
    return app(SaleService::class)->create(buatPemilik(), array_filter([
        'lines' => [['product_unit_id' => $semen['sak'], 'quantity' => (string) $sak]],
        'paid' => $paid,
        'customer_id' => $customerId,
        'due_date' => $dueDate,
    ], fn ($value) => $value !== null));
}

/**
 * Mencatat bon supplier lewat SupplierBillService (seperti kasir menekan Simpan) untuk bahan tes.
 * Angka hanya untuk tes, bukan data toko.
 *
 * @param  array<string, mixed>  $timpa
 */
function buatBon(int $amount, ?Supplier $supplier = null, ?string $dueDate = null, array $timpa = []): SupplierBill
{
    return app(SupplierBillService::class)->create(buatKasir(), array_merge([
        'supplier_id' => $supplier?->id,
        'bill_date' => now()->toDateString(),
        'amount' => $amount,
        'due_date' => $dueDate,
    ], $timpa));
}

/**
 * Nota pada waktu tertentu, dengan satu pembayaran pada waktu yang sama (kalau dibayar > 0).
 * Untuk tes laporan. Angka hanya untuk tes, bukan data toko.
 */
function buatNotaPada(string $waktu, int $total, int $dibayar = 0, string $metode = 'tunai', ?int $customerId = null, ?string $dueDate = null): Sale
{
    $nota = Sale::factory()->create([
        'sold_at' => $waktu,
        'total' => $total,
        'customer_id' => $customerId,
        'due_date' => $dueDate,
    ]);

    if ($dibayar > 0) {
        $nota->payments()->create([
            'user_id' => buatKasir()->id,
            'amount' => $dibayar,
            'method' => $metode,
            'paid_at' => $waktu,
        ]);
    }

    return $nota;
}
