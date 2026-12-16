<?php

namespace App\Providers;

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
        // Menu "KPK Karyawan" di area member hanya ditampilkan untuk member
        // yang memang pernah terhubung ke NIK karyawan. Member biasa tidak
        // perlu tahu mekanisme ini ada.
        \Illuminate\Support\Facades\View::composer('layouts.member', function ($view) {
            $user = auth()->user();

            $view->with('navHasKpk', $user
                ? \App\Models\EmployeeLink::where('user_id', $user->id)->exists()
                : false);
        });
    }
}
