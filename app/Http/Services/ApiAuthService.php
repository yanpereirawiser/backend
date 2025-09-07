<?php

namespace App\Http\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApiAuthService
{
    protected $client;
    protected $store;

    public function __construct(ApiTokenCache $store)
    {
        $this->store = $store;

        $baseUrl = (string) config('integracoes_sap.base_url');
        $timeout = (int) config('integracoes_sap.timeout', 20);
        $verify  = (bool) config('integracoes_sap.verify_ssl', false);

        $this->client = new Client([
            'base_uri' => $baseUrl,
            'timeout'  => $timeout,
            'verify'   => $verify,
        ]);
    }

    public function getAccessToken()
    {
        $cached = $this->store->get();
        if ($cached) return $cached;

        $email = (string) config('integracoes_sap.login_email');
        $pass  = (string) config('integracoes_sap.login_pass');
        $path  = (string) config('integracoes_sap.login_path');

        try {
            $res  = $this->client->post($path, [
                'json'    => ['email' => $email, 'password' => $pass],
                'headers' => ['Accept' => 'application/json'],
            ]);
            $json = json_decode($res->getBody()->getContents(), true) ?: [];

            $token     = isset($json['access_token']) ? (string) $json['access_token'] : '';
            $expiresIn = isset($json['expires_in']) ? (int) $json['expires_in'] : 3600;

            if (!$token) {
                throw new \RuntimeException('Falha de login: access_token vazio.');
            }

            $this->store->put($token, $expiresIn);
            return $token;
        } catch (Throwable $e) {
            Log::error('Erro ao autenticar para obter access_token', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function invalidate()
    {
        $this->store->forget();
    }
}
