<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
});

test('guest is redirected to login from the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the template demo content is gone', function () {
    $this->actingAs(buatPemilik())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Website Traffic')
        ->assertDontSee('Monthly Sales')
        ->assertSee('Nota hari ini');
});

test('both roles can open the dashboard and see the quick buttons', function () {
    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.sales.create'))
            ->assertSee(route('admin.supplier-bills.create'));
    }
});

test('pemilik sees turnover and supplier debt, kasir does not', function () {
    $this->actingAs(buatPemilik())
        ->get(route('dashboard'))
        ->assertSee('Omzet hari ini')
        ->assertSee('Hutang supplier');

    $this->actingAs(buatKasir())
        ->get(route('dashboard'))
        ->assertDontSee('Omzet hari ini')
        ->assertDontSee('Hutang supplier')
        ->assertSee('Kasbon belum lunas')
        ->assertSee('Stok perlu dicek');
});

test('today turnover and note count leave out other days and cancelled notes', function () {
    buatNotaPada('2026-12-19 08:00:00', 100000, 100000);
    buatNotaPada('2026-12-19 09:00:00', 50000, 50000);
    buatNotaPada('2026-12-18 23:59:59', 999000, 999000);
    buatNotaPada('2026-12-19 09:30:00', 777000, 777000)->update(['status' => Sale::STATUS_CANCELLED]);

    $response = $this->actingAs(buatPemilik())->get(route('dashboard'));

    expect($response->viewData('turnover'))->toBe(150000)
        ->and($response->viewData('saleCount'))->toBe(2);

    $response->assertSee('Rp 150.000');
});

test('the dashboard starts with zeros when nothing happened', function () {
    $response = $this->actingAs(buatPemilik())->get(route('dashboard'));

    expect($response->viewData('turnover'))->toBe(0)
        ->and($response->viewData('saleCount'))->toBe(0)
        ->and($response->viewData('kasbonTotal'))->toBe(0)
        ->and($response->viewData('supplierTotal'))->toBe(0)
        ->and($response->viewData('stockNegative'))->toBe(0);
});

test('kasbon totals count unpaid notes of customers and mark late ones', function () {
    $pak = Customer::factory()->create();
    $bu = Customer::factory()->create();

    buatNotaPada('2026-12-10 09:00:00', 200000, 50000, customerId: $pak->id, dueDate: '2026-12-15');   // sisa 150.000, lewat
    buatNotaPada('2026-12-12 09:00:00', 100000, 40000, customerId: $pak->id, dueDate: '2026-12-26');   // sisa 60.000
    buatNotaPada('2026-12-18 09:00:00', 80000, 0, customerId: $bu->id, dueDate: '2026-12-25');         // sisa 80.000
    buatNotaPada('2026-12-18 10:00:00', 90000, 90000, customerId: $bu->id);                            // lunas
    buatNotaPada('2026-12-18 11:00:00', 70000, 0, customerId: $bu->id)->update(['status' => Sale::STATUS_CANCELLED]);

    $response = $this->actingAs(buatKasir())->get(route('dashboard'));

    expect($response->viewData('kasbonTotal'))->toBe(290000)
        ->and($response->viewData('kasbonCustomers'))->toBe(2)
        ->and($response->viewData('kasbonOverdue'))->toBe(1);

    $response->assertSee('Rp 290.000')
        ->assertSee('2 pelanggan')
        ->assertSee('1 lewat batas');
});

test('a kasbon due today is not yet marked late', function () {
    $pak = Customer::factory()->create();
    buatNotaPada('2026-12-12 09:00:00', 100000, 0, customerId: $pak->id, dueDate: '2026-12-19');

    $response = $this->actingAs(buatKasir())->get(route('dashboard'));

    expect($response->viewData('kasbonOverdue'))->toBe(0);
    $response->assertDontSee('lewat batas');
});

test('the kasbon total on the dashboard equals the total on the kasbon page', function () {
    $pak = Customer::factory()->create();
    $bu = Customer::factory()->create();

    buatNotaPada('2026-12-10 09:00:00', 200000, 50000, customerId: $pak->id, dueDate: '2026-12-15');
    buatNotaPada('2026-12-18 09:00:00', 80000, 30000, customerId: $bu->id);

    $kasir = buatKasir();

    $dashboard = $this->actingAs($kasir)->get(route('dashboard'))->viewData('kasbonTotal');
    $halaman = $this->actingAs($kasir)->get(route('admin.kasbon.index'))->viewData('total');

    expect($dashboard)->toBe($halaman)->toBe(200000);
});

test('supplier debt counts unpaid bills and marks late ones', function () {
    $pemilik = buatPemilik();

    buatBon(1000000, null, '2026-12-10');                    // lewat
    buatBon(500000, null, '2026-12-30');
    $lunas = buatBon(300000);
    buatBon(700000)->forceFill(['status' => 'cancelled'])->save();

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.payments.store', $lunas), ['amount' => '300000', 'method' => 'tunai']);

    $response = $this->actingAs($pemilik)->get(route('dashboard'));

    expect($response->viewData('supplierTotal'))->toBe(1500000)
        ->and($response->viewData('supplierOverdue'))->toBe(1);

    $response->assertSee('Rp 1.500.000')->assertSee('1 bon lewat batas');
});

test('the supplier debt on the dashboard equals the total on the supplier page', function () {
    buatBon(1000000, null, '2026-12-10');
    buatBon(250000);

    $pemilik = buatPemilik();

    $dashboard = $this->actingAs($pemilik)->get(route('dashboard'))->viewData('supplierTotal');
    $halaman = $this->actingAs($pemilik)->get(route('admin.supplier-bills.index'))->viewData('total');

    expect($dashboard)->toBe($halaman)->toBe(1250000);
});

test('the stock card counts empty and negative items and ignores uncounted ones', function () {
    Product::factory()->create(['stock' => 0, 'track_stock' => true]);
    Product::factory()->create(['stock' => -2, 'track_stock' => true]);
    Product::factory()->create(['stock' => -1, 'track_stock' => true]);
    Product::factory()->create(['stock' => 5, 'track_stock' => true]);
    Product::factory()->create(['stock' => 0, 'track_stock' => false]);

    $response = $this->actingAs(buatKasir())->get(route('dashboard'));

    expect($response->viewData('stockEmpty'))->toBe(1)
        ->and($response->viewData('stockNegative'))->toBe(2);

    $response->assertSee('1 habis, 2 minus');
});

test('the dashboard cards link to the pages behind them', function () {
    $this->actingAs(buatPemilik())
        ->get(route('dashboard'))
        ->assertSee(route('admin.reports.sales'))
        ->assertSee(route('admin.sales.index'))
        ->assertSee(route('admin.kasbon.index'))
        ->assertSee(route('admin.supplier-bills.index'))
        ->assertSee(route('admin.reports.stock', ['tampil' => 'habis']));
});

test('the pages no longer load the chart scripts of the template', function () {
    $this->actingAs(buatPemilik())
        ->get(route('dashboard'))
        ->assertDontSee('apexcharts')
        ->assertDontSee('analytics-dashboard.init.js');
});
