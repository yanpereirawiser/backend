<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FortBrasilController extends Controller
{
    public function msgfortbrasil(Request $request){
        $obj = [
            'mensagem' => $request->mensagem,
            'contato' => $request->contato
        ];
        $msg = $obj['mensagem'];
        $contato = $obj['contato'];
        $data_msg = Carbon::now();
        $nome_perfil = "";#$obj->message->from->first_name .  " "  . ($obj->message->from->last_name ?? '');
        $plataforma = 2;
        $int_req = new \Illuminate\Http\Request();
        $int_req->replace(
            [
                'msg' => $msg,
                'contato' => $contato,
                'data_msg' => $data_msg,
                'nome_perfil' => $nome_perfil,
                'plataforma' => $plataforma,
                'operacao' => 7,
                'isChatSite' => 1
            ]
        );
        $msgCtr = new MsgController;
        $ret_fim = $msgCtr->rcivMsg($int_req);
        // dd($ret_fim);

        return response()->json($ret_fim);


        \Log::debug(json_encode([
            'chat_id' => $contato,
            'text' => $ret_fim
        ]));
        try {
            $url = "https://fpenatech.com.br/pdf/boleto_1.pdf";
            $capition = 'boleto_1.pdf';
        } catch (Exception $e) {
            \Log::debug($e);
        }
        if (isset($ret_fim['anexo'])) {
            GlobalHelper::enviarAnexoTelegram($contato, $ret_fim['anexo'], 'boleto');
        }
        // Telegram::sendMessage([
        //     'chat_id' => $contato,
        //     'text' => $ret_fim
        // ]);
        // $token = "1071854766:AAGnAvcTfUFFhBt5YrFhYBrVKufl3wU5Ygk"; //PRODUCAO
        // $token = "962089203:AAGvxl7DSse_0YY7oh38WQ8ePFSAelMedLs"; // HOMOLOG
        // $token = "1139819704:AAETG-Bfj5aJm2LKrQTCZt40AboWcllytNE"; //FPTHomolog
        $token = "989493706:AAFBvHxknCnsyPLIRqNxDtsQ8_bB9JuOpOA"; //WiserChatBOt

        $data = [
            'text' => $ret_fim,
            'chat_id' => $contato
        ];

        // file_get_contents("https://api.telegram.org/bot$token/sendMessage?parse_mode=markdown&" . http_build_query($data));
        // fwrite($file,json_encode($line));
        // fclose($file);
        return response()->json(200);

    }
}
