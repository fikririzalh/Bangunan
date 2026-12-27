<?php

use App\Models\User;

test('kasir sees the customer menu but not user management', function () {
    $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);

    $this->actingAs($kasir)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee(route('admin.customers.index'))
        ->assertDontSee(route('admin.users.index'));
});

test('pemilik sees both the customer menu and user management', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee(route('admin.customers.index'))
        ->assertSee(route('admin.users.index'));
});

test('the template demo menu is gone', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)
        ->get('/dashboard')
        ->assertDontSee('auth-register.html')
        ->assertDontSee('Error Pages');
});

test('both roles see the product menu', function () {
    $this->actingAs(buatKasir())
        ->get('/dashboard')
        ->assertSee(route('admin.products.index'));

    $this->actingAs(buatPemilik())
        ->get('/dashboard')
        ->assertSee(route('admin.products.index'));
});

test('both roles see the sale menus', function () {
    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee(route('admin.sales.create'))
            ->assertSee(route('admin.sales.index'));
    }
});

test('both roles see the kasbon menu', function () {
    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee(route('admin.kasbon.index'));
    }
});

test('both roles see the supplier debt menu', function () {
    foreach ([buatKasir(), buatPemilik()] as $user) {
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee(route('admin.supplier-bills.index'));
    }
});
