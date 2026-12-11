<?php

use App\Models\User;

// ---------- Hak akses halaman Kelola Pengguna ----------

test('guest is redirected to login from the user list', function () {
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
});

test('kasir cannot open the user list', function () {
    $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);

    $this->actingAs($kasir)
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

test('pemilik can open the user list', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)
        ->get(route('admin.users.index'))
        ->assertOk();
});

test('the user list shows names and roles', function () {
    $pemilik = User::factory()->create([
        'name' => 'Budi Pemilik',
        'role' => User::ROLE_PEMILIK,
    ]);
    User::factory()->create([
        'name' => 'Om X',
        'role' => User::ROLE_KASIR,
    ]);

    $this->actingAs($pemilik)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Budi Pemilik')
        ->assertSee('Om X')
        ->assertSee('Pemilik')
        ->assertSee('Kasir');
});

// ---------- Peran bawaan ----------

test('a new account is a kasir unless stated otherwise', function () {
    $user = User::create([
        'name' => 'Pegawai Baru',
        'email' => 'baru@example.com',
        'password' => 'PasswordKuat-2026',
    ]);

    expect($user->fresh()->role)->toBe(User::ROLE_KASIR);
    expect($user->fresh()->isPemilik())->toBeFalse();
});

test('role still cannot be set through mass assignment', function () {
    $user = User::create([
        'name' => 'Pegawai Nakal',
        'email' => 'nakal@example.com',
        'password' => 'PasswordKuat-2026',
        'role' => User::ROLE_PEMILIK,
    ]);

    expect($user->fresh()->role)->toBe(User::ROLE_KASIR);
});
