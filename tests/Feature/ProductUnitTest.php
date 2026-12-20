<?php

// ---------- Akses ----------

test('guest is redirected to login from the unit pages', function () {
    $barang = buatBarang();
    $satuan = $barang->units->first();

    $this->get(route('admin.products.units.create', $barang))->assertRedirect(route('login'));
    $this->get(route('admin.products.units.edit', [$barang, $satuan]))->assertRedirect(route('login'));
});

test('kasir cannot open the unit pages', function () {
    $barang = buatBarang();
    $satuan = $barang->units->first();
    $kasir = buatKasir();

    $this->actingAs($kasir)->get(route('admin.products.units.create', $barang))->assertForbidden();
    $this->actingAs($kasir)->get(route('admin.products.units.edit', [$barang, $satuan]))->assertForbidden();
});

test('kasir cannot add a unit or change a price', function () {
    $barang = buatBarang([], ['name' => 'sak', 'qty_in_base' => 50, 'price' => 77000]);
    $satuan = $barang->units->first();
    $kasir = buatKasir();

    $this->actingAs($kasir)
        ->post(route('admin.products.units.store', $barang), ['name' => 'kg', 'qty_in_base' => 1, 'price' => 1500])
        ->assertForbidden();

    $this->actingAs($kasir)
        ->put(route('admin.products.units.update', [$barang, $satuan]), ['name' => 'sak', 'qty_in_base' => 50, 'price' => 1])
        ->assertForbidden();

    expect($barang->units()->count())->toBe(1)
        ->and($satuan->fresh()->price)->toBe(77000);
});

// ---------- Tambah dan ubah satuan ----------

test('pemilik can open the add unit page and the edit unit page', function () {
    $barang = buatBarang();
    $satuan = $barang->units->first();
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->get(route('admin.products.units.create', $barang))->assertOk();
    $this->actingAs($pemilik)->get(route('admin.products.units.edit', [$barang, $satuan]))->assertOk();
});

test('pemilik can add another unit to a product', function () {
    $barang = buatBarang(['base_unit' => 'kg'], ['name' => 'sak', 'qty_in_base' => 50, 'price' => 77000]);

    $this->actingAs(buatPemilik())
        ->post(route('admin.products.units.store', $barang), [
            'name' => 'kresek',
            'qty_in_base' => '5',
            'price' => '13000',
        ])
        ->assertRedirect(route('admin.products.edit', $barang));

    $kresek = $barang->units()->where('name', 'kresek')->firstOrFail();

    expect($barang->units()->count())->toBe(2)
        ->and((float) $kresek->qty_in_base)->toBe(5.0)
        ->and($kresek->price)->toBe(13000);
});

test('pemilik can change the price of a unit', function () {
    $barang = buatBarang([], ['name' => 'sak', 'qty_in_base' => 50, 'price' => 77000]);
    $satuan = $barang->units->first();

    $this->actingAs(buatPemilik())
        ->put(route('admin.products.units.update', [$barang, $satuan]), [
            'name' => 'sak',
            'qty_in_base' => '50',
            'price' => '79000',
        ])
        ->assertRedirect(route('admin.products.edit', $barang));

    expect($satuan->fresh()->price)->toBe(79000);
});

test('a unit name cannot be used twice in the same product', function () {
    $barang = buatBarang([], ['name' => 'sak']);

    $this->actingAs(buatPemilik())
        ->post(route('admin.products.units.store', $barang), [
            'name' => 'sak',
            'qty_in_base' => '1',
            'price' => '1000',
        ])
        ->assertSessionHasErrors('name');

    expect($barang->units()->count())->toBe(1);
});

test('the same unit name may exist in another product', function () {
    buatBarang([], ['name' => 'sak']);
    $lain = buatBarang([], ['name' => 'kg']);

    $this->actingAs(buatPemilik())
        ->post(route('admin.products.units.store', $lain), [
            'name' => 'sak',
            'qty_in_base' => '40',
            'price' => '60000',
        ])
        ->assertSessionHasNoErrors();

    expect($lain->units()->count())->toBe(2);
});

test('saving a unit with its own name is allowed', function () {
    $barang = buatBarang([], ['name' => 'sak', 'price' => 77000]);
    $satuan = $barang->units->first();

    $this->actingAs(buatPemilik())
        ->put(route('admin.products.units.update', [$barang, $satuan]), [
            'name' => 'sak',
            'qty_in_base' => '50',
            'price' => '78000',
        ])
        ->assertSessionHasNoErrors();

    expect($satuan->fresh()->price)->toBe(78000);
});

test('wrong numbers are rejected when changing a unit', function (string $kolom, string $nilai) {
    $barang = buatBarang([], ['name' => 'sak', 'qty_in_base' => 50, 'price' => 77000]);
    $satuan = $barang->units->first();
    $isian = array_merge(['name' => 'sak', 'qty_in_base' => '50', 'price' => '77000'], [$kolom => $nilai]);

    $this->actingAs(buatPemilik())
        ->put(route('admin.products.units.update', [$barang, $satuan]), $isian)
        ->assertSessionHasErrors($kolom);

    expect($satuan->fresh()->price)->toBe(77000);
})->with([
    'price with cents' => ['price', '1500.5'],
    'negative price' => ['price', '-1'],
    'unit content zero' => ['qty_in_base', '0'],
    'unit content with four decimals' => ['qty_in_base', '0.2501'],
    'name left empty' => ['name', ''],
]);

test('a unit of another product cannot be reached through this product', function () {
    $barang = buatBarang();
    $lain = buatBarang();
    $satuanLain = $lain->units->first();
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)
        ->get(route('admin.products.units.edit', [$barang, $satuanLain]))
        ->assertNotFound();

    $this->actingAs($pemilik)
        ->put(route('admin.products.units.update', [$barang, $satuanLain]), [
            'name' => 'diubah',
            'qty_in_base' => '1',
            'price' => '1',
        ])
        ->assertNotFound();

    expect($satuanLain->fresh()->name)->not->toBe('diubah');
});
