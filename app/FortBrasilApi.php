<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use GuzzleHttp\Client;

class FortBrasilApi extends Model
{

    private $user = "f3b10174926bbd07cfeba7dce9d6c7b3";
    private $pass = "dd4363c2c3dbb3ffb8ae9f79391375bb";
    private $token;
    private $client;
    private $clientLogin;
    private $base_url = "https://apifortbrasil.azurewebsites.net/";

    

    public function __construct()
    {
        $url_login = "auth/login";
        $this->clientLogin = new Client([
            'headers' => [
                'Accept' => 'application/json'
            ],
        ]);
        $ret = $this->clientLogin->request('post',
            $this->base_url.$url_login,
            [
                'json' => [
                        "clientId"=>"f3b10174926bbd07cfeba7dce9d6c7b3",
                        // "clientId"=>"f3b10174926bbd07cfeba7dce9d6c7b",
                        "clientSecret"=>"dd4363c2c3dbb3ffb8ae9f79391375bb"
                ]
            ]
        );
        $body = json_decode($ret->getBody());
        $this->token = $body->data->token;
        $this->client = new Client([
            'headers' => [
                'Accept' => 'application/json',
                'x-access-token' => $this->token,
            ],
        ]);
    }

    public function getSmsToken($telefone,$cpf){
        //POST - https://apifortbrasil.azurewebsites.net/user/code-validation-cellphone
        //BODY - cpf,nome,celular
         $ret = $this->client->request('post',
            $this->base_url.'user/code-validation-cellphone',
            [
                'json' => [
                        "cpf"=>$cpf,
                        "nome"=>"",
                        "celular"=>$telefone
                ]
            ]
        );
        $body = json_decode($ret->getBody());
        return $body;
    }

    public function validaSmsToken($token,$tel_masc){
        //GET https://apifortbrasil.azurewebsites.net/user/check-code-validation?cellphone=85*********5969&code=530418&mail=
        $ret = $this->client->request('get',
            $this->base_url."user/check-code-validation?cellphone=$tel_masc&code=$token&mail="
        );
        $body = json_decode($ret->getBody());
        return $body;
    }

    public function getDadosCartao($cpf){
        $ret = $this->client->request('get',
            $this->base_url."/client/cards/$cpf"
        );
        $body = json_decode($ret->getBody());
        return $body;

    }

    public function segundaVia($contrato,$cpf){
        //GET - https://apifortbrasil.azurewebsites.net/agreement/ticket-base64/account?accountID=1140898&cpf=07167689416
        $ret = $this->client->request('get',
            $this->base_url."agreement/ticket-base64/account?accountID=$contrato&cpf=$cpf"
        );
        $body = json_decode($ret->getBody());
        return $body;

    }

}
