<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TalkEasy extends Model
{
    private $url = 'http://172.30.5.3';
    // private $port = '8181';
    private $port = '81'; # produção
    private $sufixo = 'WebServices/WebServiceActivox.asmx/';
    // private $chave = 'sXOcqYDcVlNZHZL/t6i8oA==';
    private $chave = 'sXOcqYDcVlNZHZL/t6i8oA=='; # produção
    private $url_local;
    private $client;

    public function __construct()
    {
        $this->client = new \GuzzleHttp\Client();
        $this->url_local = $this->url . ":" . $this->port . "/" . $this->sufixo;
    }

    private function getChave()
    {
        return $this->chave;
    }

    public function fixDate($data)
    {
        $fix = explode('T', $data)[0];
        $endfix = explode('T', $data)[1];

        $dt = explode('-', $fix)[0] . "-" . explode('-', $fix)[2] . "-" . explode('-', $fix)[1];
        return $dt . "T" . $endfix;
    }

    public function makePostRequest($endpoint, $params)
    {
        if (!empty($params)) {
            foreach ($params as $param => $val) {
                $myBody[$param] = $val;
            }
        }
        $myBody['observacao'] = "";
        if (isset($myBody['dt-nasc'])) {
            unset($myBody['dt-nasc']);
        }
        if (isset($myBody['dependente'])) {
            $myBody['dependente'] = [$myBody['dependente']];
        }
        !empty($myBody['numero_contato']) ? $myBody['observacao'] .= "Contato: " . $myBody['numero_contato'] . "\n" :  "";
        !empty($myBody['operadora']) ? $myBody['observacao'] .= "Operadora: " . $myBody['operadora'] . "\n" :  "";
        !empty($myBody['possibilidade_desbloqueio']) ? $myBody['observacao'] .= "Possibilidade de Desbloqueio: " . $myBody['possibilidade_desbloqueio'] . "\n" :  "";
        if (!empty($myBody['possibilidade_desbloqueio'])) {
            unset($myBody['possibilidade_desbloqueio']);
        }
        // dd($myBody['solicitacao_beneficios'],'Vale alimentação');
        // dd($myBody['solicitacao_beneficios_am'] );
        if (isset($myBody['solicitacao'])) {
            if ($myBody['solicitacao'] == 'Folha de pagamento') {
                $dataI = $myBody['periodo']['startDate'];
                $myBody['periodo']['startDate'] = $this->fixDate($myBody['periodo']['startDate']);
                $myBody['periodo']['endDate'] = $this->fixDate($myBody['periodo']['endDate']);

                // dd($this->fixDate($dataI));
                // $dataF = $myBody['periodo']['endDate'];
            }
        }
        if (isset($myBody['solicitacao_beneficios'])) {
            if ($myBody['solicitacao_beneficios'] == 'Vale alimentação') {
                !empty($myBody['periodo']['startDate']) ? $dataI = $myBody['periodo']['startDate'] : '';
                !empty($myBody['periodo']['startDate']) ? $myBody['periodo']['startDate'] = $this->fixDate($myBody['periodo']['startDate']) : '';
                !empty($myBody['periodo']['endDate']) ? $myBody['periodo']['endDate'] = $this->fixDate($myBody['periodo']['endDate']) : '';
            }
            if ($myBody['solicitacao_beneficios'] == 'Vale transporte') {
                $dataI = $myBody['periodo']['startDate'];
                $myBody['periodo']['startDate'] = $this->fixDate($myBody['periodo']['startDate']);
                $myBody['periodo']['endDate'] = $this->fixDate($myBody['periodo']['endDate']);
            }
        }
        if (isset($myBody['solicitacao_beneficios_am'])) {
            if ($myBody['solicitacao_beneficios_am'] == 'Emitir extrato de coparticipação Assistência Médica') {
                $dataI = $myBody['periodo']['startDate'];
                $myBody['periodo']['startDate'] = $this->fixDate($myBody['periodo']['startDate']);
                $myBody['periodo']['endDate'] = $this->fixDate($myBody['periodo']['endDate']);
            }
        }
        if (isset($myBody['solicitacao_beneficios_cf'])) {
            if ($myBody['solicitacao_beneficios_cf'] == 'Consultar saldo e extrato de beneficiário do Convênio Farmácia') {
                $dataI = $myBody['periodo']['startDate'];
                $myBody['periodo']['startDate'] = $this->fixDate($myBody['periodo']['startDate']);
                $myBody['periodo']['endDate'] = $this->fixDate($myBody['periodo']['endDate']);
            }
        }


        // dd($params, $myBody);

        $saida = [
            'queryResult' => [
                'outputContexts' => [
                    [
                        'name' => 'ctx-atendimento',
                        'parameters' => $myBody
                    ]
                ]
            ]
        ];
        // dd($this->url_local . $endpoint, json_encode($saida));
        $endPointFin = $this->url_local . $endpoint;
        $url = $endPointFin;
        $ch = \curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($saida));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json"));
        $result = curl_exec($ch);
        $response = $result;
        $jresp = json_decode($response);
        if (isset($jresp->d)) {
            $jbody = json_decode($jresp->d);
            return $jbody;
        } else {
            return $jresp;
        }
    }
    public function makeGetRequest($endpoint, $params)
    {
        $params['chave'] = $this->getChave();
        if (!empty($params)) {
            $params_txt = "?";
            foreach ($params as $param => $val) {
                if (strlen($params_txt) == 1) {
                    $params_txt .= "$param=$val";
                } else {
                    $params_txt .= "&$param=$val";
                }
            }
        }
        if (!empty($params_txt)) {
            $endPointFin = $this->url_local . $endpoint . $params_txt;
            $request = $this->client->request('GET', $endPointFin);
            $response = $request->getBody()->getContents();
            $xml = simplexml_load_string($response);
            $json_d = json_decode($xml);
            return $json_d;
        } else {
            return false;
        }
    }
}
