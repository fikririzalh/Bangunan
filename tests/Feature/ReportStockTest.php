<?php

use App\Models\Product;

test('guest is redirected to login from the stock report', function () {
    $this->get(route('admin.reports.stock'))->assertRedirect(route('login'));
});

test('kasir and pemilik can open the stock report', function () {
    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)->get(route('admin.reports.stock'))->assertOk();
    }
});

test('the report says so when no item has its stock counted', function () {
    $this->actingAs(buatKasir())
        ->get(route('admin.reports.stock'))
        ->assertSee('Belum ada barang yang stoknya dihitung.');
});

test('the report lists items with their stock in the base unit', function () {
    siapkanSemen();

    $this->actingAs(buatKasir())
        ->get(route('admin.reports.stock'))
        ->assertSee('Semen Contoh')
        ->assertSee('SMN-001')
        ->assertSee('2.500 kg');
});

test('items whose stock is not counted are left out and mentioned', function () {
    siapkanSemen();
    siapkanPasir();

    $this->actingAs(buatKasir())
        ->get(route('admin.reports.stock'))
        ->assertSee('Semen Contoh')
        ->assertDontSee('Pasir Contoh')
        ->assertSee('1 barang lain stoknya tidak dihitung');
});

test('empty and negative stock are marked', function () {
    Product::factory()->create(['name' => 'Barang Habis', 'stock' => 0, 'track_stock' => true]);
    Product::factory()->create(['name' => 'Barang Minus', 'stock' => -3, 'track_stock' => true]);
    Product::factory()->create(['name' => 'Barang Aman', 'stock' => 10, 'track_stock' => true]);

    $response = $this->actingAs(buatKasir())->get(route('admin.reports.stock'));

    $response->assertSee('Habis')
        ->assertSee('Minus, perlu dicek');

    expect($response->viewData('emptyCount'))->toBe(1)
        ->and($response->viewData('negativeCount'))->toBe(1)
        ->and($response->viewData('trackedCount'))->toBe(3);
});

test('the empty tab lists only empty and negative items, the lowest first', function () {
    Product::factory()->create(['name' => 'Barang Habis', 'stock' => 0, 'track_stock' => true]);
    Product::factory()->create(['name' => 'Barang Minus', 'stock' => -3, 'track_stock' => true]);
    Product::factory()->create(['name' => 'Barang Aman', 'stock' => 10, 'track_stock' => true]);

    $this->actingAs(buatKasir())
        ->get(route('admin.reports.stock', ['tampil' => 'habis']))
        ->assertSeeInOrder(['Barang Minus', 'Barang Habis'])
        ->assertDontSee('Barang Aman');
});

test('the empty tab says so when everything is in stock', function () {
    Product::factory()->create(['name' => 'Barang Aman', 'stock' => 10, 'track_stock' => true]);

    $this->actingAs(buatKasir())
        ->get(route('admin.reports.stock', ['tampil' => 'habis']))
        ->assertSee('Tidak ada barang yang habis atau minus.');
});

test('an unknown tab falls back to the whole list', function () {
    Product::factory()->create(['name' => 'Barang Aman', 'stock' => 10, 'track_stock' => true]);

    $this->actingAs(buatKasir())
        ->get(route('admin.reports.stock', ['tampil' => 'apa-saja']))
        ->assertSee('Barang Aman');
});

test('the list is split into pages of fifty', function () {
    Product::factory()->count(55)->create(['track_stock' => true]);

    $response = $this->actingAs(buatKasir())->get(route('admin.reports.stock'));

    expect($response->viewData('products'))->toHaveCount(50)
        ->and($response->viewData('products')->total())->toBe(55);
});

test('fractional stock is shown without trailing zeros', function () {
    Product::factory()->create(['name' => 'Kabel Contoh', 'base_unit' => 'meter', 'stock' => 12.5, 'track_stock' => true]);

    $this->actingAs(buatKasir())
        ->get(route('admin.reports.stock'))
        ->assertSee('12,5 meter');
});
