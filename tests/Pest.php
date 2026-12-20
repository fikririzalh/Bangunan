<?php

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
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
