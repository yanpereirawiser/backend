<?php

namespace App\Http\Controllers;

use App\ArvoreRespostaIntencao;
use App\Atenas;
use App\Chat;
use App\FasesBot;
use App\Msg;
use App\GlobalHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MsgController extends Controller
{
    public function rcivMsg(Request $request)
    {
        try {
            $msg = $request->msg ?? 'msg_em_branco';
            $contato = $request->contato ?? 'contato_em_branco';
            $nome_perfil = $request->nome_perfil ?? '';
            $plataforma = $request->plataforma ?? 2;
            $data_msg = $request->data_msg;
            // dd($request->all());
            //fix start telegram
            if ($msg == "/start") {
                $msg = "oi";
            }

            if(isset($request->autoBuildChat) && isset($request->autoFaseBot)){
                Chat::where(['contato'=>$contato,'status'=>1])->update(['status'=>0]);

                $faseBot = $request->autoFaseBot;
                $chat = new Chat;
                $chat->contato = $contato;
                $chat->plataforma=$plataforma;
                $chat->id_canal=$plataforma;
                $chat->fase_bot=$faseBot;
                $chat->status=1;
                $chat->id_cliente=$request->id_operacao ?? 101;
                $chat->id_operacao=$request->id_operacao?? 101;
                $chat->save();
            }

            // dd($chat);


            #-##-##-##-##-##-##-##-##-##-##-##-##-##-##-##
            #-#           NÃO ESQUECER!!!!!!           #-#
            #-#                                        #-#
            #-# Verificar se contato está em Blacklist #-#
            #-#                                        #-#
            #-##-##-##-##-##-##-##-##-##-##-##-##-##-##-##



            $operacao = $request->operacao ?? 4;
            $chat = Chat::where(['contato' => $contato, 'id_cliente' => $operacao, 'status' => 1])->get();
            if ($chat->count() == 0) {
                $chat_parc = Chat::where(['contato' => $contato, 'id_cliente' => $operacao, 'status' => 0])->get();
                if ($chat_parc->count() > 0) {
                    $chat_parc = $chat_parc->last();
                    $ultimaAlteracao = $chat_parc->updated_at;
                    $date = Carbon::parse($ultimaAlteracao);
                    $now = Carbon::now();
                    $diff = $date->diffInMinutes($now);
                    // if ($diff <= 2 && $chat_parc->falou_apos_encerramento == 0) {
                    //     $chat_parc->falou_apos_encerramento = 1;
                    //     $chat_parc->save();
                    //     // return "Obrigado pelo contato! Caso necessário, basta iniciar a conversa novamente.";
                    // }
                }


                switch ($operacao) {
                    case 4:
                        $fase_b = 1;
                        break;
                    case 5:
                        $fase_b = 11;
                        break;
                    case 6:
                        $fase_b = 64;
                        break;
                    case 7:
                        $fase_b = 90;
                        break;
                    case 8:
                        $fase_b = 101;
                        break;
                    case 101:
                        $fase_b = 125;
                        break;
                }
                $chat = new Chat();
                $chat->contato =  $contato;
                $chat->plataforma = $plataforma;
                $chat->id_cliente = $operacao;
                $chat->status = 1;
                $chat->fase_bot = $fase_b;
                $chat->save();
                $enviarBoasVindas = true;
            } else {
                $chat = $chat->first();
            }
            // dd($chat->faseBot);
            $msg = Msg::create([
                'id_chat' => $chat->id,
                'msg' => $msg,
                'fromClient' => 1,
                'nome_perfil' => $nome_perfil,
                'data_msg' => $data_msg
            ]);
            #-##-##-##-##-##-##-##-##-##-##-##-##-##-##-##
            #-#      !!!!     EASTEREGSS    !!!!       #-#

            $arr_liberados = [
                '558584157746',
                '5585998005969',
                '558598005969',
                '357060123',
                '922830221',
                '909747676',
                '170817150'
            ];
            //geemeperm
            //dd($contato);
            $arr_easter = [
                'ragnarok99' => 'botRestart'
            ];


            $perm = array_search((string) $contato, $arr_liberados);
            if (isset($arr_easter[strtolower($msg->msg)])) {
                $isEaster = true;
            }
            // dd([$isEaster,$contato,$arr_liberados,$perm]);

            if (isset($perm)) {
                if ($perm) {
                    switch ($msg->msg) {
                        case "ragnarok99":
                            $ret = GlobalHelper::botRestart($chat);
                            if ($ret) {
                                return "Resetei seu chat! A próxima interação irá reiniciar a conversa.";
                            } else {
                                return "não consegui resetar teu chat :/";
                            }
                            break;
                        case "wbotreset":
                        case "Wbotreset":
                            $ret = GlobalHelper::botRestart($chat);
                            if ($ret) {
                                return "Resetei seu chat! A próxima interação irá reiniciar a conversa.";
                            } else {
                                return "não consegui resetar teu chat :/";
                            }
                            break;
                        default:
                            //Master Talking

                            break;
                    }
                } else {
                    //dd(!empty($isEaster));
                    if (!empty($isEaster)) {
                        //Alguém sem permissão querendo entrar aqui
                        return "Você não tem permissão para executar este comando. Caso necessário, entre em contato com o suporte para habilitar esta funcionalidade.";
                    }
                }
            }
            #-#                                        #-#
            #-# Fim easter eggs                        #-#
            #-#                                        #-#
            #-##-##-##-##-##-##-##-##-##-##-##-##-##-##-##

            //REFLETE / RESPONDE


            $atenas = new Atenas;
            $arr["msg"] = $msg;
            $arr["operacao"] = $operacao;
            $arr["id_chat"] = $chat->id;
            $arr["id_msg"] = $msg->id;
            $arr["to_save"] = "0";
            $arr["fase"] = $chat->fase_bot;

            $intencao = $atenas->refletir($arr);
            // dd($intencao);

            if (empty($intencao['entities']['intent'])) {
                //frase sem intenção reconhecida, mandar para treino
                //verificar se seleção é data
                if (!empty($intencao['entities']['datetime'][0]['confidence'])) {
                    if (((float) ($intencao['entities']['datetime'][0]['confidence']) * 100) > 70) {
                        $intencao_cliente = 32;
                        //$data_selecionada = Carbon::createFromFormat("Y-m-dTH:i:s.u U",$intencao['entities']['datetime'][0]['values'][0]['value']);
                        // $dateStarted = \DateTime::createFromFormat( $post['startDate']); // Thu Nov 15 2012 00:00:00 GMT-0700 (Mountain Standard Time)
                        $dataToFix = $intencao['entities']['datetime'][0]['values'][0]['value'];
                        $data_selecionada = GlobalHelper::converteData($dataToFix);
                        $data = $data_selecionada->format('Y-m-d');
                        $hora = $data_selecionada->format('H:i:s');
                        // $msg->msg = "$data $hora";
                    } else {
                        $intencao_cliente = 1;
                    }
                }
                // dd($intencao);
                if (!empty($intencao['entities']['number'])) {
                    $intencao_cliente = 8;
                }
                //$intencao_cliente = 1;
            } else {
                //dd($intencao['entities']['intent']);
                if (((float) ($intencao['entities']['intent'][0]['confidence']) * 100) > 70) {
                    $intencao_cliente = $intencao['entities']['intent'][0]['value'];
                } else {
                    $intencao_cliente = $intencao['entities']['intent'][0]['value'] ?? 1;
                }

                $intencao_cliente = $atenas->intencaoGetInt($intencao_cliente);
            }
            unset($arr);


            $intencao_cliente = $intencao_cliente ?? 1;

            $resp = ArvoreController::processaMensagemArvore($chat, $msg->msg, $intencao_cliente);
            $saudacao = null;
            if (isset($resp['saudacao_inicial'])) {
                $saudacao = $resp['saudacao_inicial'];
            }
            $extras= null;
            if (isset($resp['extras'])) {
                $extras = $resp['extras'];
            }
            $autoRotaAlternativa = null;
            if (isset($resp['autoRotaAlternativa'])) {
                $autoRotaAlternativa = $resp['autoRotaAlternativa'];
            } else {
                $autoRotaAlternativa = null;
            }
            !empty($resp['fixmsg']) ? $msgCli = $resp['fixmsg'] : $msgCli = $msg->msg;
            $params = null;
            if (isset($resp['params'])) {
                foreach ($resp['params'] as $ctr => $param) {
                    // if($param->nome_param == 'dependente'){
                    //     $params[$param->nome_param][] = $param->val_param;
                    // }else{

                    // }
                    $params[$param->nome_param] = $param->val_param;
                }
                // dd($params);
            }
            // dd($request->all());
            // dd($chat, $intencao_cliente, $msgCli, $resp['ok'], $resp['reason'], $saudacao, $autoRotaAlternativa, $params);
            $veredito = $atenas->responderIntencao($chat, $intencao_cliente, $msgCli, $resp['ok'], $resp['reason'], $saudacao, $autoRotaAlternativa, $params, $extras);
            $msg_arr['msgs'] = [];
            array_push($msg_arr['msgs'],['body'=>$veredito,'value'=>'','type'=>'text']);
            if(!empty($extras)){
                // dd($extras,$msg_arr);
                foreach($extras as $ex){
                    array_push($msg_arr['msgs'],['body'=>$ex['text'],'value'=>$ex['value'],'type'=>$ex['type'],'href'=>$ex['href']??null,'evitarClick'=>$ex['evitarClick']??null]);
                }
            }

            if (isset($resp['anexo'])) {
                GlobalHelper::enviarAnexoTelegram($contato, $resp['anexo'], 'boleto');
            }

            // dd(env('APP_DEBUG'));
            if (env('APP_DEBUG')) {
                // dd($msg_arr);
            }

            return $msg_arr;


            //return json_encode(['status'=>'200']);
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }
}
