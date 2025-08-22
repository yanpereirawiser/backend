<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\FasesBot;

class ArvoreRespostaIntencao extends Model
{
    // protected $connection = 'argon';
    protected $sla = 10;
    protected $table = 'fase_intencao';
    protected $fillable = [
        'id_fase',
        'id_intencao',
        'id_user',
        'checkWebService',
        'validateValue',
        'id_fase_sucessor',
        'pulaFase',
        'happyday',
        'frase_retorno'
    ];

    public static function checkSla($param)
    {

        // dd($param);
        $toCheck = null;

        if (isset($param['solicitacao_beneficios_am'])) {
            $toCheck = $param['solicitacao_beneficios_am'];
        }
        if (isset($param['solicitacao_beneficios_cf'])) {
            $toCheck = $param['solicitacao_beneficios_cf'];
        }
        if (isset($param['solicitacao_beneficios_va'])) {
            $toCheck = $param['solicitacao_beneficios_va'];
        }
        if (isset($param['solicitacao'])) {
            if ($param['solicitacao'] == "Folha de pagamento") {
                $toCheck = $param['solicitacao'];
            }
        }
        if (isset($param['solicitacao_beneficios'])) {
            if ($param['solicitacao_beneficios'] == "Assistência odontológica") {
                $toCheck = $param['solicitacao_beneficios'];
            }
        }

        // dd($toCheck,$param);
        switch ($toCheck) {
            case 'Emitir 2ª via do cartão CNU':
            case 'Emitir extrato de coparticipação Assistência Médica':
                $sla = 7;
                break;
            case 'Emitir 2ª via do cartão':
            case 'Consultar saldo e extrato de beneficiário do Convênio Farmácia':
            case 'Cancelar cartão farmácia':
            case 'Emitir 2ª via do cartão farmácia':
            case 'Emitir 2ª via do cartão vale alimentação':
            case 'Emitir extrato de utilização e disponibilização do Vale Alimentação':
            case 'Emitir extrato de utilização e disponibilização do Vale Alimentação':
            case 'Folha de pagamento':
            case "Assistência odontológica":
                $sla = 5;
                break;
            default:
                $sla = 10;
                break;
        }
        // dd($sla);
        return $sla;
    }

    public static function processaFaseChat($chat, $intencao_cliente, $msgCliente, $autoPulo = false, $reason = null, $saudacaoCliente = null, $autoRotaAlternativa = null, $params = null, $extras = null)
    {
        $sla = 10;
        try {
            $fase_cliente = $chat->faseBot;
            $tentativa_fase  = $chat->tentativa_fase ?? 0;
            $max_tentativas_fase = $fase_cliente->max_tentativas ?? 3;
            $msg_extra = [];

            if ($autoPulo) {
                $chat->tentativa_fase = 0;
                $chat->save();
            }
            if (!empty($reason) && !$autoPulo) {
                $tentativa_fase == 0 ? $tentativa_fasef = 1 : $tentativa_fasef = $tentativa_fase;
                $reason[0] = $reason[1];
                if ($fase_cliente->id == 11) {
                    if (!empty($reason[$tentativa_fase]) && $tentativa_fase > 0) {
                        $reason_tg = $reason[$tentativa_fase];
                    } else {
                        $reason_tg = array_pop($reason);
                    }
                } else {
                    // dd($reason,$tentativa_fase);
                    $tentativa_fase == 0 ? $tentativa_fasef = 1 : $tentativa_fasef = $tentativa_fase + 1;
                    if (!empty($reason[$tentativa_fasef])) {
                        $reason_tg = $reason[$tentativa_fasef];
                    } else {
                        $reason_tg = array_pop($reason);
                    }
                }
            }
            if ($tentativa_fase == 0) {
                $reason = '';
            }
            if (!empty($autoRotaAlternativa)) {
                $reflexao = FasesBot::find($autoRotaAlternativa);
                $chat->fase_bot = $reflexao->id;
                if ($reflexao->is_endpoint == 1) {
                    $chat->status = 0;
                }
                $fix_str = $reflexao->descricao;
                if (!empty($params)) {
                    foreach ($params as $ctr => $par) {
                        $fix_str = str_replace("_" . ($ctr) . "_", $par, $fix_str);
                    }
                }
                $ret_msg = $fix_str;

                $chat->save();
                return $ret_msg;
            }

            //Checar se intencao é de voltar para predecessor ou menu.
            switch ($intencao_cliente) {
                case 6:
                    //Voltar
                    if (empty($params)) {
                        $params = ChatCliParams::where(['id_chat' => $chat->id])->get();
                    }
                    $reflexao = FasesBot::find($chat->fase_bot);
                    $chat->fase_bot = $reflexao->id_predecessor;
                    $chat->tentativa_fase = 0;
                    $ref_out = FasesBot::find($reflexao->id_predecessor);
                    $chat->save();
                    $fix_str = $ref_out->descricao;
                    if (!empty($params)) {
                        foreach ($params as $ctr => $par) {
                            $fix_str = str_replace("_" . ($ctr) . "_", $par, $fix_str);
                        }
                        $ret_msg = $fix_str;
                    }
                    ChatCliParams::where('id_chat', $chat->id)->whereIn('id_fase', [$reflexao->id_predecessor ?? null, $chat->fase_bot ?? null])->delete();
                    // dd($teste, $ret_msg);
                    return $ret_msg;
                    break;
                case 7:
                    $reflexao = FasesBot::where(['ordem' => 999, 'id_cad_cli' => $chat->id_cliente])->get()->first();
                    if (empty($params)) {
                        $params = ChatCliParams::where(['id_chat' => $chat->id])->get();;
                    }
                    // dd($params);
                    if ($chat->fase_bot >= $reflexao->id) {
                        if (!empty($reflexao)) {
                            $chat->fase_bot = $reflexao->id;
                            $chat->tentativa_fase = 0;
                            $chat->save();
                            $fix_str = $reflexao->descricao;
                            if (!empty($params)) {
                                foreach ($params as $ctr => $par) {
                                    $fix_str = str_replace("_" . ($ctr) . "_", $par, $fix_str);
                                }
                                $ret_msg = $fix_str;
                            }
                            ChatCliParams::where('id_chat', $chat->id)->whereNotIn('nome_param', ['numero_contato', 'cpf_usuario', 'dt-nasc', 'nome_usuario', 'nome-cliente'])->delete();


                            return $ret_msg;
                        } else {
                            break;
                        }
                    } else {
                        return "Desculpe, você não tem permissão para executar este comando agora.";
                    }
                    break;
                case 9:
                    $reflexao = FasesBot::where(['ordem' => 98, 'id_cad_cli' => $chat->id_cliente])->get()->first();
                    if (empty($params)) {
                        $params = ChatCliParams::where(['id_chat' => $chat->id])->get();;
                    }
                    if (!empty($reflexao)) {
                        $chat->fase_bot = $reflexao->id;
                        $chat->status = 0;
                        $chat->tentativa_fase = 0;
                        $chat->save();
                        $fix_str = $reflexao->descricao;
                        $ret_msg = $fix_str;
                        if (!empty($params)) {
                            foreach ($params as $ctr => $par) {
                                $fix_str = str_replace("_" . ($ctr) . "_", $par, $fix_str);
                            }
                            $ret_msg = $fix_str;
                        }
                        return $ret_msg;
                    } else {
                        break;
                    }

                    break;
            }
            if (!empty($params['periodo'])) {
                $per = explode('/', $params['periodo']);
                $data_ini = "$per[1]-$per[0]-01";

                $dIni = Date('Y-m-d', strtotime($data_ini));
                $dFin = Date('Y-m-t', strtotime($data_ini));
                $dIni .= "T00:00:00-03:00";
                $dFin .= "T23:59:59-03:00";
                $params['periodo'] = [
                    'startDate' => $dIni,
                    'endDate' => $dFin
                ];
            }

            $reflexao = ArvoreRespostaIntencao::where(['id_fase' => $fase_cliente->id ?? 1, 'id_intencao' => $intencao_cliente])->get();
            if ($reflexao->count() > 1) {
                //check if ws
                if ($reflexao->first()->checkWebService == 1) {
                    $ws = new TalkEasy;
                    if (isset($params['nome_usuario'])) {
                        $parc = $params['nome-cliente'];
                        $params['nome-cliente'] = $params['nome_usuario'];
                    }
                    $ret = $ws->makePostRequest('abrirChamado', $params);
                    if (!empty($params['possibilidade_desbloqueio'])) {
                        ChatCliParams::where(['id_chat' => $chat->id, 'nome_param' => 'possibilidade_desbloqueio'])->delete();
                        // dd('ok');
                    }
                    $params['nome-cliente'] = $parc;

                    if ($ret->status == 'ok') {
                        //Chamado aberto
                        $num_chamado = $ret->numero_chamado;
                        $sla = ArvoreRespostaIntencao::checkSla($params);
                        ChatCliParams::create([
                            "nome_param" => 'numero-chamado',
                            "val_param" => $num_chamado,
                            'id_chat' => $chat->id
                        ]);
                        ChatCliParams::create([
                            "nome_param" => 'sla',
                            "val_param" => $sla,
                            'id_chat' => $chat->id
                        ]);
                        // ChatCliParams::where(['id_chat' => $chat->id])
                        //     ->whereIn('nome_param', [
                        //         'motivo',
                        //         'solicitacao',
                        //         'solicitacao_beneficios',
                        //         'solicitacao_beneficios_am',
                        //         'dependente',
                        //         'motivo_solicitacao',
                        //         'tipo_vale_alimentacao',
                        //         'solicitacao_beneficios_va',
                        //         'solicitacao_beneficios_cf'
                        //     ])
                        //     ->delete();

                        $params['numero-chamado'] = $num_chamado;
                        $params['sla'] = $sla;
                    } else {
                        return "Houve um problema durante a abertura deste chamado, Caso necessário digite 'sair'";
                    }
                }
                $reflexao_a = ArvoreRespostaIntencao::where(['id_fase' => $fase_cliente->id ?? 1, 'id_intencao' => $intencao_cliente, 'validateValue' => $msgCliente])->get();
                if ($reflexao_a->count() > 0) {
                    $chat->fase_bot = $reflexao_a->first()->id_fase_sucessor;
                    $chat->tentativa_fase = 0;
                    $chat->save();
                    $reason_txt = '';
                    if (!empty($reflexao_a->first()->id_fase_sucessor)) {
                        $fase_cliente = FasesBot::find($reflexao_a->first()->id_fase_sucessor);
                    }

                    $ret_msg = "$reason_txt " . (!empty($fix_str) ? $fix_str : $fase_cliente->descricao);
                } else {
                    //Nao entendeu - Buscar por Reason
                    if ($tentativa_fase > $max_tentativas_fase) {
                        $chat->status = 0;
                        $chat->save();
                        // $ret_msg = "Você excedeu o máximo de tentativas nesta fase, entre em contato novamente para reiniciar a conversa.";
                        switch ($fase_cliente->id) {
                            case 11:
                                $ret_msg = "Não identificamos seu CPF. Entre em contato com a nossa central de atendimento através do 0800 730 7717.";
                                break;
                            case 13:
                                $ret_msg = "A data de nascimento para o CPF informado não confere. Entre em contato com a nossa central de atendimento através do 0800 730 7717.";
                                break;
                            default:
                                $ret_msg = "Caso nenhuma dessas opções te atenda, sugiro entrar em contato com nossa central : 0800 730 7717.";
                                break;
                        }
                        return $ret_msg;
                    } else {
                        if (!$autoPulo) {
                            $chat->tentativa_fase = $tentativa_fase + 1;
                            $chat->save();
                        }
                    }
                    if (!empty($params)) {
                        $toFix = $fase_cliente->descricao;
                        foreach ($params as $ctr => $par) {
                            $teste = str_replace("_" . ($ctr) . "_", $par, $toFix);
                            $toFix = $teste;
                            $fix_str = $teste;
                        }
                        $ret_msg = $fix_str;
                    } else {
                        $fix_str = $fase_cliente->descricao;
                    }
                    $ret_msg = $fix_str;
                }
            } else {
                if ($reflexao->count() > 0 || $autoPulo) {

                    if (!empty($reflexao->first())) {
                        if ($reflexao->first()->checkWebService == 1) {
                            $ws = new TalkEasy;
                            if (isset($params['nome_usuario'])) {
                                $parc = $params['nome-cliente'];
                                $params['nome-cliente'] = $params['nome_usuario'];
                            }
                            $sla = ArvoreRespostaIntencao::checkSla($params);
                            $ret = $ws->makePostRequest('abrirChamado', $params);
                            // dd($ret);
                            if (!empty($params['possibilidade_desbloqueio'])) {
                                ChatCliParams::where(['id_chat' => $chat->id, 'nome_param' => 'possibilidade_desbloqueio'])->delete();
                                // dd('ok');
                            }
                            $params['nome-cliente'] = $parc ?? '';
                            if (!empty($ret->numero_chamado)) {
                                //Chamado aberto
                                $num_chamado = $ret->numero_chamado;
                                ChatCliParams::create([
                                    "nome_param" => 'numero-chamado',
                                    "id_chat" => $chat->id,
                                    "val_param" => $num_chamado
                                ]);
                                ChatCliParams::create([
                                    "nome_param" => 'sla',
                                    "id_chat" => $chat->id,
                                    "val_param" => $sla
                                ]);
                                // ChatCliParams::where(['id_chat' => $chat->id])
                                //     ->whereIn('nome_param', [
                                //         'motivo',
                                //         'solicitacao',
                                //         'solicitacao_beneficios',
                                //         'solicitacao_beneficios_cf'
                                //     ]);
                                $params['numero-chamado'] = $num_chamado;
                                $params['sla'] = $sla;
                            } else {
                                return "Houve um problema durante a abertura deste chamado, Caso necessário digite 'sair'";
                            }
                        }
                    }

                    if (!empty($reflexao->first()->id_fase_sucessor)) {
                        if ($autoPulo) {
                            $chat->fase_bot = $reflexao->first()->id_fase_sucessor;
                            $chat->tentativa_fase = 0;
                            $chat->save();
                            $reason_txt = '';
                            if (!empty($reflexao->first()->id_fase_sucessor)) {
                                $fase_cliente = FasesBot::find($reflexao->first()->id_fase_sucessor);
                            }
                            if (!empty($params)) {
                                $toFix = $fase_cliente->descricao;
                                foreach ($params as $ctr => $par) {
                                    if ($ctr != 'periodo') {
                                        $teste = str_replace("_" . ($ctr) . "_", $par, $toFix);
                                        $toFix = $teste;
                                        $fix_str = $teste;
                                    }
                                }
                            }
                            $ret_msg = "$reason_txt " . (!empty($fix_str) ? $fix_str : $fase_cliente->descricao);
                        } else {
                            if (!empty($params)) {
                                foreach ($params as $ctr => $par) {
                                    $fix_str = str_replace("_" . ($ctr) . "_", $par, $fase_cliente->descricao);
                                }
                            }
                            if (!empty($reason_tg) && $tentativa_fase > 1) {
                                $ret_msg = $reason_tg;
                            } else {
                                $ret_msg = (!empty($fix_str) ? $fix_str : $fase_cliente->descricao);
                            }
                        }
                    } else {
                        //HappyDay ou Alternativos Obtidos! Pensar.
                        if (!$autoPulo) {
                            $reflexao = $reflexao->first();
                            if (($reflexao->pulaFase == 1 && $reflexao->happyday == 1)) {
                                $chat->fase_bot = $fase_cliente->id_happyday;
                            } else {
                                if (empty($fase_cliente->id_rota_alternativa)) {
                                    $fase_b = FasesBot::where(['id_cad_cli' => $chat->id_cliente, 'ordem' => 1])->first();
                                    $chat->fase_bot = $fase_b->id;
                                    $chat->tentativa_fase = 0;
                                    // $chat->save();
                                    $fase_cliente = $fase_b;
                                } else {
                                    $chat->fase_bot = $fase_cliente->id_rota_alternativa;
                                }
                            }
                        } else {
                            $chat->fase_bot = $fase_cliente->id_happyday;
                        }
                        if ($fase_cliente->is_endpoint == 1) {
                            $chat->status = 0;
                            $chat->fase_bot = FasesBot::where(['id_cad_cli' => $chat->id_cliente, 'ordem' => 99])->first()->id;
                        }
                        $reason_txt = '';

                        if ($autoPulo) {
                            $fase_cliente = FasesBot::find($fase_cliente->id_happyday);
                        }

                        //Intencao nao reconhecida, encerrar chat
                        if (empty($fase_cliente)) {
                            $reflexao = FasesBot::where(['ordem' => 97, 'id_cad_cli' => $chat->id_cliente])->get()->first();
                            if (!empty($reflexao)) {
                                $chat->fase_bot = $reflexao->id;
                                $chat->status = 0;
                                $chat->save();
                                $fix_str = $reflexao->descricao;
                                $ret_msg = $fix_str;
                                if (!empty($params)) {
                                    $toFix = $fase_cliente->descricao;
                                    foreach ($params as $ctr => $par) {
                                        $teste = str_replace("_" . ($ctr) . "_", $par, $toFix);
                                        $toFix = $teste;
                                        $fix_str = $teste;
                                    }
                                    $ret_msg = $fix_str;
                                }
                                return $ret_msg;
                            }
                        }

                        if (!empty($params)) {
                            $toFix = $fase_cliente->descricao;
                            foreach ($params as $ctr => $par) {
                                if ($ctr != 'periodo') {
                                    $teste = str_replace("_" . ($ctr) . "_", $par, $toFix);
                                    $toFix = $teste;
                                    $fix_str = $teste;
                                }
                            }
                        }
                        // dd($fase_cliente);
                        $ret_msg = "$reason_txt " . (isset($fix_str) ? $fix_str : $fase_cliente->descricao);
                    }
                    $chat->save();
                } else {
                    //robo nao entendeu
                    if ($tentativa_fase > $max_tentativas_fase) {
                        $chat->fase_bot = 57;
                        $chat->status = 0;
                        $chat->save();
                        // $ret_msg = "Você excedeu o máximo de tentativas nesta fase, entre em contato novamente para reiniciar a conversa.";
                        switch ($fase_cliente->id) {
                            case 11:
                                $ret_msg = "Não identificamos seu CPF. Entre em contato com a nossa central de atendimento através do 0800 730 7717.";
                                break;
                            case 13:
                                $ret_msg = "A data de nascimento para o CPF informado não confere. Entre em contato com a nossa central de atendimento através do 0800 730 7717.";
                                break;
                            default:
                                $ret_msg = "Caso nenhuma dessas opções te atenda, sugiro entrar em contato com nossa central : 0800 730 7717.";
                                break;
                        }

                        return $ret_msg;
                    }
                }
            }


            // dd($ret_msg);
            if (!empty($reason_tg)) {
                $ret_msg = $reason_tg;
                if ($tentativa_fase >= $max_tentativas_fase) {
                    $chat->status = 0;
                    $chat->save();
                    // $ret_msg = "Você excedeu o máximo de tentativas nesta fase, entre em contato novamente para reiniciar a conversa.";
                    switch ($fase_cliente->id) {
                        case 11:
                            $ret_msg = "Não identificamos seu CPF. Entre em contato com a nossa central de atendimento através do 0800 730 7717.";
                            break;
                        case 13:
                            $ret_msg = "A data de nascimento para o CPF informado não confere. Entre em contato com a nossa central de atendimento através do 0800 730 7717.";
                            break;
                        default:
                            $ret_msg = "Caso nenhuma dessas opções te atenda, sugiro entrar em contato com nossa central : 0800 730 7717.";
                            break;
                    }
                    return $ret_msg;
                }
            } else {
                $ret_msg = $fase_cliente->descricao;
            }

            if (!empty($params)) {
                $toFix = $ret_msg;
                if (empty($fix_str)) {
                    $fix_str = $fase_cliente->descricao;
                }
                foreach ($params as $ctr => $par) {
                    if ($ctr != 'periodo') {
                        $teste = str_replace("_" . ($ctr) . "_", $par, $toFix);
                        $toFix = $teste;
                        $fix_str = $teste;

                        // $fix_str = str_replace("_".($ctr)."_",$par,$fix_str);
                    }
                }

                $ret_msg = $fix_str;
            }
            // dd($ret_msg);
            if ($fase_cliente->is_endpoint == 1) {
                $chat->status = 0;
                $chat->save();
            }
            // if(!empty($reason_tg) && $fase_cliente->id == 11 && $tentativa_fase == 0 ){
            // }
            // dd($chat,$fase_cliente,$tentativa_fase,$reason_tg);
            if (!empty($reason_tg)) {
                // dd($fase_cliente->descricao);
                $ret_msg = $reason_tg;
                if ($chat->fase_bot == 11 && $tentativa_fase == 0) {
                    $ret_msg = $fase_cliente->descricao;
                }
                $chat->tentativa_fase = $tentativa_fase + 1;
                $chat->save();
            }


            $msgFaseCliente = MsgFaseCliente::create([
                'id_cliente' => $chat->id,
                'id_fase_bot' => $chat->fase_bot,
                'tentativa_fase' => ($chat->tentativa_fase + 1),
                'resposta' => $ret_msg,
                'data_resposta' => date('Y-m-d H:i:s'),
                'mensagem_cliente' => $msgCliente,
                'id_intencao' => $intencao_cliente
            ]);
            return $ret_msg;
        } catch (Exception $e) {
            $reflexao = FasesBot::where(['ordem' => 97, 'id_cad_cli' => $chat->id_cliente])->get()->first();
            if (!empty($reflexao)) {
                $chat->fase_bot = $reflexao->id;
                $chat->status = 0;
                $chat->save();
                $fix_str = $reflexao->descricao;
                $ret_msg = $fix_str;
                if (!empty($params)) {
                    $toFix = $fase_cliente->descricao;
                    foreach ($params as $ctr => $par) {
                        $teste = str_replace("_" . ($ctr) . "_", $par, $toFix);
                        $toFix = $teste;
                        $fix_str = $teste;
                    }
                    $ret_msg = $fix_str;
                }
                return "wsr " . $ret_msg;
            }
        }
    }
}
