<?php

namespace App\Http\Middleware;

use Closure;
use Stevebauman\Location\Facades\Location;

class GeoBlockMiddleware
{
    /**
     * Países bloqueados (códigos ISO 3166-1 alpha-2)
     * FR = França, CN = China, RU = Rússia
     */
    protected $blockedCountries = ['FR', 'CN', 'RU'];

    public function handle($request, Closure $next)
    {
        // Pega a localização baseada no IP de quem faz a requisição
        $position = Location::get($request->ip());

        // Se conseguir identificar a localização e o país estiver na lista negra
        if ($position && in_array($position->countryCode, $this->blockedCountries)) {

            // Log opcional para você monitorar no Sentry ou logs locais
            \Log::warning("Acesso bloqueado por Geolocalização: IP {$request->ip()} de {$position->countryName}");

            abort(403, 'Access denied for your region.');
        }

        return $next($request);
    }
}
