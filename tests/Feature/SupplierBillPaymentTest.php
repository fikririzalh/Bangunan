<?php

/**
 * Bon contoh: Rp 1.000.000, belum ada pembayaran.
 */
test('guest cannot add a supplier payment', function () {
    $bon = buatBon(1000000);

    $this->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => 1000, 'method' => 'tunai'])
        ->assertRedirect(route('login'));

    expect($bon->payments()->count())->toBe(0);
});

test('kasir cannot add a supplier payment', function () {
    $bon = buatBon(1000000);

    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '1000', 'method' => 'tunai'])
        ->assertForbidden();

    expect($bon->payments()->count())->toBe(0);
});

test('pemilik can record a part payment', function () {
    $bon = buatBon(1000000);

    $this->actingAs($pemilik = buatPemilik())
        ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '300000', 'method' => 'transfer'])
        ->assertRedirect(route('admin.supplier-bills.show', $bon));

    $pembayaran = $bon->payments()->get()->last();

    expect($pembayaran->amount)->toBe(300000)
        ->and($pembayaran->method)->toBe('transfer')
        ->and($pembayaran->user_id)->toBe($pemilik->id)
        ->and($pembayaran->paid_at)->not->toBeNull()
        ->and($bon->fresh()->remaining())->toBe(700000);
});

test('paying the whole rest makes the bill lunas', function () {
    $bon = buatBon(1000000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)
        ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '1000000', 'method' => 'tunai']);

    expect($bon->fresh()->remaining())->toBe(0);

    $this->actingAs($pemilik)
        ->get(route('admin.supplier-bills.show', $bon))
        ->assertSee('Lunas')
        ->assertDontSee('Catat pembayaran ke supplier');
});

test('several part payments add up', function () {
    $bon = buatBon(1000000);
    $pemilik = buatPemilik();

    foreach ([400000, 400000, 200000] as $jumlah) {
        $this->actingAs($pemilik)
            ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => $jumlah, 'method' => 'tunai'])
            ->assertSessionHasNoErrors();
    }

    expect($bon->fresh()->remaining())->toBe(0)
        ->and($bon->payments()->count())->toBe(3);
});

test('a payment larger than the rest is refused', function () {
    $bon = buatBon(1000000);

    $this->actingAs(buatPemilik())
        ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '1000001', 'method' => 'tunai'])
        ->assertSessionHasErrors(['amount' => 'Pembayaran melebihi sisa hutang (Rp 1.000.000).']);

    expect($bon->payments()->count())->toBe(0);
});

test('a bill that is already lunas takes no payment', function () {
    $bon = buatBon(1000000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '1000000', 'method' => 'tunai']);

    $this->actingAs($pemilik)
        ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '1000', 'method' => 'tunai'])
        ->assertSessionHasErrors(['amount' => 'Bon ini sudah lunas.']);

    expect($bon->payments()->count())->toBe(1);
});

test('a cancelled bill takes no payment', function () {
    $bon = buatBon(1000000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'salah catat']);

    $this->actingAs($pemilik)
        ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '1000', 'method' => 'tunai'])
        ->assertSessionHasErrors(['amount' => 'Bon ini dibatalkan, tidak bisa menerima pembayaran.']);

    expect($bon->payments()->count())->toBe(0);
});

test('wrong payment input is refused', function (array $isian) {
    $bon = buatBon(1000000);

    $this->actingAs(buatPemilik())
        ->post(route('admin.supplier-bills.payments.store', $bon), $isian)
        ->assertSessionHasErrors();

    expect($bon->payments()->count())->toBe(0);
})->with([
    'no amount' => [['method' => 'tunai']],
    'zero' => [['amount' => '0', 'method' => 'tunai']],
    'negative' => [['amount' => '-5000', 'method' => 'tunai']],
    'with cents' => [['amount' => '1500.5', 'method' => 'tunai']],
    'not a number' => [['amount' => 'banyak', 'method' => 'tunai']],
    'no method' => [['amount' => '1000']],
    'unknown method' => [['amount' => '1000', 'method' => 'kartu']],
]);

test('a payment on a bill that does not exist gives not found', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.supplier-bills.payments.store', 9999), ['amount' => '1000', 'method' => 'tunai'])
        ->assertNotFound();
});

test('the payment form starts with the whole rest filled in', function () {
    $bon = buatBon(1000000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '250000', 'method' => 'tunai']);

    $this->actingAs($pemilik)
        ->get(route('admin.supplier-bills.show', $bon))
        ->assertSee('value="750000"', false);
});
