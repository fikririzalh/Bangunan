<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Akun yang sudah ada memakai role bawaan 'user'.
        // Toko hanya punya pemilik dan kasir, jadi akun lama dijadikan pemilik.
        DB::table('users')->where('role', 'user')->update(['role' => 'pemilik']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'pemilik')->update(['role' => 'user']);
    }
};
