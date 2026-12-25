<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;

test('guest cannot cancel a sale', function () {
    $nota = buatNotaSemen(siapkanSemen(), 1, 77000);

    $this->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'salah ketik'])
        ->assertRedirect(route('login'));

    expect($nota->fresh()->isCancelled())->toBeFalse();
});

test('kasir cannot cancel a sale', function () {
    $semen = siapkanSemen();
    $nota = buatNotaSemen($semen, 2, 154000);

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'salah ketik'])
        ->assertForbidden();

    expect($nota->fresh()->isCancelled())->toBeFalse()
        ->and((float) $semen['product']->fresh()->stock)->toBe(2400.0);
});

test('pemilik can cancel a sale and the reason is kept', function () {
    $nota = buatNotaSemen(siapkanSemen(), 1, 77000);

    $this->actingAs($pemilik = buatPemilik())
        ->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'Salah ketik jumlah'])
        ->assertRedirect(route('admin.sales.show', $nota));

    $nota->refresh();

    expect($nota->isCancelled())->toBeTrue()
        ->and($nota->cancel_reason)->toBe('Salah ketik jumlah')
        ->and($nota->cancelled_by)->toBe($pemilik->id)
        ->and($nota->cancelled_at)->not->toBeNull();
});

test('cancelling puts the stock back in the base unit', function () {
    $semen = siapkanSemen();
    $nota = buatNotaSemen($semen, 2, 154000);

    expect((float) $semen['product']->fresh()->stock)->toBe(2400.0);

    $this->actingAs(buatPemilik())
        ->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'dibatalkan pembeli']);

    expect((float) $semen['product']->fresh()->stock)->toBe(2500.0);
});

test('stock that was never taken off is not put back', function () {
    $pasirUnit = siapkanPasir();
    $nota = app(SaleService::class)->create(buatPemilik(), [
        'lines' => [['product_unit_id' => $pasirUnit, 'quantity' => '2']],
        'paid' => 200000,
    ]);

    // stok pasir baru dihitung setelah nota dibuat
    Product::where('name', 'Pasir Contoh')->update(['track_stock' => true, 'stock' => 5]);

    $this->actingAs(buatPemilik())
        ->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'dibatalkan pembeli']);

    expect((float) Product::where('name', 'Pasir Contoh')->firstOrFail()->stock)->toBe(5.0);
});

test('each line remembers whether it took stock off', function () {
    $semen = siapkanSemen();
    $nota = buatNotaSemen($semen, 1, 77000);

    expect($nota->items->first()->stock_deducted)->toBeTrue();

    $pasir = app(SaleService::class)->create(buatPemilik(), [
        'lines' => [['product_unit_id' => siapkanPasir(), 'quantity' => '1']],
        'paid' => 100000,
    ]);

    expect($pasir->items->first()->stock_deducted)->toBeFalse();
});

test('a reason is required to cancel', function (?string $alasan) {
    $nota = buatNotaSemen(siapkanSemen(), 1, 77000);

    $this->actingAs(buatPemilik())
        ->post(route('admin.sales.cancel', $nota), ['cancel_reason' => $alasan])
        ->assertSessionHasErrors('cancel_reason');

    expect($nota->fresh()->isCancelled())->toBeFalse();
})->with([
    'empty' => [''],
    'missing' => [null],
    'too short' => ['ab'],
]);

test('a sale cannot be cancelled twice and the stock comes back only once', function () {
    $semen = siapkanSemen();
    $nota = buatNotaSemen($semen, 2, 154000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'pertama']);
    $this->actingAs($pemilik)
        ->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'kedua'])
        ->assertSessionHasErrors('sale');

    expect((float) $semen['product']->fresh()->stock)->toBe(2500.0)
        ->and($nota->fresh()->cancel_reason)->toBe('pertama');
});

test('a cancelled sale has nothing left to collect', function () {
    $semen = siapkanSemen();
    $nota = buatNotaSemen($semen, 2, 50000, customerId: Customer::factory()->create()->id);

    expect($nota->remaining())->toBe(104000);

    $this->actingAs(buatPemilik())->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'salah']);

    expect($nota->fresh()->remaining())->toBe(0);
});

test('the sale page shows the cancellation and offers no more actions', function () {
    $nota = buatNotaSemen(siapkanSemen(), 1, 77000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'Salah ketik jumlah']);

    $this->actingAs($pemilik)
        ->get(route('admin.sales.show', $nota))
        ->assertOk()
        ->assertSee('Nota ini dibatalkan.')
        ->assertSee('Salah ketik jumlah')
        ->assertDontSee('Batalkan nota ini')
        ->assertDontSee('Catat pembayaran');
});

test('only pemilik sees the cancel button', function () {
    $nota = buatNotaSemen(siapkanSemen(), 1, 77000);

    $this->actingAs(buatKasir())
        ->get(route('admin.sales.show', $nota))
        ->assertDontSee('Batalkan nota ini');

    $this->actingAs(buatPemilik())
        ->get(route('admin.sales.show', $nota))
        ->assertSee('Batalkan nota ini');
});

test('cancelling a sale that does not exist gives not found', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.sales.cancel', 9999), ['cancel_reason' => 'apa saja'])
        ->assertNotFound();
});

test('a cancelled sale stays in the list but is left out of the turnover', function () {
    $semen = siapkanSemen();
    buatNotaSemen($semen, 1, 77000);
    $batal = buatNotaSemen($semen, 2, 154000);

    $this->actingAs($pemilik = buatPemilik())->post(route('admin.sales.cancel', $batal), ['cancel_reason' => 'salah']);

    $this->actingAs($pemilik)
        ->get(route('admin.sales.index'))
        ->assertSee($batal->number)
        ->assertSee('Dibatalkan')
        ->assertSee('Rp 77.000')
        ->assertDontSee('Rp 231.000');

    expect(Sale::active()->count())->toBe(1);
});
