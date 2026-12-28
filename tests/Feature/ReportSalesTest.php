<?php

use App\Models\Sale;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
});

// ---------- Akses ----------

test('guest is redirected to login from the sales report', function () {
    $this->get(route('admin.reports.sales'))->assertRedirect(route('login'));
});

test('kasir cannot open the sales report', function () {
    $this->actingAs(buatKasir())->get(route('admin.reports.sales'))->assertForbidden();
});

test('pemilik can open the sales report', function () {
    $this->actingAs(buatPemilik())->get(route('admin.reports.sales'))->assertOk();
});

// ---------- Isi laporan ----------

test('the report starts at the first of the month and ends today', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales'))
        ->assertSee('01/12/2026 sampai 19/12/2026')
        ->assertSee('value="2026-12-01"', false)
        ->assertSee('value="2026-12-19"', false);
});

test('the report says so when there were no sales', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales'))
        ->assertSee('Tidak ada penjualan pada rentang ini.');
});

test('each day shows its notes, turnover and money received', function () {
    buatNotaPada('2026-12-18 09:00:00', 154000, 154000);
    buatNotaPada('2026-12-18 14:00:00', 77000, 50000);
    buatNotaPada('2026-12-19 08:30:00', 26000, 26000, 'transfer');

    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales'))
        ->assertSeeInOrder(['19/12/2026', 'Rp 26.000', '18/12/2026', 'Rp 231.000', 'Rp 204.000'])
        ->assertSee('Rp 257.000')
        ->assertSee('Rp 230.000');
});

test('the totals split money received into cash and transfer', function () {
    buatNotaPada('2026-12-18 09:00:00', 100000, 100000, 'tunai');
    buatNotaPada('2026-12-18 10:00:00', 60000, 60000, 'transfer');
    buatNotaPada('2026-12-19 08:00:00', 40000, 40000, 'tunai');

    $response = $this->actingAs(buatPemilik())->get(route('admin.reports.sales'));

    expect($response->viewData('totalTurnover'))->toBe(200000)
        ->and($response->viewData('totalNotas'))->toBe(3)
        ->and($response->viewData('totalReceived'))->toBe(200000)
        ->and($response->viewData('totalCash'))->toBe(140000)
        ->and($response->viewData('totalTransfer'))->toBe(60000);
});

test('cancelled notes are left out and counted in a note', function () {
    buatNotaPada('2026-12-18 09:00:00', 100000, 100000);
    $batal = buatNotaPada('2026-12-18 10:00:00', 900000, 900000);
    $batal->update(['status' => Sale::STATUS_CANCELLED]);

    $response = $this->actingAs(buatPemilik())->get(route('admin.reports.sales'));

    expect($response->viewData('totalTurnover'))->toBe(100000)
        ->and($response->viewData('totalReceived'))->toBe(100000);

    $response->assertSee('1 nota dibatalkan, tidak dihitung.');
});

test('a kasbon payment counts as money received on the day it was paid', function () {
    $nota = buatNotaPada('2026-12-10 09:00:00', 200000, 50000);
    $nota->payments()->create([
        'user_id' => buatKasir()->id,
        'amount' => 150000,
        'method' => 'tunai',
        'paid_at' => '2026-12-19 09:00:00',
    ]);

    $response = $this->actingAs(buatPemilik())->get(route('admin.reports.sales'));
    $rows = $response->viewData('rows');

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['date']->toDateString())->toBe('2026-12-19')
        ->and($rows[0]['turnover'])->toBe(0)
        ->and($rows[0]['received'])->toBe(150000)
        ->and($rows[1]['date']->toDateString())->toBe('2026-12-10')
        ->and($rows[1]['turnover'])->toBe(200000)
        ->and($rows[1]['received'])->toBe(50000);
});

test('the turnover of a day matches the sale list of that day', function () {
    buatNotaPada('2026-12-18 09:00:00', 154000, 154000);
    buatNotaPada('2026-12-18 14:00:00', 77000, 0);
    $pemilik = buatPemilik();

    $laporan = $this->actingAs($pemilik)->get(route('admin.reports.sales'))->viewData('rows')[0];
    $daftar = $this->actingAs($pemilik)->get(route('admin.sales.index', ['tanggal' => '2026-12-18']))->viewData('turnover');

    expect($laporan['turnover'])->toBe($daftar)->toBe(231000);
});

test('a note just before and just after midnight lands on the right day', function () {
    buatNotaPada('2026-12-17 23:59:59', 10000, 10000);
    buatNotaPada('2026-12-18 00:00:00', 20000, 20000);

    $rows = $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2026-12-18', 'sampai' => '2026-12-18']))
        ->viewData('rows');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['turnover'])->toBe(20000);
});

test('the last day of the range is included to the end of the day', function () {
    buatNotaPada('2026-12-18 23:59:59', 30000, 30000);

    $response = $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2026-12-18', 'sampai' => '2026-12-18']));

    expect($response->viewData('totalTurnover'))->toBe(30000);
});

test('notes outside the chosen range are left out', function () {
    buatNotaPada('2026-11-30 12:00:00', 500000, 500000);
    buatNotaPada('2026-12-05 12:00:00', 100000, 100000);

    $response = $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2026-12-01', 'sampai' => '2026-12-31']));

    expect($response->viewData('totalTurnover'))->toBe(100000);
});

test('a longer range can look back to earlier months', function () {
    buatNotaPada('2026-11-30 12:00:00', 500000, 500000);
    buatNotaPada('2026-12-05 12:00:00', 100000, 100000);

    $response = $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2026-11-01', 'sampai' => '2026-12-31']));

    expect($response->viewData('totalTurnover'))->toBe(600000);
});

// ---------- Pemeriksaan tanggal ----------

test('an end date before the start date is refused', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))
        ->assertSessionHasErrors(['sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
});

test('a range longer than a year is refused', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2025-01-01', 'sampai' => '2026-12-19']))
        ->assertSessionHasErrors('sampai');
});

test('a range of exactly 366 days is accepted', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2025-12-19', 'sampai' => '2026-12-19']))
        ->assertSessionHasNoErrors()
        ->assertOk();
});

test('a range of 367 days is refused', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2025-12-18', 'sampai' => '2026-12-19']))
        ->assertSessionHasErrors(['sampai' => 'Rentang laporan paling lama 366 hari.']);
});

test('dates that are not dates are refused', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => 'kemarin']))
        ->assertSessionHasErrors('dari');
});

test('a start date alone runs until today', function () {
    buatNotaPada('2026-12-15 12:00:00', 100000, 100000);

    $response = $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2026-12-10']));

    expect($response->viewData('to')->toDateString())->toBe('2026-12-19')
        ->and($response->viewData('totalTurnover'))->toBe(100000);
});

test('an end date alone starts at the first of that month', function () {
    $response = $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['sampai' => '2026-11-20']));

    expect($response->viewData('from')->toDateString())->toBe('2026-11-01');
});

test('a start date in the future does not crash the page', function () {
    $this->actingAs(buatPemilik())
        ->get(route('admin.reports.sales', ['dari' => '2027-02-01']))
        ->assertOk()
        ->assertSee('Tidak ada penjualan pada rentang ini.');
});
