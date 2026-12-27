<?php

namespace App\Providers;

use App\Models\User;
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
        // Dipakai di tampilan: @can('kelola', 'petani') ... @endcan
        // menampilkan tombol tambah/ubah/hapus hanya jika hak akses perannya "kelola".
        Gate::define('lihat', fn (User $user, string $fitur) => $user->bolehLihat($fitur));
        Gate::define('kelola', fn (User $user, string $fitur) => $user->bolehKelola($fitur));
    }
}