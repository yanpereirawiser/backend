<?php

namespace App\Providers;

use App\NGas\NGasLotes;
use App\Observers\NGasLotesObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
        \Carbon\Carbon::setLocale('pt_BR.utf8');
        setlocale(LC_TIME, 'pt_BR.utf8');
        \Schema::defaultStringLength(191);
        NGasLotes::observe(NGasLotesObserver::class);
    \Response::macro('attachment', function ($content) {

      $headers = [
        'Content-type'        => 'text/csv',
        'Content-Disposition' => 'attachment; filename="download.csv"',
      ];

      return \Response::make($content, 200, $headers);
    });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
