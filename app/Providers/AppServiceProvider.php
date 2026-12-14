<?php

namespace App\Providers;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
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
        \Carbon\Carbon::setLocale(config('app.locale')); // nama hari/bulan Indonesia untuk translatedFormat

        // Daftar yang disaring di PHP dipecah per halaman seperti query biasa
        Collection::macro('halaman', function (int $per = 10) {
            $page = LengthAwarePaginator::resolveCurrentPage();

            return (new LengthAwarePaginator($this->forPage($page, $per)->values(), $this->count(), $per, $page,
                ['path' => LengthAwarePaginator::resolveCurrentPath()]))->withQueryString();
        });
    }
}
