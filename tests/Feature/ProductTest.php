<?php

use App\Models\Product;

/**
 * Isian formulir tambah barang yang sah. Isi bawaan boleh ditimpa.
 *
 * @param  array<string, mixed>  $timpa
 * @return array<string, mixed>
 */
function isianBarang(array $timpa = []): array
{
    return array_merge([
        'code' => 'SMN-001',
        'name' => 'Semen Contoh',
        'category' => 'Semen',
        'base_unit' => 'kg',
        'stock' => '2500',
        'track_stock' => '1',
        'unit_name' => 'sak',
        'unit_qty_in_base' => '50',
        'unit_price' => '77000',
    ], $timpa);
}

// ---------- Akses ----------

test('guest is redirected to login from the product pages', function () {
    $barang = buatBarang();

    $this->get(route('admin.products.index'))->assertRedirect(route('login'));
    $this->get(route('admin.products.create'))->assertRedirect(route('login'));
    $this->get(route('admin.products.edit', $barang))->assertRedirect(route('login'));
});

test('guest cannot create a product', function () {
    $this->post(route('admin.products.store'), isianBarang())->assertRedirect(route('login'));

    expect(Product::count())->toBe(0);
});

test('kasir can open the product list', function () {
    $this->actingAs(buatKasir())->get(route('admin.products.index'))->assertOk();
});

test('pemilik can open the product list', function () {
    $this->actingAs(buatPemilik())->get(route('admin.products.index'))->assertOk();
});

test('kasir cannot open the add or edit product pages', function () {
    $barang = buatBarang();
    $kasir = buatKasir();

    $this->actingAs($kasir)->get(route('admin.products.create'))->assertForbidden();
    $this->actingAs($kasir)->get(route('admin.products.edit', $barang))->assertForbidden();
});

test('kasir cannot create a product', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.products.store'), isianBarang())
        ->assertForbidden();

    expect(Product::count())->toBe(0);
});

test('kasir cannot change a product', function () {
    $barang = buatBarang(['name' => 'Nama Lama']);

    $this->actingAs(buatKasir())
        ->put(route('admin.products.update', $barang), isianBarang(['name' => 'Nama Baru']))
        ->assertForbidden();

    expect($barang->fresh()->name)->toBe('Nama Lama');
});

// ---------- Daftar dan pencarian ----------

test('the list shows code, name, stock and the price of each unit', function () {
    $barang = buatBarang(
        ['code' => 'SMN-001', 'name' => 'Semen Contoh', 'base_unit' => 'kg', 'stock' => 2500],
        ['name' => 'sak', 'qty_in_base' => 50, 'price' => 77000],
    );
    $barang->units()->create(['name' => 'kg', 'qty_in_base' => 1, 'price' => 1540]);

    $this->actingAs(buatKasir())
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('SMN-001')
        ->assertSee('Semen Contoh')
        ->assertSee('2.500 kg')
        ->assertSee('Rp 77.000')
        ->assertSee('Rp 1.540');
});

test('the list says when a product stock is not counted', function () {
    buatBarang(['name' => 'Pasir Curah', 'track_stock' => false]);

    $this->actingAs(buatKasir())
        ->get(route('admin.products.index'))
        ->assertSee('Pasir Curah')
        ->assertSee('tidak dihitung');
});

test('kasir does not see the add and change buttons but pemilik does', function () {
    $barang = buatBarang();

    $this->actingAs(buatKasir())
        ->get(route('admin.products.index'))
        ->assertDontSee(route('admin.products.create'))
        ->assertDontSee(route('admin.products.edit', $barang));

    $this->actingAs(buatPemilik())
        ->get(route('admin.products.index'))
        ->assertSee(route('admin.products.create'))
        ->assertSee(route('admin.products.edit', $barang));
});

test('search finds a product by name', function () {
    buatBarang(['name' => 'Semen Contoh']);
    buatBarang(['name' => 'Paku Contoh']);

    $this->actingAs(buatKasir())
        ->get(route('admin.products.index', ['q' => 'semen']))
        ->assertSee('Semen Contoh')
        ->assertDontSee('Paku Contoh');
});

test('search finds a product by code', function () {
    buatBarang(['code' => 'SMN-001', 'name' => 'Semen Contoh']);
    buatBarang(['code' => 'PKU-001', 'name' => 'Paku Contoh']);

    $this->actingAs(buatKasir())
        ->get(route('admin.products.index', ['q' => 'PKU']))
        ->assertSee('Paku Contoh')
        ->assertDontSee('Semen Contoh');
});

test('search says so when nothing matches', function () {
    buatBarang(['name' => 'Semen Contoh']);

    $this->actingAs(buatKasir())
        ->get(route('admin.products.index', ['q' => 'tidak-ada']))
        ->assertSee('Tidak ada barang dengan nama atau kode itu.');
});

// ---------- Tambah barang ----------

test('pemilik can open the add product page', function () {
    $this->actingAs(buatPemilik())->get(route('admin.products.create'))->assertOk();
});

test('pemilik can create a product together with its first unit', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.products.store'), isianBarang())
        ->assertRedirect(route('admin.products.index'));

    $barang = Product::where('code', 'SMN-001')->firstOrFail();

    expect($barang->name)->toBe('Semen Contoh')
        ->and($barang->category)->toBe('Semen')
        ->and($barang->base_unit)->toBe('kg')
        ->and((float) $barang->stock)->toBe(2500.0)
        ->and($barang->track_stock)->toBeTrue()
        ->and($barang->units)->toHaveCount(1)
        ->and($barang->units[0]->name)->toBe('sak')
        ->and((float) $barang->units[0]->qty_in_base)->toBe(50.0)
        ->and($barang->units[0]->price)->toBe(77000);
});

test('a decimal quantity such as a quarter is kept exactly', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.products.store'), isianBarang([
            'unit_name' => 'seperempat',
            'unit_qty_in_base' => '0.25',
        ]))
        ->assertSessionHasNoErrors();

    $satuan = Product::where('code', 'SMN-001')->firstOrFail()->units[0];

    expect($satuan->qty_in_base)->toBe('0.250');
});

test('category and stock may be left empty', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.products.store'), isianBarang(['category' => '', 'stock' => '']))
        ->assertSessionHasNoErrors();

    $barang = Product::where('code', 'SMN-001')->firstOrFail();

    expect($barang->category)->toBeNull()
        ->and((float) $barang->stock)->toBe(0.0);
});

test('an unchecked stock box is saved as stock not counted', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.products.store'), isianBarang(['track_stock' => '0']))
        ->assertSessionHasNoErrors();

    expect(Product::where('code', 'SMN-001')->firstOrFail()->track_stock)->toBeFalse();
});

test('required fields are checked and nothing is saved', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.products.store'), [])
        ->assertSessionHasErrors(['code', 'name', 'base_unit', 'unit_name', 'unit_qty_in_base', 'unit_price']);

    expect(Product::count())->toBe(0);
});

test('a code that is already used is rejected', function () {
    buatBarang(['code' => 'SMN-001']);

    $this->actingAs(buatPemilik())
        ->post(route('admin.products.store'), isianBarang(['code' => 'SMN-001']))
        ->assertSessionHasErrors('code');

    expect(Product::count())->toBe(1);
});

test('wrong numbers are rejected when creating a product', function (string $kolom, string $nilai) {
    $this->actingAs(buatPemilik())
        ->post(route('admin.products.store'), isianBarang([$kolom => $nilai]))
        ->assertSessionHasErrors($kolom);

    expect(Product::count())->toBe(0);
})->with([
    'price with cents' => ['unit_price', '1500.5'],
    'negative price' => ['unit_price', '-1'],
    'price too large' => ['unit_price', '100000001'],
    'unit content zero' => ['unit_qty_in_base', '0'],
    'unit content negative' => ['unit_qty_in_base', '-5'],
    'unit content with four decimals' => ['unit_qty_in_base', '0.2501'],
    'negative stock' => ['stock', '-1'],
    'stock is not a number' => ['stock', 'banyak'],
]);

// ---------- Ubah barang ----------

test('pemilik can open the edit page and sees the units', function () {
    $barang = buatBarang(['name' => 'Semen Contoh'], ['name' => 'sak', 'qty_in_base' => 50, 'price' => 77000]);

    $this->actingAs(buatPemilik())
        ->get(route('admin.products.edit', $barang))
        ->assertOk()
        ->assertSee('Semen Contoh')
        ->assertSee('sak')
        ->assertSee('Rp 77.000');
});

test('pemilik can change the code, name and stock', function () {
    $barang = buatBarang(['code' => 'LAMA-1', 'name' => 'Nama Lama', 'stock' => 10]);

    $this->actingAs(buatPemilik())
        ->put(route('admin.products.update', $barang), [
            'code' => 'BARU-1',
            'name' => 'Nama Baru',
            'category' => 'Umum',
            'base_unit' => 'pcs',
            'stock' => '25.5',
            'track_stock' => '1',
        ])
        ->assertRedirect(route('admin.products.edit', $barang));

    $barang->refresh();

    expect($barang->code)->toBe('BARU-1')
        ->and($barang->name)->toBe('Nama Baru')
        ->and((float) $barang->stock)->toBe(25.5);
});

test('saving a product with its own code is allowed', function () {
    $barang = buatBarang(['code' => 'SMN-001']);

    $this->actingAs(buatPemilik())
        ->put(route('admin.products.update', $barang), [
            'code' => 'SMN-001',
            'name' => 'Nama Baru',
            'base_unit' => 'pcs',
            'track_stock' => '1',
        ])
        ->assertSessionHasNoErrors();

    expect($barang->fresh()->name)->toBe('Nama Baru');
});

test('a code that belongs to another product is rejected on change', function () {
    buatBarang(['code' => 'SMN-001']);
    $lain = buatBarang(['code' => 'PKU-001']);

    $this->actingAs(buatPemilik())
        ->put(route('admin.products.update', $lain), [
            'code' => 'SMN-001',
            'name' => 'Paku',
            'base_unit' => 'pcs',
            'track_stock' => '1',
        ])
        ->assertSessionHasErrors('code');

    expect($lain->fresh()->code)->toBe('PKU-001');
});
