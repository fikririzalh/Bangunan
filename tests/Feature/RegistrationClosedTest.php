<?php

use App\Models\User;

// Akun hanya dibuat oleh pemilik. Pendaftaran publik ditutup.

test('guest cannot open the registration page', function () {
    $this->get('/register')->assertNotFound();
});

test('guest cannot create an account by posting to register', function () {
    $this->post('/register', [
        'name' => 'Orang Asing',
        'email' => 'asing@example.com',
        'password' => 'PasswordKuat-2026',
        'password_confirmation' => 'PasswordKuat-2026',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::where('email', 'asing@example.com')->exists())->toBeFalse();
});

test('login page does not offer a registration link', function () {
    $this->get('/login')
        ->assertOk()
        ->assertDontSee('Sign up')
        ->assertDontSee('/register');
});

// Alur kode verifikasi lama sudah dibuang, bukan sekadar disembunyikan.

test('old custom verification page is gone', function () {
    $this->get('/verify')->assertNotFound();
});

test('old custom login endpoint is gone', function () {
    $this->post('/admin/login', [
        'email' => 'siapa@example.com',
        'password' => 'password',
    ])->assertNotFound();
});
