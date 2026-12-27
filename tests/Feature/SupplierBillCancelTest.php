<?php

use App\Models\Supplier;
use App\Models\SupplierBill;

test('guest cannot cancel a bill', function () {
    $bon = buatBon(1000000);

    $this->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'salah catat'])
        ->assertRedirect(route('login'));

    expect($bon->fresh()->isCancelled())->toBeFalse();
});

test('kasir cannot cancel a bill', function () {
    $bon = buatBon(1000000);

    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'salah catat'])
        ->assertForbidden();

    expect($bon->fresh()->isCancelled())->toBeFalse();
});

test('pemilik can cancel a bill and the reason is kept', function () {
    $bon = buatBon(1000000);

    $this->actingAs($pemilik = buatPemilik())
        ->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'Salah ketik nominal'])
        ->assertRedirect(route('admin.supplier-bills.show', $bon));

    $bon->refresh();

    expect($bon->isCancelled())->toBeTrue()
        ->and($bon->cancel_reason)->toBe('Salah ketik nominal')
        ->and($bon->cancelled_by)->toBe($pemilik->id)
        ->and($bon->cancelled_at)->not->toBeNull();
});

test('a reason is required to cancel', function (?string $alasan) {
    $bon = buatBon(1000000);

    $this->actingAs(buatPemilik())
        ->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => $alasan])
        ->assertSessionHasErrors('cancel_reason');

    expect($bon->fresh()->isCancelled())->toBeFalse();
})->with([
    'empty' => [''],
    'missing' => [null],
    'too short' => ['ab'],
]);

test('a bill cannot be cancelled twice', function () {
    $bon = buatBon(1000000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'pertama']);
    $this->actingAs($pemilik)
        ->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'kedua'])
        ->assertSessionHasErrors('bill');

    expect($bon->fresh()->cancel_reason)->toBe('pertama');
});

test('a cancelled bill is no longer a debt', function () {
    $bon = buatBon(1000000);

    expect($bon->remaining())->toBe(1000000);

    $this->actingAs(buatPemilik())->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'salah']);

    expect($bon->fresh()->remaining())->toBe(0);
});

test('the bill page shows the cancellation and offers no more actions', function () {
    $bon = buatBon(1000000);
    $pemilik = buatPemilik();

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.cancel', $bon), ['cancel_reason' => 'Salah ketik nominal']);

    $this->actingAs($pemilik)
        ->get(route('admin.supplier-bills.show', $bon))
        ->assertOk()
        ->assertSee('Bon ini dibatalkan.')
        ->assertSee('Salah ketik nominal')
        ->assertDontSee('Batalkan bon ini')
        ->assertDontSee('Catat pembayaran ke supplier');
});

test('cancelling a bill that does not exist gives not found', function () {
    $this->actingAs(buatPemilik())
        ->post(route('admin.supplier-bills.cancel', 9999), ['cancel_reason' => 'apa saja'])
        ->assertNotFound();
});

test('the active scope leaves cancelled bills out', function () {
    SupplierBill::factory()->create();
    SupplierBill::factory()->cancelled()->create();

    expect(SupplierBill::active()->count())->toBe(1);
});

// ---------- Ubah data supplier ----------

test('only pemilik can open and change a supplier', function () {
    $supplier = Supplier::factory()->create(['name' => 'Nama Lama']);

    $this->get(route('admin.suppliers.edit', $supplier))->assertRedirect(route('login'));

    $this->actingAs(buatKasir())->get(route('admin.suppliers.edit', $supplier))->assertForbidden();
    $this->actingAs(buatKasir())
        ->put(route('admin.suppliers.update', $supplier), ['name' => 'Nama Baru'])
        ->assertForbidden();

    expect($supplier->fresh()->name)->toBe('Nama Lama');

    $this->actingAs(buatPemilik())->get(route('admin.suppliers.edit', $supplier))->assertOk()->assertSee('Nama Lama');
});

test('pemilik can fix the name and phone of a supplier', function () {
    $supplier = Supplier::factory()->create(['name' => 'Toko Salh Ketik', 'phone' => null]);

    $this->actingAs(buatPemilik())
        ->put(route('admin.suppliers.update', $supplier), ['name' => 'Toko Salah Ketik Betul', 'phone' => '0812 3456 7890'])
        ->assertRedirect(route('admin.supplier-bills.index'));

    expect($supplier->fresh()->name)->toBe('Toko Salah Ketik Betul')
        ->and($supplier->fresh()->phone)->toBe('0812 3456 7890');
});

test('a supplier needs a name and a sensible phone number', function (array $isian) {
    $supplier = Supplier::factory()->create(['name' => 'Nama Lama']);

    $this->actingAs(buatPemilik())
        ->put(route('admin.suppliers.update', $supplier), $isian)
        ->assertSessionHasErrors();

    expect($supplier->fresh()->name)->toBe('Nama Lama');
})->with([
    'no name' => [['name' => '']],
    'phone with letters' => [['name' => 'Nama Baru', 'phone' => 'abc']],
    'phone too long' => [['name' => 'Nama Baru', 'phone' => str_repeat('1', 21)]],
]);

test('changing a supplier does not touch its bills', function () {
    $supplier = Supplier::factory()->create(['name' => 'Nama Lama']);
    $bon = buatBon(1000000, $supplier);

    $this->actingAs(buatPemilik())->put(route('admin.suppliers.update', $supplier), ['name' => 'Nama Baru']);

    expect($bon->fresh()->supplier->name)->toBe('Nama Baru')
        ->and($bon->fresh()->amount)->toBe(1000000);
});
