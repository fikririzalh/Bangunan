<?php

use App\Models\Supplier;
use App\Models\SupplierBill;
use Illuminate\Support\Carbon;

/**
 * Isian formulir bon yang sah. Isi bawaan boleh ditimpa.
 *
 * @param  array<string, mixed>  $timpa
 * @return array<string, mixed>
 */
function isianBon(array $timpa = []): array
{
    return array_merge([
        'bill_date' => now()->toDateString(),
        'amount' => '2500000',
    ], $timpa);
}

// ---------- Akses ----------

test('guest is redirected to login from the supplier bill pages', function () {
    $bon = buatBon(1000000);

    $this->get(route('admin.supplier-bills.index'))->assertRedirect(route('login'));
    $this->get(route('admin.supplier-bills.create'))->assertRedirect(route('login'));
    $this->get(route('admin.supplier-bills.show', $bon))->assertRedirect(route('login'));
    $this->post(route('admin.supplier-bills.store'), isianBon())->assertRedirect(route('login'));
});

test('kasir and pemilik can open the supplier bill pages', function () {
    $bon = buatBon(1000000);

    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)->get(route('admin.supplier-bills.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.supplier-bills.create'))->assertOk();
        $this->actingAs($user)->get(route('admin.supplier-bills.show', $bon))->assertOk();
    }
});

test('a bill that does not exist gives not found', function () {
    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.show', 9999))
        ->assertNotFound();
});

// ---------- Mencatat bon ----------

test('kasir can record a bill for an existing supplier', function () {
    $supplier = Supplier::factory()->create(['name' => 'Toko Bahan Contoh']);

    $this->actingAs($kasir = buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon([
            'supplier_id' => $supplier->id,
            'due_date' => now()->addDays(14)->toDateString(),
            'notes' => 'bon semen',
        ]))
        ->assertRedirect();

    $bon = SupplierBill::firstOrFail();

    expect($bon->supplier_id)->toBe($supplier->id)
        ->and($bon->amount)->toBe(2500000)
        ->and($bon->user_id)->toBe($kasir->id)
        ->and($bon->status)->toBe(SupplierBill::STATUS_ACTIVE)
        ->and($bon->notes)->toBe('bon semen')
        ->and($bon->remaining())->toBe(2500000);
});

test('after saving the bill page is shown', function () {
    $response = $this->actingAs(buatKasir())->post(route('admin.supplier-bills.store'), isianBon());

    $response->assertRedirect(route('admin.supplier-bills.show', SupplierBill::firstOrFail()));
});

test('a bill can be recorded without any supplier', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon())
        ->assertSessionHasNoErrors();

    expect(SupplierBill::firstOrFail()->supplier_id)->toBeNull();
});

test('a new supplier is created together with the bill', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon([
            'new_supplier_name' => 'CV Baru Contoh',
            'new_supplier_phone' => '0812-0000-1111',
        ]))
        ->assertSessionHasNoErrors();

    $supplier = Supplier::firstOrFail();

    expect($supplier->name)->toBe('CV Baru Contoh')
        ->and($supplier->phone)->toBe('0812-0000-1111')
        ->and(SupplierBill::firstOrFail()->supplier_id)->toBe($supplier->id);
});

test('typing the name of a known supplier reuses it, whatever the letter case', function () {
    $supplier = Supplier::factory()->create(['name' => 'Toko Bahan Contoh', 'phone' => '0811111111']);

    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon([
            'new_supplier_name' => '  toko BAHAN contoh ',
            'new_supplier_phone' => '0822222222',
        ]))
        ->assertSessionHasNoErrors();

    expect(Supplier::count())->toBe(1)
        ->and(SupplierBill::firstOrFail()->supplier_id)->toBe($supplier->id)
        ->and($supplier->fresh()->phone)->toBe('0811111111');
});

test('a chosen supplier wins over a typed new name', function () {
    $supplier = Supplier::factory()->create();

    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon([
            'supplier_id' => $supplier->id,
            'new_supplier_name' => 'Nama Lain',
        ]));

    expect(Supplier::count())->toBe(1)
        ->and(SupplierBill::firstOrFail()->supplier_id)->toBe($supplier->id);
});

test('wrong bill input is refused and nothing is saved', function (array $timpa) {
    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon($timpa))
        ->assertSessionHasErrors();

    expect(SupplierBill::count())->toBe(0)
        ->and(Supplier::count())->toBe(0);
})->with([
    'no amount' => [['amount' => '']],
    'zero amount' => [['amount' => '0']],
    'negative amount' => [['amount' => '-1000']],
    'amount with cents' => [['amount' => '1500.5']],
    'amount not a number' => [['amount' => 'banyak']],
    'amount above the limit' => [['amount' => '2000000001']],
    'no date' => [['bill_date' => '']],
    'date in the future' => [['bill_date' => '2999-01-01', 'new_supplier_name' => 'Tidak Jadi']],
    'date not a date' => [['bill_date' => 'kemarin']],
    'due date before the bill date' => [['due_date' => '2000-01-01']],
    'unknown supplier' => [['supplier_id' => 9999]],
    'phone with letters' => [['new_supplier_name' => 'CV Contoh', 'new_supplier_phone' => 'abc']],
    'notes too long' => [['notes' => str_repeat('a', 256)]],
]);

test('the highest allowed amount is accepted', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon(['amount' => '2000000000']))
        ->assertSessionHasNoErrors();

    expect(SupplierBill::firstOrFail()->amount)->toBe(2000000000);
});

test('a bill from the past can be recorded', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.supplier-bills.store'), isianBon(['bill_date' => now()->subDays(3)->toDateString()]))
        ->assertSessionHasNoErrors();

    expect(SupplierBill::count())->toBe(1);
});

test('the create page lists the known suppliers', function () {
    Supplier::factory()->create(['name' => 'Toko Sudah Ada']);

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.create'))
        ->assertSee('Toko Sudah Ada');
});

// ---------- Daftar hutang ----------

test('the page says so when there is no debt', function () {
    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.index'))
        ->assertSee('Tidak ada hutang supplier yang belum lunas.');
});

test('the bills of one supplier are added up and the total is shown', function () {
    $a = Supplier::factory()->create(['name' => 'Toko Satu']);
    $b = Supplier::factory()->create(['name' => 'Toko Dua']);

    buatBon(1000000, $a);
    buatBon(500000, $a);
    buatBon(750000, $b);

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.index'))
        ->assertSee('Toko Satu')
        ->assertSee('Toko Dua')
        ->assertSee('Rp 1.500.000')
        ->assertSee('Rp 750.000')
        ->assertSee('Rp 2.250.000');
});

test('bills without a supplier are listed under a plain heading', function () {
    buatBon(300000);

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.index'))
        ->assertSee('Tanpa nama supplier')
        ->assertSee('Rp 300.000');
});

test('a part payment lowers the debt shown', function () {
    $supplier = Supplier::factory()->create(['name' => 'Toko Satu']);
    $bon = buatBon(1000000, $supplier);

    $this->actingAs($pemilik = buatPemilik())
        ->post(route('admin.supplier-bills.payments.store', $bon), ['amount' => '400000', 'method' => 'tunai']);

    $this->actingAs($pemilik)
        ->get(route('admin.supplier-bills.index'))
        ->assertSee('Rp 600.000');
});

test('paid bills and cancelled bills are left out of the unpaid list', function () {
    $lunas = Supplier::factory()->create(['name' => 'Toko Lunas']);
    $batal = Supplier::factory()->create(['name' => 'Toko Batal']);
    $pemilik = buatPemilik();

    $bonLunas = buatBon(200000, $lunas);
    $bonBatal = buatBon(300000, $batal);

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.payments.store', $bonLunas), ['amount' => '200000', 'method' => 'tunai']);
    $this->actingAs($pemilik)->post(route('admin.supplier-bills.cancel', $bonBatal), ['cancel_reason' => 'salah catat']);

    $this->actingAs($pemilik)
        ->get(route('admin.supplier-bills.index'))
        ->assertDontSee('Toko Lunas')
        ->assertDontSee('Toko Batal')
        ->assertSee('Tidak ada hutang supplier yang belum lunas.');
});

test('the paid tab and the cancelled tab list their own bills', function () {
    $lunas = Supplier::factory()->create(['name' => 'Toko Lunas']);
    $batal = Supplier::factory()->create(['name' => 'Toko Batal']);
    $aktif = Supplier::factory()->create(['name' => 'Toko Aktif']);
    $pemilik = buatPemilik();

    $bonLunas = buatBon(200000, $lunas);
    $bonBatal = buatBon(300000, $batal);
    buatBon(400000, $aktif);

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.payments.store', $bonLunas), ['amount' => '200000', 'method' => 'tunai']);
    $this->actingAs($pemilik)->post(route('admin.supplier-bills.cancel', $bonBatal), ['cancel_reason' => 'salah catat']);

    $this->actingAs($pemilik)
        ->get(route('admin.supplier-bills.index', ['tampil' => 'lunas']))
        ->assertSee('Toko Lunas')
        ->assertDontSee('Toko Batal')
        ->assertDontSee('Toko Aktif');

    $this->actingAs($pemilik)
        ->get(route('admin.supplier-bills.index', ['tampil' => 'batal']))
        ->assertSee('Toko Batal')
        ->assertDontSee('Toko Lunas')
        ->assertDontSee('Toko Aktif');
});

test('an unknown tab falls back to the unpaid list', function () {
    $supplier = Supplier::factory()->create(['name' => 'Toko Aktif']);
    buatBon(400000, $supplier);

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.index', ['tampil' => 'apa-saja']))
        ->assertOk()
        ->assertSee('Toko Aktif');
});

test('a supplier past the due date is marked and listed first', function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
    $baru = Supplier::factory()->create(['name' => 'Toko Baru']);
    $lama = Supplier::factory()->create(['name' => 'Toko Lama']);

    buatBon(5000000, $baru, '2026-12-25');   // hutang lebih besar, belum lewat
    buatBon(100000, $lama, '2026-12-10');    // sudah lewat

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.index'))
        ->assertSeeInOrder(['Toko Lama', 'Lewat batas', 'Toko Baru', 'Batas 25/12/2026']);

    Carbon::setTestNow();
});

test('a due date of today is not yet late', function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
    buatBon(100000, Supplier::factory()->create(), '2026-12-19');

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.index'))
        ->assertDontSee('Lewat batas');

    Carbon::setTestNow();
});

test('isOverdue looks at the due date and the rest owed', function () {
    $today = Carbon::parse('2026-12-19 15:00:00');
    $pemilik = buatPemilik();

    $lewat = buatBon(100000, null, '2026-12-18');
    $hariIni = buatBon(100000, null, '2026-12-19');
    $tanpaBatas = buatBon(100000);
    $lunas = buatBon(100000, null, '2026-12-01');

    $this->actingAs($pemilik)->post(route('admin.supplier-bills.payments.store', $lunas), ['amount' => '100000', 'method' => 'tunai']);

    expect($lewat->isOverdue($today))->toBeTrue()
        ->and($hariIni->isOverdue($today))->toBeFalse()
        ->and($tanpaBatas->isOverdue($today))->toBeFalse()
        ->and($lunas->fresh()->isOverdue($today))->toBeFalse();
});

// ---------- Halaman bon ----------

test('the bill page shows the figures and who recorded it', function () {
    $supplier = Supplier::factory()->create(['name' => 'Toko Satu']);
    $bon = buatBon(1000000, $supplier, now()->addDays(7)->toDateString(), ['notes' => 'bon semen dan besi']);

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.show', $bon))
        ->assertSee('Toko Satu')
        ->assertSee('Rp 1.000.000')
        ->assertSee('Sisa hutang')
        ->assertSee('bon semen dan besi');
});

test('only pemilik sees the payment and cancel forms', function () {
    $bon = buatBon(1000000);

    $this->actingAs(buatKasir())
        ->get(route('admin.supplier-bills.show', $bon))
        ->assertDontSee('Catat pembayaran ke supplier')
        ->assertDontSee('Batalkan bon ini');

    $this->actingAs(buatPemilik())
        ->get(route('admin.supplier-bills.show', $bon))
        ->assertSee('Catat pembayaran ke supplier')
        ->assertSee('Batalkan bon ini');
});
