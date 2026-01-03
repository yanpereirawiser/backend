<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class ApiTokenCache
{
    protected $cacheKey;
    protected $clockSkew;

    public function __construct()
    {
        // lê direto do config (sem parâmetros no construtor)
        $this->cacheKey  = (string) config('integracoes_sap.cache_key', 'sap_api_access_token');
        $this->clockSkew = (int)    config('integracoes_sap.clock_skew', 60);
    }

    public function put($token, $expiresIn)
    {
        $ttl = max(1, ((int) $expiresIn) - $this->clockSkew);

        Cache::put($this->cacheKey, [
            'access_token' => $token,
            'expires_at'   => time() + $ttl,
        ], $ttl);

        // opcional: sessão por usuário
        Session::put($this->cacheKey, [
            'access_token' => $token,
            'expires_at'   => time() + $ttl,
        ]);
    }

    public function get()
    {
        $sess = Session::get($this->cacheKey);
        if (is_array($sess) && !empty($sess['access_token']) && ($sess['expires_at'] ?? 0) > time()) {
            return $sess['access_token'];
        }

        $data = Cache::get($this->cacheKey);
        if (is_array($data) && !empty($data['access_token']) && ($data['expires_at'] ?? 0) > time()) {
            return $data['access_token'];
        }

        return null;
    }

    public function forget()
    {
        Cache::forget($this->cacheKey);
        Session::forget($this->cacheKey);
    }
}
