<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Carbon;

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

// ---------- Akses ----------

test('guest is redirected to login from the sale pages', function () {
    $sale = Sale::factory()->create();

    $this->get(route('admin.sales.index'))->assertRedirect(route('login'));
    $this->get(route('admin.sales.create'))->assertRedirect(route('login'));
    $this->get(route('admin.sales.show', $sale))->assertRedirect(route('login'));
    $this->post(route('admin.sales.store'), [])->assertRedirect(route('login'));
});

test('kasir and pemilik can open the list and the new sale page', function () {
    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)->get(route('admin.sales.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.sales.create'))->assertOk();
    }
});

test('the new sale page offers the products and their units', function () {
    siapkanSemen();

    $this->actingAs(buatKasir())
        ->get(route('admin.sales.create'))
        ->assertOk()
        ->assertSee('Semen Contoh (SMN-001)', false)
        ->assertSee('kresek');
});

test('the shop timezone is Jakarta', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});

// ---------- Membuat nota ----------

test('a sale is saved with a price and name copied into each line', function () {
    $semen = siapkanSemen();

    $this->actingAs($kasir = buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '2'],
        ], paid: 154000))
        ->assertRedirect();

    $sale = Sale::firstOrFail();
    $item = $sale->items->first();

    expect($sale->total)->toBe(154000)
        ->and($sale->status)->toBe(Sale::STATUS_ACTIVE)
        ->and($sale->user_id)->toBe($kasir->id)
        ->and($sale->due_date)->toBeNull()
        ->and($item->product_name)->toBe('Semen Contoh')
        ->and($item->unit_name)->toBe('sak')
        ->and($item->unit_price)->toBe(77000)
        ->and($item->line_total)->toBe(154000)
        ->and($item->quantity)->toBe('2.000')
        ->and($item->base_quantity)->toBe('100.000');
});

test('the browser is sent to the saved sale', function () {
    $semen = siapkanSemen();

    $response = $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['kg'], 'quantity' => '1'],
        ], paid: 1540));

    $response->assertRedirect(route('admin.sales.show', Sale::firstOrFail()));
});

test('sale numbers count up within a day and start again the next day', function () {
    $semen = siapkanSemen();
    $kasir = buatKasir();
    $baris = [['product_unit_id' => $semen['kg'], 'quantity' => '1']];

    Carbon::setTestNow('2026-12-19 09:00:00');
    $this->actingAs($kasir)->post(route('admin.sales.store'), isianNota($baris, 1540));
    $this->actingAs($kasir)->post(route('admin.sales.store'), isianNota($baris, 1540));

    Carbon::setTestNow('2026-12-20 09:00:00');
    $this->actingAs($kasir)->post(route('admin.sales.store'), isianNota($baris, 1540));

    expect(Sale::orderBy('id')->pluck('number')->all())
        ->toBe(['NT-261219-001', 'NT-261219-002', 'NT-261220-001']);

    Carbon::setTestNow();
});

test('delivery fee is added to the total', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '2'],
        ], paid: 174000, timpa: ['delivery_fee' => '20000']));

    $sale = Sale::firstOrFail();

    expect($sale->delivery_fee)->toBe(20000)
        ->and($sale->total)->toBe(174000)
        ->and($sale->remaining())->toBe(0);
});

test('several lines are added up', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
            ['product_unit_id' => $semen['kresek'], 'quantity' => '2'],
            ['product_unit_id' => $semen['kg'], 'quantity' => '10'],
        ], paid: 77000 + 26000 + 15400));

    expect(Sale::firstOrFail()->total)->toBe(118400)
        ->and(SaleItem::count())->toBe(3);
});

test('decimal quantities are priced to the nearest rupiah', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['kg'], 'quantity' => '2.5'],
            ['product_unit_id' => $semen['kg'], 'quantity' => '0.333'],
        ], paid: 3850 + 513));

    $items = Sale::firstOrFail()->items;

    expect($items[0]->line_total)->toBe(3850)
        ->and($items[1]->line_total)->toBe(513)
        ->and($items[1]->base_quantity)->toBe('0.333');
});

// ---------- Stok ----------

test('stock goes down by the quantity in the base unit', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '2'],
            ['product_unit_id' => $semen['kresek'], 'quantity' => '1'],
            ['product_unit_id' => $semen['kg'], 'quantity' => '2.5'],
        ], paid: 154000 + 13000 + 3850));

    expect((float) $semen['product']->fresh()->stock)->toBe(2500.0 - 100 - 5 - 2.5);
});

test('stock that is not counted is left alone', function () {
    $pasir = siapkanPasir();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $pasir, 'quantity' => '3'],
        ], paid: 300000));

    expect((float) Product::where('name', 'Pasir Contoh')->firstOrFail()->stock)->toBe(0.0);
});

test('a sale may take the stock below zero and a warning is shown', function () {
    $semen = siapkanSemen();
    $semen['product']->update(['stock' => 40]);

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 77000))
        ->assertSessionHas('stock_warning');

    expect((float) $semen['product']->fresh()->stock)->toBe(-10.0)
        ->and(Sale::count())->toBe(1);
});

// ---------- Harga ----------

test('a price typed by kasir is ignored and the unit price is used', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1', 'price' => '1000'],
        ], paid: 77000));

    expect(Sale::firstOrFail()->items->first()->unit_price)->toBe(77000)
        ->and(Sale::firstOrFail()->total)->toBe(77000);
});

test('pemilik can change the price of a line for one sale only', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatPemilik())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '2', 'price' => '75000'],
        ], paid: 150000));

    $item = Sale::firstOrFail()->items->first();

    expect($item->unit_price)->toBe(75000)
        ->and($item->line_total)->toBe(150000)
        ->and($semen['product']->units()->where('name', 'sak')->first()->price)->toBe(77000);
});

test('a later change of the unit price does not change an old sale', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 77000));

    $semen['product']->units()->where('name', 'sak')->update(['price' => 90000]);

    $sale = Sale::firstOrFail()->fresh();

    expect($sale->items->first()->unit_price)->toBe(77000)
        ->and($sale->total)->toBe(77000);
});

// ---------- Pembayaran dan kasbon ----------

test('a payment is recorded with its method', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 77000, timpa: ['payment_method' => 'transfer']));

    $payment = Sale::firstOrFail()->payments->first();

    expect($payment->amount)->toBe(77000)
        ->and($payment->method)->toBe('transfer');
});

test('paying part of the total makes a kasbon with a due date a week away', function () {
    $semen = siapkanSemen();
    $pelanggan = Customer::factory()->create();

    Carbon::setTestNow('2026-12-19 09:00:00');

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '2'],
        ], paid: 100000, timpa: ['customer_id' => $pelanggan->id]));

    $sale = Sale::firstOrFail();

    expect($sale->remaining())->toBe(54000)
        ->and($sale->customer_id)->toBe($pelanggan->id)
        ->and($sale->due_date->toDateString())->toBe('2026-12-26')
        ->and($sale->payments)->toHaveCount(1);

    Carbon::setTestNow();
});

test('a nota with nothing paid is a whole kasbon and has no payment line', function () {
    $semen = siapkanSemen();
    $pelanggan = Customer::factory()->create();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 0, timpa: ['customer_id' => $pelanggan->id, 'due_date' => now()->addDays(3)->toDateString()]));

    $sale = Sale::firstOrFail();

    expect($sale->payments)->toHaveCount(0)
        ->and($sale->remaining())->toBe(77000)
        ->and($sale->due_date->toDateString())->toBe(now()->addDays(3)->toDateString());
});

test('a kasbon without a customer is refused and nothing changes', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 10000))
        ->assertSessionHasErrors('customer_id');

    expect(Sale::count())->toBe(0)
        ->and((float) $semen['product']->fresh()->stock)->toBe(2500.0);
});

test('a new customer can be added while making a kasbon', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 0, timpa: ['new_customer_name' => 'Pak Baru', 'new_customer_phone' => '0812-0000-1111']));

    $pelanggan = Customer::where('name', 'Pak Baru')->firstOrFail();

    expect($pelanggan->phone)->toBe('0812-0000-1111')
        ->and(Sale::firstOrFail()->customer_id)->toBe($pelanggan->id);
});

test('paying more than the total is refused', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 80000))
        ->assertSessionHasErrors('paid');

    expect(Sale::count())->toBe(0);
});

// ---------- Isian yang salah ----------

test('wrong input is refused and nothing is saved', function (array $timpa) {
    $semen = siapkanSemen();
    $isian = isianNota([['product_unit_id' => $semen['sak'], 'quantity' => '1']], 77000, $timpa);

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), $isian)
        ->assertSessionHasErrors();

    expect(Sale::count())->toBe(0)
        ->and((float) $semen['product']->fresh()->stock)->toBe(2500.0);
})->with([
    'no lines' => [['lines' => []]],
    'unknown unit' => [['lines' => [['product_unit_id' => 99999, 'quantity' => '1']]]],
    'zero quantity' => [['lines' => [['product_unit_id' => 1, 'quantity' => '0']]]],
    'negative quantity' => [['lines' => [['product_unit_id' => 1, 'quantity' => '-2']]]],
    'quantity with four decimals' => [['lines' => [['product_unit_id' => 1, 'quantity' => '1.2345']]]],
    'quantity too large' => [['lines' => [['product_unit_id' => 1, 'quantity' => '1000001']]]],
    'unknown payment method' => [['payment_method' => 'kartu']],
    'unknown customer' => [['customer_id' => 99999]],
    'phone with letters' => [['new_customer_name' => 'Pak X', 'new_customer_phone' => '08abc']],
    'delivery fee with cents' => [['delivery_fee' => '1500.5']],
    'due date in the past' => [['due_date' => '2020-01-01']],
]);

test('paid must be filled in', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), ['lines' => [['product_unit_id' => $semen['sak'], 'quantity' => '1']]])
        ->assertSessionHasErrors('paid');
});

test('a sale worth nothing is refused', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatPemilik())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1', 'price' => '0'],
        ], paid: 0))
        ->assertSessionHasErrors('lines');

    expect(Sale::count())->toBe(0);
});

test('a total that is far too large is refused', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatPemilik())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1000000', 'price' => '100000000'],
        ], paid: 0))
        ->assertSessionHasErrors('lines');

    expect(Sale::count())->toBe(0);
});

test('one wrong line stops the whole sale and the stock stays', function () {
    $semen = siapkanSemen();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '2'],
            ['product_unit_id' => 99999, 'quantity' => '1'],
        ], paid: 154000))
        ->assertSessionHasErrors();

    expect(Sale::count())->toBe(0)
        ->and((float) $semen['product']->fresh()->stock)->toBe(2500.0);
});

test('a failure halfway leaves no sale and no stock change behind', function () {
    $semen = siapkanSemen();

    SaleItem::creating(function () {
        throw new RuntimeException('gagal di tengah jalan');
    });

    try {
        $this->withoutExceptionHandling()
            ->actingAs(buatKasir())
            ->post(route('admin.sales.store'), isianNota([
                ['product_unit_id' => $semen['sak'], 'quantity' => '2'],
            ], paid: 154000));
    } catch (RuntimeException) {
        // yang dicek adalah keadaan database setelahnya
    } finally {
        SaleItem::flushEventListeners();
    }

    expect(Sale::count())->toBe(0)
        ->and((float) $semen['product']->fresh()->stock)->toBe(2500.0);
});

// ---------- Melihat nota ----------

test('the sale page shows the lines, the total and the payment', function () {
    $semen = siapkanSemen();
    $pelanggan = Customer::factory()->create(['name' => 'Pak Contoh']);

    $this->actingAs($kasir = buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '2'],
        ], paid: 100000, timpa: ['customer_id' => $pelanggan->id, 'delivery_fee' => '20000']));

    $this->actingAs($kasir)
        ->get(route('admin.sales.show', Sale::firstOrFail()))
        ->assertOk()
        ->assertSee('Semen Contoh')
        ->assertSee('Pak Contoh')
        ->assertSee('Rp 154.000')
        ->assertSee('Rp 174.000')
        ->assertSee('Rp 100.000')
        ->assertSee('Sisa (kasbon)')
        ->assertSee('Rp 74.000');
});

test('the sale page says lunas when everything is paid', function () {
    $semen = siapkanSemen();

    $this->actingAs($kasir = buatKasir())
        ->post(route('admin.sales.store'), isianNota([
            ['product_unit_id' => $semen['sak'], 'quantity' => '1'],
        ], paid: 77000));

    $this->actingAs($kasir)
        ->get(route('admin.sales.show', Sale::firstOrFail()))
        ->assertSee('Lunas')
        ->assertDontSee('Sisa (kasbon)');
});

test('a sale that does not exist gives not found', function () {
    $this->actingAs(buatKasir())->get(route('admin.sales.show', 9999))->assertNotFound();
});

test('the list shows the sales of the chosen day with their total', function () {
    Sale::factory()->create(['number' => 'NT-A', 'total' => 50000, 'sold_at' => '2026-12-19 09:00:00']);
    Sale::factory()->create(['number' => 'NT-B', 'total' => 25000, 'sold_at' => '2026-12-19 10:00:00']);
    Sale::factory()->create(['number' => 'NT-C', 'total' => 99000, 'sold_at' => '2026-12-18 10:00:00']);

    $this->actingAs(buatKasir())
        ->get(route('admin.sales.index', ['tanggal' => '2026-12-19']))
        ->assertSee('NT-A')
        ->assertSee('NT-B')
        ->assertDontSee('NT-C')
        ->assertSee('Rp 75.000');
});

test('a cancelled sale is listed but not counted in the turnover', function () {
    Sale::factory()->create(['number' => 'NT-A', 'total' => 50000, 'sold_at' => '2026-12-19 09:00:00']);
    Sale::factory()->cancelled()->create(['number' => 'NT-B', 'total' => 25000, 'sold_at' => '2026-12-19 10:00:00']);

    $this->actingAs(buatKasir())
        ->get(route('admin.sales.index', ['tanggal' => '2026-12-19']))
        ->assertSee('NT-B')
        ->assertSee('Dibatalkan')
        ->assertSee('Rp 50.000')
        ->assertDontSee('Rp 75.000');
});

test('the list rejects a date that is not a date', function () {
    $this->actingAs(buatKasir())
        ->get(route('admin.sales.index', ['tanggal' => 'kemarin']))
        ->assertSessionHasErrors('tanggal');
});
