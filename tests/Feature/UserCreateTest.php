<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

function dataPenggunaBaru(array $ganti = []): array
{
    return array_merge([
        'name' => 'Om Y',
        'email' => 'omy@example.com',
        'phone' => '08123456789',
        'role' => User::ROLE_KASIR,
        'password' => 'PasswordKuat-2026',
        'password_confirmation' => 'PasswordKuat-2026',
    ], $ganti);
}

// ---------- Hak akses ----------

test('kasir cannot open the add user form', function () {
    $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);

    $this->actingAs($kasir)->get(route('admin.users.create'))->assertForbidden();
});

test('kasir cannot create an account', function () {
    $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);

    $this->actingAs($kasir)
        ->post(route('admin.users.store'), dataPenggunaBaru())
        ->assertForbidden();

    expect(User::where('email', 'omy@example.com')->exists())->toBeFalse();
});

test('guest cannot create an account', function () {
    $this->post(route('admin.users.store'), dataPenggunaBaru())
        ->assertRedirect(route('login'));
});

// ---------- Pemilik membuat akun ----------

test('pemilik can open the add user form', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)->get(route('admin.users.create'))->assertOk();
});

test('pemilik can create a kasir account', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)
        ->post(route('admin.users.store'), dataPenggunaBaru())
        ->assertRedirect(route('admin.users.index'));

    $baru = User::where('email', 'omy@example.com')->first();

    expect($baru)->not->toBeNull();
    expect($baru->role)->toBe(User::ROLE_KASIR);
    expect($baru->phone)->toBe('08123456789');
});

test('the new password is stored hashed, not as plain text', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)->post(route('admin.users.store'), dataPenggunaBaru());

    $baru = User::where('email', 'omy@example.com')->first();

    expect($baru->password)->not->toBe('PasswordKuat-2026');
    expect(Hash::check('PasswordKuat-2026', $baru->password))->toBeTrue();
});

test('a newly created kasir is marked verified and can reach the dashboard', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)->post(route('admin.users.store'), dataPenggunaBaru());

    $baru = User::where('email', 'omy@example.com')->first();

    // Akun buatan pemilik langsung dianggap terverifikasi.
    expect($baru->email_verified_at)->not->toBeNull();

    $this->actingAs($baru)->get('/dashboard')->assertOk();
});

// ---------- Validasi ----------

test('email must be unique', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);
    User::factory()->create(['email' => 'omy@example.com']);

    $this->actingAs($pemilik)
        ->post(route('admin.users.store'), dataPenggunaBaru())
        ->assertSessionHasErrors('email');
});

test('weak password is rejected', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)
        ->post(route('admin.users.store'), dataPenggunaBaru([
            'password' => '123',
            'password_confirmation' => '123',
        ]))
        ->assertSessionHasErrors('password');

    expect(User::where('email', 'omy@example.com')->exists())->toBeFalse();
});

test('an unknown role is rejected', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)
        ->post(route('admin.users.store'), dataPenggunaBaru(['role' => 'superadmin']))
        ->assertSessionHasErrors('role');

    expect(User::where('email', 'omy@example.com')->exists())->toBeFalse();
});

test('name email role and password are required', function () {
    $pemilik = User::factory()->create(['role' => User::ROLE_PEMILIK]);

    $this->actingAs($pemilik)
        ->post(route('admin.users.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'role', 'password']);
});
