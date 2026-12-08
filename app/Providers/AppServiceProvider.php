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
        // Admin/pemilik kost: akses penuh pada semua operasi terotorisasi...
        // ...kecuali 'delete': policy tetap berjalan untuk proteksi data (mis. kamar terbooking).
        Gate::before(function (User $user, string $ability) {
            if (! $user->isAdmin()) {
                return null;
            }

            if ($ability === 'delete') {
                return null;
            }

            return true;
        });
    }
}
