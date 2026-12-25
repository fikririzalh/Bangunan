<?php

use App\Models\Customer;
use App\Models\Sale;

/**
 * Nota kasbon: 2 sak (Rp 154.000), dibayar Rp 50.000, sisa Rp 104.000.
 */
function buatKasbon(?array $semen = null): Sale
{
    return buatNotaSemen($semen ?? siapkanSemen(), 2, 50000, customerId: Customer::factory()->create()->id);
}

test('guest cannot add a payment', function () {
    $nota = buatKasbon();

    $this->post(route('admin.sales.payments.store', $nota), ['amount' => 1000, 'method' => 'tunai'])
        ->assertRedirect(route('login'));

    expect($nota->payments()->count())->toBe(1);
});

test('kasir can record a part payment on a kasbon', function () {
    $nota = buatKasbon();

    $this->actingAs($kasir = buatKasir())
        ->post(route('admin.sales.payments.store', $nota), ['amount' => '30000', 'method' => 'transfer'])
        ->assertRedirect(route('admin.sales.show', $nota));

    $pembayaran = $nota->payments()->get()->last();

    expect($pembayaran->amount)->toBe(30000)
        ->and($pembayaran->method)->toBe('transfer')
        ->and($pembayaran->user_id)->toBe($kasir->id)
        ->and($nota->fresh()->remaining())->toBe(74000);
});

test('paying the whole rest makes the sale lunas', function () {
    $nota = buatKasbon();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.payments.store', $nota), ['amount' => '104000', 'method' => 'tunai']);

    expect($nota->fresh()->remaining())->toBe(0);

    $this->actingAs(buatKasir())
        ->get(route('admin.sales.show', $nota))
        ->assertSee('Lunas')
        ->assertDontSee('Catat pembayaran');
});

test('several part payments add up', function () {
    $nota = buatKasbon();
    $kasir = buatKasir();

    foreach ([40000, 40000, 24000] as $jumlah) {
        $this->actingAs($kasir)
            ->post(route('admin.sales.payments.store', $nota), ['amount' => $jumlah, 'method' => 'tunai'])
            ->assertSessionHasNoErrors();
    }

    expect($nota->fresh()->remaining())->toBe(0)
        ->and($nota->payments()->count())->toBe(4);
});

test('a payment larger than the rest is refused', function () {
    $nota = buatKasbon();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.payments.store', $nota), ['amount' => '104001', 'method' => 'tunai'])
        ->assertSessionHasErrors('amount');

    expect($nota->fresh()->remaining())->toBe(104000)
        ->and($nota->payments()->count())->toBe(1);
});

test('a sale that is already lunas takes no payment', function () {
    $nota = buatNotaSemen(siapkanSemen(), 1, 77000);

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.payments.store', $nota), ['amount' => '1000', 'method' => 'tunai'])
        ->assertSessionHasErrors('amount');

    expect($nota->payments()->count())->toBe(1);
});

test('a cancelled sale takes no payment', function () {
    $nota = buatKasbon();
    $this->actingAs(buatPemilik())->post(route('admin.sales.cancel', $nota), ['cancel_reason' => 'salah']);

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.payments.store', $nota), ['amount' => '1000', 'method' => 'tunai'])
        ->assertSessionHasErrors(['amount' => 'Nota ini dibatalkan, tidak bisa menerima pembayaran.']);

    expect($nota->payments()->count())->toBe(1);
});

test('wrong payment input is refused', function (array $isian) {
    $nota = buatKasbon();

    $this->actingAs(buatKasir())
        ->post(route('admin.sales.payments.store', $nota), $isian)
        ->assertSessionHasErrors();

    expect($nota->payments()->count())->toBe(1);
})->with([
    'no amount' => [['method' => 'tunai']],
    'zero' => [['amount' => '0', 'method' => 'tunai']],
    'negative' => [['amount' => '-5000', 'method' => 'tunai']],
    'with cents' => [['amount' => '1500.5', 'method' => 'tunai']],
    'not a number' => [['amount' => 'banyak', 'method' => 'tunai']],
    'no method' => [['amount' => '1000']],
    'unknown method' => [['amount' => '1000', 'method' => 'kartu']],
]);

test('the payment form is shown only while something is owed', function () {
    $semen = siapkanSemen();
    $kasbon = buatKasbon($semen);
    $lunas = buatNotaSemen($semen, 1, 77000);
    $kasir = buatKasir();

    $this->actingAs($kasir)->get(route('admin.sales.show', $kasbon))->assertSee('Catat pembayaran');
    $this->actingAs($kasir)->get(route('admin.sales.show', $lunas))->assertDontSee('Catat pembayaran');
});

test('a payment on a sale that does not exist gives not found', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.sales.payments.store', 9999), ['amount' => '1000', 'method' => 'tunai'])
        ->assertNotFound();
});
