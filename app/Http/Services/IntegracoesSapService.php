<?php

namespace App\Http\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Throwable;

class IntegracoesSapService
{
    protected $client;
    protected $auth;

    public function __construct(ApiAuthService $auth)
    {
        $this->auth = $auth;

        $baseUrl = (string) config('integracoes_sap.base_url');
        $timeout = (int) config('integracoes_sap.timeout', 20);
        $verify  = (bool) config('integracoes_sap.verify_ssl', false);

        $this->client = new Client([
            'base_uri' => $baseUrl,
            'timeout'  => $timeout,
            'verify'   => $verify,
        ]);
    }

    protected function authHeaders()
    {
        $token = $this->auth->getAccessToken();
        return [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $token,
        ];
    }

    public function obterCodigoRevendedorPorCpfCnpj($cpfCnpj)
    {
        $cpfCnpj = preg_replace('/\D+/', '', $cpfCnpj ?? '');
        try {
            $res  = $this->client->get('/revendedores/codigo/' . $cpfCnpj, [
                'headers' => $this->authHeaders(),
            ]);
            $json = json_decode($res->getBody()->getContents(), true);

            return isset($json['codigo']) ? $json['codigo']
                 : (isset($json['data']['codigo']) ? $json['data']['codigo'] : null);
        } catch (Throwable $e) {
            Log::warning('Falha ao obter código do revendedor', [
                'cpfCnpj' => $cpfCnpj,
                'error'   => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function criarNotaDebitoFuncionarios(array $payload)
    {
        return $this->postJson('/api/v1/integracao_genesis/funcionarios/criar_nota_debito', $payload);
    }

    public function criarNotaCreditoSocial(array $payload)
    {
        return $this->postJson('/sap/nota-credito', $payload);
    }

    public function criarNotaCreditoFuncionarios(array $payload)
    {
        return $this->postJson('/api/v1/integracao_genesis/funcionarios/criar_nota_credito', $payload);
    }

    public function criarOrdemVendaSocial(array $payload)
    {
        return $this->postJson('/api/v1/integracao_genesis/social/criar_ordem_venda', $payload);
    }

    public function atualizarDocumentoFaturamentoRecibo($idRecibo, $numeroDocumento)
    {
        return $this->putJson('/sap/recibos/documento', [
            'id_recibo'                    => (int) $idRecibo,
            'numero_documento_faturamento' => (string) $numeroDocumento,
        ]);
    }

    protected function postJson($uri, array $payload)
    {
        try {
            $res = $this->client->post($uri, [
                'headers' => $this->authHeaders(),
                'json'    => $payload,
            ]);
            return json_decode($res->getBody()->getContents(), true) ?: [];
        } catch (Throwable $e) {
            Log::error("Erro ao POST {$uri}", ['payload' => $payload, 'error' => $e->getMessage()]);
            if (method_exists($e, 'getResponse') && $e->getResponse() && $e->getResponse()->getStatusCode() === 401) {
                $this->auth->invalidate();
                $res = $this->client->post($uri, [
                    'headers' => $this->authHeaders(),
                    'json'    => $payload,
                ]);
                return json_decode($res->getBody()->getContents(), true) ?: [];
            }
            throw $e;
        }
    }

    protected function putJson($uri, array $payload)
    {
        try {
            $res = $this->client->put($uri, [
                'headers' => $this->authHeaders(),
                'json'    => $payload,
            ]);
            return json_decode($res->getBody()->getContents(), true) ?: [];
        } catch (Throwable $e) {
            Log::error("Erro ao PUT {$uri}", ['payload' => $payload, 'error' => $e->getMessage()]);
            if (method_exists($e, 'getResponse') && $e->getResponse() && $e->getResponse()->getStatusCode() === 401) {
                $this->auth->invalidate();
                $res = $this->client->put($uri, [
                    'headers' => $this->authHeaders(),
                    'json'    => $payload,
                ]);
                return json_decode($res->getBody()->getContents(), true) ?: [];
            }
            throw $e;
        }
    }
}
