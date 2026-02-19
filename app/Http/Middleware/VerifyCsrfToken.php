<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        'bot/*',
        'https://webhooks.fpenatech.com.br/bot/getupdates',
        '902890219:AAG_nWKlImiM_J3OUdDnN9HDmZJOxsUM3os/webhook',
        '/',
        '/msgConecta',
        '/msgEsmaltec',
        '/msgBotZap',
        '/getMessagesFromApp',
        'api/twilioWhatsapp',
        'api/incoming-webhook',
        'api/cbkWts',
        'msgfortbrasil',
        'msgNgas',
        'api/wc/*',
        'saml2/*/acs',
        'saml2/acs',
        'confirmar_login'
    ];
}
