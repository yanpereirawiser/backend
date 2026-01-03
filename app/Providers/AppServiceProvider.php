<?php

namespace App\Providers;

use App\NGas\NGasLotes;
use App\Observers\NGasLotesObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Força o esquema HTTPS se o cabeçalho X-Forwarded-Proto estiver presente
        // Isso resolve o loop de redirecionamento (ERR_TOO_MANY_REDIRECTS)
        // if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        //     URL::forceScheme('https');
        // }

        // Configurações de Localização e Schema
        \Carbon\Carbon::setLocale('pt_BR.utf8');
        setlocale(LC_TIME, 'pt_BR.utf8');
        \Schema::defaultStringLength(191);

        // Observers
        NGasLotes::observe(NGasLotesObserver::class);

        // Macros de Resposta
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
