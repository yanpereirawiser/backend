<?php

return [
    'base_url'   => env('NGAS_INTEGRACOES_SAP', ''),

    // endpoint de login que retorna: { access_token, token_type, expires_in }
    'login_path' => env('NGAS_INTEGRACOES_LOGIN_PATH', '/api/auth/login'),

    // credenciais para login
    'login_email' => env('NGAS_INTEGRACOES_USER', ''),  // ex: admin@admin.com
    'login_pass'  => env('NGAS_INTEGRACOES_PASS', ''),

    // cache
    'cache_key'   => env('NGAS_INTEGRACOES_CACHE_KEY', 'sap_api_access_token'),
    'clock_skew'  => env('NGAS_INTEGRACOES_CLOCK_SKEW', 60), // desconto (segundos) p/ evitar expirar no limite

    // http
    'timeout'     => env('NGAS_INTEGRACOES_TIMEOUT', 20),
    'verify_ssl'  => env('NGAS_INTEGRACOES_VERIFY_SSL', false), // true em produção!
];
