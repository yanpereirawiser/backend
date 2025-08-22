<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contrato;
set_time_limit(0);
class SoapRecupera extends Model
{
    protected $url = "http://fortbrasil-hml-api.recupera.com.br/RecuperaApi/RecuperaAPI.svc?wsdl";
    protected $user = "FORTSITE";
    protected $token = "709198-191111-017495-300101-000040-445066";
    protected $password = "acesso@2020";
    protected $soapClient;

    public function __construct()
    {
        
        try{
            $this->soapClient = new \SoapClient($this->url, array(
                'stream_context' => stream_context_create(
                    array('http' =>
                    array(
                        'protocol_version' => '1.0',
                        'header' => 'Connection: Close'
                    ))
                ),
                "connection_timeout" => '300'
            ));    
        }catch(Exception $e){
            return $e->getMessage();
        }
        
    }

    public function consultaCPF($cpf)
    {
        $token_var =   [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "cpf" => $cpf
        ];
        return  $this->soapClient->__soapCall("ConsultarClientePorCPF", [$token_var]);
    }

    public function ConsultarDividaEmAberto($cpf, $dataAtualizacaoCalculo, $descontoPercentual = 100)
    {
        // $chave = $cliente->chavesCliente;
        // if (!empty($chave->CodigoCredor)) {
            $token_var =   [
                "tokenAcesso" => [
                    "User" => $this->user,
                    "Token" => $this->token,
                    "Password" => $this->password
                ],
                "chaveCliente" => [
                    "CodigoCliente" => $cpf,
                    "CodigoCredor" => "1"
                ],
                "dataAtualizacaoCalculo" => $dataAtualizacaoCalculo,
                "descontoPercentual" => $descontoPercentual,
            ];
            return $this->soapClient->__soapCall("ConsultarDividaEmAberto", [$token_var]);
        // } else {
            // return false;
        // }
    }
    
    public function SolicitarOpcoesPagamentoComEntrada($cliente,$dataPagamento, $valorEntrada){
        $token_var =   [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "chaveCliente" => [
                "CodigoCliente" => $cliente->chavesCliente->CodigoCliente,
                "CodigoCredor" => $cliente->chavesCliente->CodigoCredor
            ],
            "dataPagamento" => $dataPagamento,
            "valorEntrada" => $valorEntrada,
            "DescontoPercentual" => '100',
        ];
        return  $this->soapClient->__soapCall("SolicitarOpcoesPagamentoComEntrada", [$token_var]);

    }

    public function SolicitarOpcoesPagamento($cpf,$dataPagamento){
         $token_var =   [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "chaveCliente" => [
                "CodigoCliente" => $cpf,
                "CodigoCredor" => '1'
            ],
            "dataPagamento" => $dataPagamento,
            "DescontoPercentual" => '100',
        ];
        return  $this->soapClient->__soapCall("SolicitarOpcoesPagamento", [$token_var]);
    }

    public function ConsultarOpcoesPagamento($cpf,$opcs){
        $token_var =    [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "chaveCliente" => [
                "CodigoCliente" => $cpf,
                "CodigoCredor" => "1"
            ],
            "codigoSolicitacaoOpcoesPagamento" => $opcs
        ];
        // dd($token_var);
        return  $this->soapClient->__soapCall("ConsultarOpcoesPagamento", [$token_var]);
    }


    public function ConsultarParcelamentos($cliente,$dataCalculo){
        $token_var = [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "chaveCliente" => [
                "CodigoCliente" => $cliente->chavesCliente->CodigoCliente,
                "CodigoCredor" => $cliente->chavesCliente->CodigoCredor
            ],
            "dataAtualizacaoCalculo" => $dataCalculo,
            "descontoPercentual" => '100',
        ];
        return  $this->soapClient->__soapCall("ConsultarParcelamentos", [$token_var]);
    }

    public function ConfirmarOpcaoPagamento($cpf,$codSolicitacaoPlano,$codigoPlano){
        $token_var = [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "chaveCliente" => [
                "CodigoCliente" => $cpf,
                "CodigoCredor" => "1"
            ],
            "codigoSolicitacaoOpcoesPagamento" => $codSolicitacaoPlano,
            "codigoPlano" => $codigoPlano,
        ];
        return $this->soapClient->__soapCall("ConfirmarOpcaoPagamento", [$token_var]);
    }

    public function EmitirBoletoPDF($cpf,$codParcelamento,$dataVencimentoParcela,$dataVencimentoBoleto){
        $token_var = [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "chaveCliente" => [
                "CodigoCliente" => $cpf,
                "CodigoCredor" => "1"
            ],
            "codigoParcelamento" => $codParcelamento,
            "dataVencimentoParcela" => $dataVencimentoParcela,
            "dataVencimentoBoleto" => $dataVencimentoBoleto,
        ];
        return $this->soapClient->__soapCall("EmitirBoletoPDF", [$token_var]);
    }

    public function EmitirBoletoEmail($cliente,$codParcelamento,$dataVencimentoParcela,$dataVencimentoBoleto,$email_cliente){
        $token_var = [
            "tokenAcesso" => [
                "User" => $this->user,
                "Token" => $this->token,
                "Password" => $this->password
            ],
            "chaveCliente" => [
                "CodigoCliente" => $cliente->chavesCliente->CodigoCliente,
                "CodigoCredor" => $cliente->chavesCliente->CodigoCredor
            ],
            "codigoParcelamento" => $codSolicitacaoPlano,
            "dataVencimentoParcela" => $codigoPlano,
            "dataVencimentoBoleto" => $codigoPlano,
            "strEmail" => $email_cliente,
        ];
        return $this->soapClient->__soapCall("EmitirBoletoEmail", [$token_var]);
    }
}
