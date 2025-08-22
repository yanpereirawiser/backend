<?php

namespace App\Http\Controllers;

use App\WSR\Msg;
use App\Operacoes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CallbackController extends Controller
{

    public function twilioWhatsapp(Request $request){
        Log::debug($request->all());
        return response()->json(200);
    }

    public function cbkWts(Request $request)
    {
        if (!empty($request->type)) {
            switch ($request->type) {
                case 'message':
                    //dd($obj->message);
                    $msg = $request->text;
                    $contato = $request->user;
                    $data_msg = (string) Date("Y-m-d H:i:s"); //IlluminateCarbon::createFromTimestamp($obj->message->date)->toDateTimeString(); 
                    $nome_perfil = explode("@", $request->user)[1]; //$obj->message->from->first_name .  " "  . ($obj->message->from->last_name ?? '');
                    $plataforma = 1;
                    $int_req = new \Illuminate\Http\Request();
                    $int_req->replace(
                        [
                            'msg' => $msg,
                            'contato' => $contato,
                            'data_msg' => $data_msg,
                            'nome_perfil' => $nome_perfil,
                            'plataforma' => $plataforma,
                            'operacao' => 5
                        ]
                    );
                    $msgCtr = new MsgController;
                    $ret_fim = $msgCtr->rcivMsg($int_req);
                    // dd($ret_fim);
                    break;

                default:
                    $ret_fim = "Infelizmente este tipo de mensagem não é compativel.";

                    break;
            }



            $txt_retorno = $ret_fim;
        } else {
            $txt_retorno = "Desculpe, requisicao incompleta";
        }

        return response()->json(
            [
                [
                    "text" => $txt_retorno,
                    "type" => "message"
                ]
            ]
        );
    }
    public function cbkEsmaltec(Request $request)
    {
        if (!empty($request->type)) {
            switch ($request->type) {
                case 'message':
                    $msg = $request->text;
                    $contato = $request->user;
                    $data_msg = (string) Date("Y-m-d H:i:s"); //IlluminateCarbon::createFromTimestamp($obj->message->date)->toDateTimeString(); 
                    $nome_perfil = explode("@", $request->user)[1]; //$obj->message->from->first_name .  " "  . ($obj->message->from->last_name ?? '');
                    $plataforma = 1;
                    $int_req = new \Illuminate\Http\Request();
                    $int_req->replace(
                        [
                            'msg' => $msg,
                            'contato' => $contato,
                            'data_msg' => $data_msg,
                            'nome_perfil' => $nome_perfil,
                            'plataforma' => $plataforma,
                            'operacao' => 6
                        ]
                    );
                    $msgCtr = new MsgController;
                    $ret_fim = $msgCtr->rcivMsg($int_req);
                    break;

                default:
                    $ret_fim = "Infelizmente este tipo de mensagem não é compativel.";
                    break;
            }



            $txt_retorno = $ret_fim;
        } else {
            $txt_retorno = "Desculpe, requisicao incompleta";
        }

        return response()->json(
            [
                [
                    "text" => $txt_retorno,
                    "type" => "message"
                ]
            ]
        );
    }
    public function getMessagesFromApp(Request $request)
    {
        try {
            $contato = $request->contato ?? '';
            if (!empty($contato)) {
                $operacao = Operacoes::where('contato_unico', $contato)->get();
                $operacao->count() > 0 ? $opFind = true : $opFind = false;
                if ($opFind) {
                    $op = $operacao->first();
                    $msgsPendentes = $op->getMensagensPendentes();
                    //##TODO## Setar Como Enviadas - Consumidas
                    return response()->json([$msgsPendentes]);
                }
            }
            return response()->json([[]]);
        } catch (\Exception $e) {
            // dd($e);
            return response()->json('Houve um problema em nosso servidor, por favor tente novamnete dentro de alguns instantes.');
        }
    }
}
