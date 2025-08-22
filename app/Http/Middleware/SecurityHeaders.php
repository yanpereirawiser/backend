<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Headers de segurança essenciais
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

                // Content Security Policy - mais flexível para desenvolvimento
        if (app()->environment('local', 'development')) {
            $csp = "default-src 'self'; " .
                   "script-src 'self' 'unsafe-inline' 'unsafe-eval'; " .
                   "style-src 'self' 'unsafe-inline'; " .
                   "img-src 'self' data: https:; " .
                   "font-src 'self' data:; " .
                   "connect-src 'self' http://localhost:* https://localhost:* ws://localhost:* wss://localhost:*; " .
                   "frame-ancestors 'self';";
        } else {
            $csp = "default-src 'self' https://front-devvalegas.wisertecnologia.com.br https://valegasngd.com.br https://backend-devvalegas.wisertecnologia.com.br https://aping.wisertecnologia.com.br; " .
                   "script-src 'self' https://front-devvalegas.wisertecnologia.com.br https://valegasngd.com.br https://backend-devvalegas.wisertecnologia.com.br https://aping.wisertecnologia.com.br 'unsafe-inline' 'unsafe-eval'; " .
                   "style-src 'self' https://front-devvalegas.wisertecnologia.com.br https://valegasngd.com.br https://backend-devvalegas.wisertecnologia.com.br https://aping.wisertecnologia.com.br 'unsafe-inline'; " .
                   "img-src 'self' https://front-devvalegas.wisertecnologia.com.br https://valegasngd.com.br https://backend-devvalegas.wisertecnologia.com.br https://aping.wisertecnologia.com.br data: https:; " .
                   "font-src 'self' https://front-devvalegas.wisertecnologia.com.br https://valegasngd.com.br https://backend-devvalegas.wisertecnologia.com.br https://aping.wisertecnologia.com.br data:; " .
                   "connect-src 'self' https://front-devvalegas.wisertecnologia.com.br https://valegasngd.com.br https://backend-devvalegas.wisertecnologia.com.br https://aping.wisertecnologia.com.br; " .
                   "frame-ancestors 'self';";
        }

        $response->headers->set('Content-Security-Policy', $csp);

        // Strict Transport Security (HSTS) - apenas em produção com HTTPS
        if (app()->environment('production') && $request->isSecure() && !$request->is('localhost') && !$request->is('127.0.0.1')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // Permissions Policy (anteriormente Feature Policy)
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        // Cache Control para páginas sensíveis
        if ($request->is('login*') || $request->is('auth*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
