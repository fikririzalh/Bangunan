<?php

use App\Models\Customer;
use Illuminate\Support\Carbon;

test('guest is redirected to login from the kasbon page', function () {
    $this->get(route('admin.kasbon.index'))->assertRedirect(route('login'));
});

test('kasir and pemilik can open the kasbon page', function () {
    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)->get(route('admin.kasbon.index'))->assertOk();
    }
});

test('the page says so when nobody owes anything', function () {
    $this->actingAs(buatKasir())
        ->get(route('admin.kasbon.index'))
        ->assertSee('Tidak ada kasbon yang belum lunas.');
});

test('the notes of one customer are added up and the total is shown', function () {
    $semen = siapkanSemen();
    $pak = Customer::factory()->create(['name' => 'Pak Asep']);
    $bu = Customer::factory()->create(['name' => 'Bu Rina']);

    buatNotaSemen($semen, 1, 20000, customerId: $pak->id);   // sisa 57.000
    buatNotaSemen($semen, 2, 100000, customerId: $pak->id);  // sisa 54.000
    buatNotaSemen($semen, 1, 0, customerId: $bu->id);        // sisa 77.000

    $this->actingAs(buatKasir())
        ->get(route('admin.kasbon.index'))
        ->assertSee('Pak Asep')
        ->assertSee('Bu Rina')
        ->assertSee('Rp 111.000')
        ->assertSee('Rp 77.000')
        ->assertSee('Rp 188.000');
});

test('paid notes, cancelled notes and notes without a customer are left out', function () {
    $semen = siapkanSemen();
    $pak = Customer::factory()->create(['name' => 'Pak Lunas']);
    $bu = Customer::factory()->create(['name' => 'Bu Batal']);

    buatNotaSemen($semen, 1, 77000, customerId: $pak->id);
    $batal = buatNotaSemen($semen, 1, 0, customerId: $bu->id);
    buatNotaSemen($semen, 1, 77000);

    $this->actingAs($pemilik = buatPemilik())->post(route('admin.sales.cancel', $batal), ['cancel_reason' => 'salah']);

    $this->actingAs($pemilik)
        ->get(route('admin.kasbon.index'))
        ->assertDontSee('Pak Lunas')
        ->assertDontSee('Bu Batal')
        ->assertSee('Tidak ada kasbon yang belum lunas.');
});

test('a part payment lowers the amount owed', function () {
    $pak = Customer::factory()->create(['name' => 'Pak Asep']);
    $nota = buatNotaSemen(siapkanSemen(), 2, 50000, customerId: $pak->id);

    $this->actingAs($kasir = buatKasir())
        ->post(route('admin.sales.payments.store', $nota), ['amount' => '4000', 'method' => 'tunai']);

    $this->actingAs($kasir)
        ->get(route('admin.kasbon.index'))
        ->assertSee('Rp 100.000');
});

test('a customer past the due date is marked and listed first', function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
    $semen = siapkanSemen();
    $baru = Customer::factory()->create(['name' => 'Pak Baru']);
    $lama = Customer::factory()->create(['name' => 'Bu Lama']);

    buatNotaSemen($semen, 5, 0, customerId: $baru->id, dueDate: '2026-12-25');   // sisa lebih besar, belum lewat
    buatNotaSemen($semen, 1, 0, customerId: $lama->id, dueDate: '2026-12-10');   // sudah lewat

    $this->actingAs(buatKasir())
        ->get(route('admin.kasbon.index'))
        ->assertSeeInOrder(['Bu Lama', 'Lewat batas 10/12/2026', 'Pak Baru', 'Batas 25/12/2026']);

    Carbon::setTestNow();
});

test('a due date of today is not yet late', function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
    $pak = Customer::factory()->create();
    buatNotaSemen(siapkanSemen(), 1, 0, customerId: $pak->id, dueDate: '2026-12-19');

    $this->actingAs(buatKasir())
        ->get(route('admin.kasbon.index'))
        ->assertDontSee('Lewat batas');

    Carbon::setTestNow();
});

test('a WhatsApp reminder link is offered only when there is a phone number', function () {
    $semen = siapkanSemen();
    $denganTelepon = Customer::factory()->create(['name' => 'Pak Telepon', 'phone' => '0812-3456-7890']);
    $tanpaTelepon = Customer::factory()->create(['name' => 'Pak Diam', 'phone' => null]);

    buatNotaSemen($semen, 1, 0, customerId: $denganTelepon->id);

    $this->actingAs(buatKasir())
        ->get(route('admin.kasbon.index'))
        ->assertSee('https://wa.me/6281234567890?text=', false)
        ->assertSee('Ingatkan lewat WhatsApp');

    buatNotaSemen($semen, 1, 0, customerId: $tanpaTelepon->id);

    $this->actingAs(buatKasir())
        ->get(route('admin.kasbon.index'))
        ->assertSee('Pak Diam');

    expect(substr_count($this->actingAs(buatKasir())->get(route('admin.kasbon.index'))->getContent(), 'Ingatkan lewat WhatsApp'))->toBe(1);
});

test('the WhatsApp recap text lists every customer and the total', function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
    $semen = siapkanSemen();
    $pak = Customer::factory()->create(['name' => 'Pak Asep']);
    buatNotaSemen($semen, 1, 0, customerId: $pak->id, dueDate: '2026-12-26');

    $this->actingAs(buatKasir())
        ->get(route('admin.kasbon.index'))
        ->assertSee('Rekap kasbon TB. Bintek, 19/12/2026')
        ->assertSee('1. Pak Asep: Rp 77.000 (bayar sebelum 26/12/2026)')
        ->assertSee('Total kasbon: Rp 77.000');

    Carbon::setTestNow();
});
