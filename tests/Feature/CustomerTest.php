<?php

use App\Models\Customer;
use App\Models\User;

function buatKasir(): User
{
    return User::factory()->create(['role' => User::ROLE_KASIR]);
}

function buatPemilik(): User
{
    return User::factory()->create(['role' => User::ROLE_PEMILIK]);
}

// ---------- Akses ----------

test('guest is redirected to login from the customer pages', function () {
    $this->get(route('admin.customers.index'))->assertRedirect(route('login'));
    $this->get(route('admin.customers.create'))->assertRedirect(route('login'));
});

test('guest cannot create a customer', function () {
    $this->post(route('admin.customers.store'), ['name' => 'Orang Asing'])
        ->assertRedirect(route('login'));

    expect(Customer::count())->toBe(0);
});

test('kasir can open the customer list', function () {
    $this->actingAs(buatKasir())->get(route('admin.customers.index'))->assertOk();
});

test('pemilik can open the customer list', function () {
    $this->actingAs(buatPemilik())->get(route('admin.customers.index'))->assertOk();
});

// ---------- Daftar dan pencarian ----------

test('the list shows name, phone and address', function () {
    Customer::factory()->create([
        'name' => 'Pak Asep Tukang',
        'phone' => '081234567890',
        'address' => 'Jl. Contoh No. 5',
    ]);

    $this->actingAs(buatKasir())
        ->get(route('admin.customers.index'))
        ->assertOk()
        ->assertSee('Pak Asep Tukang')
        ->assertSee('081234567890')
        ->assertSee('Jl. Contoh No. 5');
});

test('search filters the list by name', function () {
    Customer::factory()->create(['name' => 'Pak Asep']);
    Customer::factory()->create(['name' => 'Bu Rina']);

    $this->actingAs(buatKasir())
        ->get(route('admin.customers.index', ['q' => 'asep']))
        ->assertOk()
        ->assertSee('Pak Asep')
        ->assertDontSee('Bu Rina');
});

test('search with no match says so', function () {
    Customer::factory()->create(['name' => 'Pak Asep']);

    $this->actingAs(buatKasir())
        ->get(route('admin.customers.index', ['q' => 'zzz']))
        ->assertOk()
        ->assertSee('Tidak ada pelanggan dengan nama itu.')
        ->assertDontSee('Pak Asep');
});

test('the list is split into pages of 20', function () {
    foreach (range(1, 25) as $i) {
        Customer::factory()->create(['name' => sprintf('Pelanggan %02d', $i)]);
    }

    $this->actingAs(buatKasir())
        ->get(route('admin.customers.index'))
        ->assertSee('Pelanggan 20')
        ->assertDontSee('Pelanggan 21');

    $this->actingAs(buatKasir())
        ->get(route('admin.customers.index', ['page' => 2]))
        ->assertSee('Pelanggan 21')
        ->assertDontSee('Pelanggan 20');
});

// ---------- Tambah ----------

test('kasir can add a customer', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.customers.store'), [
            'name' => 'Pak Asep',
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Contoh No. 5',
        ])
        ->assertRedirect(route('admin.customers.index'));

    $this->assertDatabaseHas('customers', [
        'name' => 'Pak Asep',
        'phone' => '0812-3456-7890',
        'address' => 'Jl. Contoh No. 5',
    ]);
});

test('address and phone are optional', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.customers.store'), ['name' => 'Pembeli Eceran'])
        ->assertRedirect(route('admin.customers.index'))
        ->assertSessionHasNoErrors();

    $customer = Customer::where('name', 'Pembeli Eceran')->first();

    expect($customer)->not->toBeNull();
    expect($customer->phone)->toBeNull();
    expect($customer->address)->toBeNull();
});

test('name is required', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.customers.store'), ['phone' => '08123'])
        ->assertSessionHasErrors('name');

    expect(Customer::count())->toBe(0);
});

test('phone with letters is rejected', function () {
    $this->actingAs(buatKasir())
        ->post(route('admin.customers.store'), ['name' => 'Pak Asep', 'phone' => '08abc123'])
        ->assertSessionHasErrors('phone');

    expect(Customer::count())->toBe(0);
});

// ---------- Ubah ----------

test('the edit form shows the current data', function () {
    $customer = Customer::factory()->create(['name' => 'Pak Asep']);

    $this->actingAs(buatKasir())
        ->get(route('admin.customers.edit', $customer))
        ->assertOk()
        ->assertSee('Pak Asep');
});

test('kasir can change a customer', function () {
    $customer = Customer::factory()->create(['name' => 'Pak Asep', 'phone' => '08111']);

    $this->actingAs(buatKasir())
        ->put(route('admin.customers.update', $customer), [
            'name' => 'Pak Asep Baru',
            'phone' => '08222',
        ])
        ->assertRedirect(route('admin.customers.index'));

    $customer->refresh();

    expect($customer->name)->toBe('Pak Asep Baru');
    expect($customer->phone)->toBe('08222');
    expect(Customer::count())->toBe(1);
});
