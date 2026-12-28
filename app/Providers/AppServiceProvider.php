<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        // Tampilan nomor halaman memakai Bootstrap, sama dengan template.
        Paginator::useBootstrapFive();

        // Hak akses dinamai dari pekerjaannya, bukan dari jabatannya.
        Gate::define('kelola-pengguna', fn (User $user) => $user->isPemilik());

        Gate::define('kelola-barang', fn (User $user) => $user->isPemilik());

        Gate::define('ubah-harga-nota', fn (User $user) => $user->isPemilik());
        Gate::define('batalkan-nota', fn (User $user) => $user->isPemilik());
        Gate::define('kelola-hutang-supplier', fn (User $user) => $user->isPemilik());
        Gate::define('lihat-omzet', fn (User $user) => $user->isPemilik());
    }
}
