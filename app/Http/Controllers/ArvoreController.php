<?php

namespace App\Http\Controllers;

use App\WSR\Msg;
use App\TalkEasy;
use Carbon\Carbon;
use App\SoapRecupera;
use App\WSR\FasesBot;
use App\ChatCliParams;
use App\FortBrasilApi;
use App\NGas\NGasLogs;
use App\MsgFaseCliente;
use App\GlobalHelper;
use App\AgendaMarcacoes;
use App\NGas\NGasValeGasFase2;
use Illuminate\Http\Request;
use App\NGas\NGasFornecedores;
use Illuminate\Support\Facades\Log;

class ArvoreController extends Controller
{

    public static function processaMensagemArvore($chat, $msgCliente, $intencao_cliente = 1)
    {
        // dd($chat, $msgCliente, $intencao_cliente);

        switch ($chat->id_cliente) {
            case 3:
                switch ($chat->fase_bot) {
                    case 1:
                        if (GlobalHelper::validadorCpfCnpj($msgCliente)) {
                            $saida = "\n";
                            $servicos = $chat->cliente->servicos;
                            foreach ($servicos as $servico) {
                                $saida .= "$servico->serv_ord - R$ " . number_format($servico->valor, 2, '.', ',') . " - $servico->titulo - \n";
                            }
                            return ['ok' => true, 'reason' => "CPF válidado, vamos continuar! :D \n" . $saida];
                        } else {
                            return ['ok' => false, 'reason' => "seu cpf não está válido :/ \n"];
                        }
                        break;
                    case 2:
                        $servicos = $chat->cliente->servicos->where('serv_ord', $msgCliente);
                        if ($servicos->count() > 0) {
                            $serv_sel  = $servicos->first();
                        }
                        if (empty($serv_sel)) {
                            //Opção não selecionada
                            $servicos = $chat->cliente->servicos;
                            $saida = "\n";
                            foreach ($servicos as $servico) {
                                $saida .= "$servico->serv_ord - R$ " . number_format($servico->valor, 2, '.', ',') . " - $servico->titulo - \n";
                            }
                            return ['ok' => false, 'reason' => "não consegui encontrar esse serviço na lista que te mandei. Tenta escolher outro pfv.. :| \n" . $saida];
                        } else {
                            //Opção SELECIONADA foi encontrada!!!!!

                            $chat->id_servico = $serv_sel->id;
                            $chat->save();
                            return ['ok' => true, 'reason' => "Serviço selecionado! Vamos continuar :D \n"];
                        }
                        break;
                    case 3:
                        $cliente = $chat->cliente;
                        $validaData = GlobalHelper::verificaValorDataValida(strtolower(trim($msgCliente)));
                        if ($validaData) {
                            $data_m = Carbon::parse(strtolower(trim($msgCliente)));
                            $dt_ocupada = $cliente->consultaDataMarcacao($data_m);
                            $dt = $data_m->format('d/m/Y');
                            if ($dt_ocupada == "false") {
                                $saida = '';
                                $chat->dataConsulta = $data_m;
                                $chat->save();
                                $data_use = $data_m->format('Y-m-d');
                                $saida = $cliente->getHorarioAtendimento($data_use);
                                return ['ok' => true, 'reason' => "Ok, então dia $dt.. Neste dia atendo $saida. \n Qual seria o melhor horário para vc?"];
                            } else {
                                //horário indisponível, apresentar horários disponíveis para o dia perguntado
                                return ['ok' => false, 'reason' => "$dt não está disponível :( \n"];
                            }
                        }
                        break;
                    case 4:
                        $cliente = $chat->cliente;
                        $saida = "";
                        //Selecionar melhor data
                        //Selecionar possíveis data para escolha essa semana,
                        //perguntar se o cliente deseja ver todas as possíveis do mês.
                        //perguntar se o cliente deseja ver todas as possíveis dadas dos próximos 2 meses. 3 meses..
                        //(Pensar em um range padrão)
                        $validaData = GlobalHelper::verificaValorDataValida(strtolower(trim($msgCliente)));
                        if ($validaData) {
                            //Verificar se data está disponível
                            $data_cli = explode(" ", $chat->dataConsulta)[0];
                            $data_m = Carbon::parse(strtolower(trim($msgCliente)));
                            $hora_cli = $data_m->format('H:i:s');
                            $data_selecionada = "$data_cli $hora_cli";
                            $data_carb = Carbon::parse($data_selecionada);
                            $data_ocupada = $cliente->consultaDataHoraMarcacao($data_carb);
                            $dt = $data_m->format('d/m/Y - H:i');
                            if ($data_ocupada == "false") {
                                //horário ok, perguntar por confirmação.
                                $chat->dataConsulta = $data_selecionada;
                                $chat->save();
                                $dt = $data_m->format('d/m/Y H:i:s');
                                // dd($data_para_uso)-;?
                                // return ['ok'=>true,'reason'=>"Dia $dt né? Certo, e qual seria o horário? \n".$saida];
                                return ['ok' => true, 'reason' => "Ok, só confirmando.. Será dia " . $data_carb->format('d/m/Y') . " às " . $data_carb->format('H:i') . "."];
                            } else {
                                //horário indisponível, apresentar horários disponíveis para o dia perguntado
                                return ['ok' => false, 'reason' => "Este horário não está disponível :( \n"];
                            }
                        }


                        break;
                    case 5:
                        switch ($intencao_cliente) {
                            case 33:
                                // dd($chat);
                                $ag = new AgendaMarcacoes;
                                $ag->id_cliente = 3;
                                $ag->id_servico = $chat->id_servico;
                                $ag->data_servico = $chat->dataConsulta;
                                $ag->save();

                                $dt = Carbon::parse($chat->dataConsulta);
                                $data_sel = $dt->format('d/m/Y');
                                $hora_sel = $dt->format('H:i');

                                $servico = $chat->servico->titulo;
                                // dd($servico);

                                $chat->status = 2;
                                $chat->save();

                                return ['ok' => true, 'reason' => "Ok, $servico confirmado para $data_sel às $hora_sel. \n Não se preocupa que vou te lembrar no dia, tá bom? Até lá! ;)"];

                                break;
                            case 34:
                                // Caso negativo, retornar cliente para fase 3,
                                // onde ele irá precisar selecinar o dia e hora novamente
                                $chat->fase_bot = 2;
                                $chat->save();
                                return ['ok' => true, 'reason' => "Sem problemas, me diz pra qual dia você deseja este atendimento."];

                                break;

                            default:
                                break;
                        }


                        break;
                    default:
                        return ['ok' => false, 'reason' => "essa fase ainda não foi tratada \n"];
                }
                break;

            case 4:
                $reason[0] = "Desculpe não consegui entender muito bem... Confirme a opção desejada e digite novamente. \n";
                $reason[1] = "Desculpe não consegui entender muito bem... Confirme a opção desejada e digite novamente. \n";
                $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...\n";
                switch ($chat->fase_bot) {
                    case 1:
                    case 3:
                        if (GlobalHelper::validadorCpfCnpj($msgCliente)) {
                            $saida = "\n";
                            $chat->cpf_cnpj = $msgCliente;
                            $chat->save();
                            return ['ok' => true, 'reason' => ""];
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }
                        // if($chat->msgs->count() == 1){
                        //     //enviarboas vindas
                        //     return ['ok'=>false,'reason'=>"seu cpf não está válido :/ \n",'saudacao_inicial'=>true];
                        // }else{

                        // }
                        break;
                    case 2:
                        switch ($msgCliente) {
                            case "1":
                            case "01":
                            case "um":
                                $anexo = "http://fpenatech.com.br/pdf/boleto_1.pdf";
                                break;
                            case "2":
                            case "02":
                            case "dois":
                                $anexo = "http://fpenatech.com.br/pdf/boleto_2.pdf";
                                break;
                            case "3":
                            case "03":
                            case "tres":
                            case "três":
                                $anexo = "http://fpenatech.com.br/pdf/boleto_3.pdf";
                                break;

                            default:
                                $anexo = "http://fpenatech.com.br/pdf/boleto_3.pdf";
                                break;
                        }
                        return ['ok' => true, 'reason' => '', 'anexo' => $anexo];

                        break;
                    case 4:
                        $toTest = strtolower($msgCliente);
                        switch ($toTest) {
                            case 'sim':
                            case 's':
                                return ['ok' => true, 'reason' => ""];
                                break;

                            default:
                                return ['ok' => false, 'reason' => $reason, 'autoRotaAlternativa' => 6];
                                break;
                        }

                        break;
                    case 7:
                        if (GlobalHelper::validaEmail($msgCliente)) {
                            $chat->email = $msgCliente;
                            $chat->save();
                            return ['ok' => true, 'reason' => ""];
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }
                        break;

                    case 8:
                        $toTest = strtolower($msgCliente);
                        switch ($toTest) {
                            case 'sim':
                            case 's':
                                //enviar anexo por email
                                GlobalHelper::sendAnexoEmail($chat->email);
                                return ['ok' => true, 'reason' => ""];
                                break;

                            default:
                                return ['ok' => false, 'reason' => $reason, 'autoRotaAlternativa' => 7];
                                //
                                break;
                        }
                        break;

                    case 10:
                        $toTest = strtolower($msgCliente);
                        switch ($toTest) {
                            case 'sim':
                            case 's':
                                //enviar anexo por email
                                // GlobalHelper::sendAnexoEmail($chat->email);
                                return ['ok' => true, 'reason' => ""];
                                break;

                            default:
                                return ['ok' => false, 'reason' => $reason, 'autoRotaAlternativa' => 6];
                                // return ['ok'=>false,'reason'=>" "];
                                break;
                        }
                        break;

                    default:
                        return ['ok' => false, 'reason' => $reason];
                        break;
                }
                break;

            case 5:
                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                $msg = $msgCliente;
                switch ($chat->fase_bot) {
                    case 11:
                        $str = preg_replace('/[^0-9]+/', '', $msgCliente);
                        //  dd($msgCliente);
                        if (GlobalHelper::validadorCpfCnpj($str)) {
                            //VerificarWebservice para capturar nome do usuário
                            $ws = new TalkEasy();
                            $param = [
                                'CPF' => $str
                            ];
                            $ret = $ws->makeGetRequest('BuscarDadosCliente', $param);
                            if ($ret->STATUS == "OK") {
                                $nome_cliente = $ret->CLIENTE[0]->Nome;
                                $dt_nasc      = $ret->CLIENTE[0]->Data_Nascimento;
                                $a1 = new ChatCliParams();
                                $a1->nome_param = 'nome-cliente';
                                $a1->val_param = $nome_cliente;
                                $a1->id_chat = $chat->id;
                                $a1->save();
                                $a1 = new ChatCliParams();
                                $a1->nome_param = 'nome_usuario';
                                $a1->val_param = $nome_cliente;
                                $a1->id_chat = $chat->id;
                                $a1->save();
                                $a1 = new ChatCliParams();
                                $a1->nome_param = 'dt-nasc';
                                $a1->val_param = Date('d/m/Y', strtotime(explode('T', $dt_nasc)[0]));
                                $a1->id_chat = $chat->id;
                                $a1->save();
                                $a1 = new ChatCliParams();
                                $a1->nome_param = 'cpf_usuario';
                                $a1->val_param = $str;
                                $a1->id_chat = $chat->id;
                                $a1->save();
                                $chat->cpf_cnpj = $str;
                                $chat->save();
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                            } else {
                                //Tivemos um problema de conexao na API
                            }
                        } else {
                            $reason[0] = "Não identificamos seu CPF, favor inserir novamente. Confirme se os dados estão corretos. Lembrando que o CPF é composto de 11 números. Segue exemplo: 000.000.000-00 ou 00000000000.\n";
                            $reason[1] = "Não identificamos seu CPF, favor inserir novamente. Confirme se os dados estão corretos. Lembrando que o CPF é composto de 11 números. Segue exemplo: 000.000.000-00 ou 00000000000.\n";
                            $reason[2] = "Não identificamos seu CPF, favor inserir novamente. Informamos que é a última tentativa. Pode digitar...\n ";

                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }
                        break;
                    case 12:
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        $msg = strtolower($msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        if (!empty($tryIntention[2]) || $msg == 1 || $msg == "01") {
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[3]) || $msg == 2 || $msg == "02") {
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb, 'autoRotaAlternativa' => 11];
                        }
                        $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente. \n";
                        $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente. \n";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar... \n ";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        break;
                    case 13:
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        $dt_nasc = ChatCliParams::where(['id_chat' => $chat->id, 'nome_param' => 'dt-nasc'])->get()->first()->val_param;
                        try {
                            $dt = $msgCliente;
                            if ($dt_nasc == $dt) {
                                return ['ok' => true, 'reason' => "", 'params' => $paramsOb, 'autoRotaAlternativa' => 63];
                            } else {
                                $reason[0] = "A data de nascimento para o CPF informado não confere. Confirme se os dados estão corretos. Lembrando que a data de nascimento é composta DIA/MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/07/2019.";
                                $reason[1] = "A data de nascimento para o CPF informado não confere. Confirme se os dados estão corretos. Lembrando que a data de nascimento é composta DIA/MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/07/2019.";
                                $reason[2] = "A data de nascimento para o CPF informado não confere, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                                return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                            }
                        } catch (Exception $e) {
                            $reason[0] = "A data de nascimento para o CPF informado não confere. Confirme se os dados estão corretos. Lembrando que a data de nascimento é composta DIA/MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/07/2019.";
                            $reason[1] = "A data de nascimento para o CPF informado não confere. Confirme se os dados estão corretos. Lembrando que a data de nascimento é composta DIA/MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/07/2019.";
                            $reason[2] = "A data de nascimento para o CPF informado não confere, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }
                        break;
                    case 14:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $msg = $msgInicial;
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        if (!empty($tryIntention[10]) || $msg == 1 || $msg == "01") {
                            $msgCliente = "1";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[11]) || $msg == 2 || $msg == "02") {
                            $msgCliente = "2";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[12]) || $msg == 3 || $msg == "03") {
                            $msgCliente = "3";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        $reason[0] = "As opções disponíveis são: 1, 2 e 3. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponíveis são: 1, 2 e 3. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponível. Informamos que é a última tentativa. Pode digitar... ";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];

                        break;
                    case 15:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $msg = $msgInicial;
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        if (!empty($tryIntention[13]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[14]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[15]) || $msgInicial == 3 || $msgInicial == "03") {
                            $msgCliente = "3";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[16]) || $msgInicial == 4 || $msgInicial == "04") {
                            $msgCliente = "4";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[17]) || $msgInicial == 5 || $msgInicial == "05") {
                            $msgCliente = "5";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        $reason[0] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[2] = " Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        break;
                    case 16:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $msg = $msgInicial;
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        if (!empty($tryIntention[18]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[19]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if ($msgInicial == 0 || $msgInicial == "00") {
                            $msgCliente = "0";
                            // return ['ok' => true, 'reason' => "", 'params' => $paramsOb,];
                            return ['ok' => true, 'reason' => '', "params" => $paramsOb, 'autoRotaAlternativa' => 15];
                        }
                        $reason[0] = "As opções disponiveis são: 1, 2 e 0. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2 e 0. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";

                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];

                        break;
                    case 17:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        if (!empty($tryIntention[20]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $tit = 'Titular';
                            ChatCliParams::create([
                                'nome_param' => "tipo_usuario",
                                'val_param' => $tit,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[21]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "1";
                            $tit = 'Dependente';
                            ChatCliParams::create([
                                'nome_param' => "tipo_usuario",
                                'val_param' => $tit,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if ($msgInicial == 0 || $msgInicial == "0") {
                            // $msgCliente = "0";
                            // $tit = 'Dependente';
                            // ChatCliParams::create([
                            //     'nome_param' => "tipo_usuario",
                            //     'val_param' => $tit,
                            //     'id_chat' => $chat->id
                            // ]);
                            // $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            // return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                            return ['ok' => true, 'reason' => '', "params" => $paramsOb, 'autoRotaAlternativa' => 16];
                        }
                        $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        break;
                    case 18:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        $tit = 'Titular';
                        if (!empty($tryIntention[22]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $motivo = 'Perda';
                        }
                        if (!empty($tryIntention[23]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            $motivo = 'Roubo';
                        }
                        if (!empty($tryIntention[24]) || $msgInicial == 3 || $msgInicial == "03") {
                            $msgCliente = "3";
                            $motivo = 'Quebra';
                        }
                        if (!empty($tryIntention[25]) || $msgInicial == 4 || $msgInicial == "04") {
                            $msgCliente = "4";
                            $motivo = 'Chip com defeito';
                        }
                        if (!empty($tryIntention[26]) || $msgInicial == 5 || $msgInicial == "05") {
                            $msgCliente = "5";
                            $motivo = 'Outros';
                        }
                        if ($msgInicial == 0 || $msgInicial == "0") {
                            // $msgCliente = "5";
                            // $motivo = 'Outros';
                            return ['ok' => true, 'reason' => '', "params" => $paramsOb, 'autoRotaAlternativa' => 17];
                        }

                        if (!empty($motivo)) {
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Assistência médica',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_am",
                                'val_param' => 'Emitir 2ª via do cartão CNU',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "motivo_solicitacao",
                                'val_param' => $motivo,
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        }

                        $reason[0] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        break;
                    case 19:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        if (!empty($tryIntention[11]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            return ['ok' => true, 'reason' => ''];
                        }
                        $reason[0] = "A opção disponivel é: opção 1. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "A opção disponivel é: opção 1. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        return ['ok' => false, 'reason' => $reason];
                        break;
                    case 20:
                        $date = $msgCliente;
                        if (sizeOf(explode("/", $date)) > 0) {
                            $date = "01/" . $msgCliente;
                            $valideDate = GlobalHelper::validateDate($date, 'd/m/Y');
                        }
                        $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar...";
                        // dd($date);
                        if (!empty($valideDate)) {
                            if ($valideDate) {
                                //Capturar periodo
                                ChatCliParams::create([
                                    'nome_param' => "periodo",
                                    'val_param' => $msgCliente,
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao",
                                    'val_param' => 'Folha de pagamento',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "cpf_usuario",
                                    'val_param' => $chat->cpf_cnpj,
                                    'id_chat' => $chat->id
                                ]);
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                            } else {
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();

                                return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                            }
                        } else {
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }

                        break;
                    case 112:
                        $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar...";
                        $id_chat = $chat->id;
                        $lastmsg = Msg::where('id_chat', $id_chat)->get()->last();
                        $lastmsg = Msg::where('id_chat', $id_chat)->where('id', '<', $lastmsg->id)->get()->last()->msg;
                        $fase_cli = MsgFaseCliente::where(['id_cliente' => $id_chat])->where('id_fase_bot', '!=', $chat->fase_bot)->get()->last();
                        $fase = FasesBot::find($fase_cli->id_fase_bot);
                        $data = [
                            'last_fase' => $fase->id,
                            'last_sucessor' => $fase->id_happyday,
                            'last_predecessor' => $fase->id_predecessor,
                        ];
                        // dd([$fase->toArray(),$data,$lastmsg == $msgCliente]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();

                        if ($lastmsg == $msgCliente) {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        } else {
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb, 'autoRotaAlternativa' => 115];
                        }

                        // dd($fase_cli,$fase_cli_msg,$msgCliente,$chat->fase_bot);



                        // dd($data);
                        break;
                    case 114:
                        $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar...";
                        $id_chat = $chat->id;
                        $lastmsg = Msg::where('id_chat', $id_chat)->get()->last();
                        $lastmsg = Msg::where('id_chat', $id_chat)->where('id', '<', $lastmsg->id)->get()->last()->msg;
                        $fase_cli = MsgFaseCliente::where(['id_cliente' => $id_chat])->where('id_fase_bot', '!=', $chat->fase_bot)->get()->last();
                        $fase = FasesBot::find($fase_cli->id_fase_bot);
                        $data = [
                            'last_fase' => $fase->id,
                            'last_sucessor' => $fase->id_happyday,
                            'last_predecessor' => $fase->id_predecessor,
                        ];
                        // dd([$fase->toArray(),$data,$lastmsg == $msgCliente]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();

                        if ($lastmsg == $msgCliente) {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        } else {
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb, 'autoRotaAlternativa' => 115];
                        }

                        // dd($fase_cli,$fase_cli_msg,$msgCliente,$chat->fase_bot);



                        // dd($data);
                        break;
                    case 21:
                        $fix_str = strtolower($msgCliente);
                        $msg = strtolower($msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        if (!empty($tryIntention[2]) || $msg == 1 || $msg == "01") {
                            ChatCliParams::where('id_chat', $chat->id)->whereNotIn('nome_param', ['numero_contato', 'cpf_usuario', 'dt-nasc', 'nome_usuario', 'nome-cliente'])->delete();
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 14];
                        }
                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 61];
                        break;
                    case 118:
                        $fix_str = strtolower($msgCliente);
                        $msg = strtolower($msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        if (!empty($tryIntention[2]) || $msg == 1 || $msg == "01") {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 14];
                        }
                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 61];
                        break;
                    case 115:
                        $fix_str = strtolower($msgCliente);
                        $msg = strtolower($msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        if (!empty($tryIntention[2]) || $msg == 1 || $msg == "01") {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 14];
                        }
                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 61];
                        break;
                    case 22:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        if (!empty($tryIntention[20]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $tit = 'Titular';
                            ChatCliParams::create([
                                'nome_param' => "tipo_usuario",
                                'val_param' => $tit,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if (!empty($tryIntention[21]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "1";
                            $tit = 'Dependente';
                            ChatCliParams::create([
                                'nome_param' => "tipo_usuario",
                                'val_param' => $tit,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        if ($msgInicial == 0 || $msgInicial == "0") {
                            return ['ok' => false, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 15];
                        }
                        $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        break;
                    case 23:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        $tit = 'Titular';
                        if (!empty($tryIntention[22]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $motivo = 'Perda';
                        }
                        if (!empty($tryIntention[23]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            $motivo = 'Roubo';
                        }
                        if (!empty($tryIntention[24]) || $msgInicial == 3 || $msgInicial == "03") {
                            $msgCliente = "3";
                            $motivo = 'Quebra';
                        }
                        if (!empty($tryIntention[25]) || $msgInicial == 4 || $msgInicial == "04") {
                            $msgCliente = "4";
                            $motivo = 'Chip com defeito';
                        }
                        if (!empty($tryIntention[26]) || $msgInicial == 5 || $msgInicial == "05") {
                            $msgCliente = "5";
                            $motivo = 'Outros';
                        }
                        if (!empty($motivo)) {
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Assistência odontológica',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "motivo_solicitacao",
                                'val_param' => $motivo,
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                        }
                        $reason[0] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar... ";
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        if (!empty($motivo)) {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        } else {
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }

                        break;
                    case 24:
                        ChatCliParams::create([
                            'nome_param' => "dependente",
                            'val_param' => $msgCliente,
                            'id_chat' => $chat->id
                        ]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 25];
                        break;
                    case 116:
                        ChatCliParams::create([
                            'nome_param' => "dependente",
                            'val_param' => $msgCliente,
                            'id_chat' => $chat->id
                        ]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 117];
                        break;
                    case 25:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        $tit = 'Dependente';
                        if (!empty($tryIntention[22]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $motivo = 'Perda';
                        }
                        if (!empty($tryIntention[23]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            $motivo = 'Roubo';
                        }
                        if (!empty($tryIntention[24]) || $msgInicial == 3 || $msgInicial == "03") {
                            $msgCliente = "3";
                            $motivo = 'Quebra';
                        }
                        if (!empty($motivo)) {
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Assistência médica',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_am",
                                'val_param' => 'Emitir 2ª via do cartão CNU',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "motivo_solicitacao",
                                'val_param' => $motivo,
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                        }
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        $reason[0] = "As opções disponiveis são: 1, 2, 3. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        if (!empty($motivo)) {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        } else {
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }


                        break;
                    case 117:
                        // dd('aqui');
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        $tit = 'Dependente';
                        if (!empty($tryIntention[22]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $motivo = 'Perda';
                        }
                        if (!empty($tryIntention[23]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            $motivo = 'Roubo';
                        }
                        if (!empty($tryIntention[24]) || $msgInicial == 3 || $msgInicial == "03") {
                            $msgCliente = "3";
                            $motivo = 'Quebra';
                        }
                        if (!empty($motivo)) {
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Assistência odontológica',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_am",
                                'val_param' => 'Emitir 2ª via do cartão',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "motivo_solicitacao",
                                'val_param' => $motivo,
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                        }
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        $reason[0] = "As opções disponiveis são: 1, 2, 3. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        if (!empty($motivo)) {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        } else {
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }


                        break;
                    case 26:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);

                        if (!empty($tryIntention[19]) || $msg == 1 || $msg == "01") {
                            $ok = true;
                            $msgCliente = 1;
                        }
                        if (!empty($tryIntention[27]) || $msg == 2 || $msg == "02") {
                            $ok = true;
                            $msgCliente = 2;
                        }
                        if (!empty($tryIntention[18]) || $msg == 3 || $msg == "03") {
                            $ok = true;
                            $msgCliente = 3;
                        }
                        if (!empty($tryIntention[28]) || $msg == 4 || $msg == "04") {
                            $ok = true;
                            $msgCliente = 4;
                        }
                        if ($msg == 0 || $msg == "0") {
                            $ok = true;
                            $msgCliente = 0;
                            return ['ok' => true, 'reason' => '', "params" => $paramsOb, 'autoRotaAlternativa' => 15];
                        }
                        // $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();

                        if (!empty($ok)) {
                            return ['ok' => true, 'reason' => '', "params" => $paramsOb];
                        }
                        $reason[0] = "As opções disponiveis são: 1, 2, 3 e 4. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3 e 4. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        return ['ok' => false, 'reason' => $reason];
                        break;
                    case 27:
                        $date = $msgCliente;
                        if (sizeOf(explode("/", $date)) > 0) {
                            $date = "01/" . $msgCliente;
                            $valideDate = GlobalHelper::validateDate($date, 'd/m/Y');
                        }
                        // dd($date);
                        if (!empty($valideDate)) {
                            if ($valideDate) {

                                ChatCliParams::create([
                                    'nome_param' => "solicitacao",
                                    'val_param' => 'Benefícios',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao_beneficios",
                                    'val_param' => 'Convênio farmácia',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao_beneficios_cf",
                                    'val_param' => 'Consultar saldo e extrato de beneficiário do Convênio Farmácia',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "cpf_usuario",
                                    'val_param' => $chat->cpf_cnpj,
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "periodo",
                                    'val_param' => $msgCliente,
                                    'id_chat' => $chat->id
                                ]);
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                // dd($paramsOb);
                                return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 112];
                            } else {
                                $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                                $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                                // $reason[1] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                                $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                                return ['ok' => false, 'reason' => $reason];
                            }
                        } else {
                            $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                            $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                            // $reason[1] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                            $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                            return ['ok' => false, 'reason' => $reason];
                        }

                        break;
                    case 40:
                        $toTest = strtolower($msgCliente);
                        $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        // $reason[1] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $msg = strtolower($msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        // dd($msgCliente,$tryIntention);
                        if (!empty($tryIntention[2]) || $msg == 1 || $msg == "01") {
                            $ok = true;
                            $msgCliente = 1;
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "possibilidade_desbloqueio",
                                'val_param' => 'Sim',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Convênio farmácia',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_cf",
                                'val_param' => 'Cancelar cartão farmácia.',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            // dd($paramsOb);
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        }
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        if (!empty($tryIntention[3]) || $msg == 2 || $msg == "02") {
                            $msgCliente = 2;
                            $ok = false;
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "possibilidade_desbloqueio",
                                'val_param' => 'Não',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Convênio farmácia',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_cf",
                                'val_param' => 'Cancelar cartão farmácia',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            // dd($reason);
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        } else {
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 26];

                            // return ['ok' => false, 'reason'=>$reason, 'params' => $paramsOb];
                        }
                        break;
                    case 41:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        if (!empty($tryIntention[22]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $motivo = 'Perda';
                        }
                        if (!empty($tryIntention[23]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            $motivo = 'Roubo';
                        }
                        if (!empty($tryIntention[24]) || $msgInicial == 3 || $msgInicial == "03") {
                            $msgCliente = "3";
                            $motivo = 'Quebra';
                        }
                        if (!empty($tryIntention[25]) || $msgInicial == 4 || $msgInicial == "04") {
                            $msgCliente = "4";
                            $motivo = 'Chip com defeito';
                        }
                        if (!empty($tryIntention[26]) || $msgInicial == 5 || $msgInicial == "05") {
                            $msgCliente = "5";
                            $motivo = 'Outros';
                        }
                        if (isset($motivo)) {
                            ChatCliParams::create([
                                'nome_param' => "motivo_solicitacao",
                                'val_param' => $motivo,
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Convênio farmácia',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_cf",
                                'val_param' => 'Emitir 2ª via do cartão farmácia',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        $reason[0] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];


                        break;
                    case 42:

                        $nCard = preg_replace('/[^0-9.]+/', '', $msgCliente);
                        $reason[0] = "Apenas números são permitidos. Por favor, tente novamente.";
                        $reason[1] = "Apenas números são permitidos. Por favor, tente novamente.";
                        $reason[2] = "Apenas números são permitidos. Por favor, tente novamente.";
                        if (!empty($nCard)) {
                            ChatCliParams::create([
                                'nome_param' => "numero_cartao_farmacia",
                                'val_param' => $msgCliente,
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Convênio farmácia',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_cf",
                                'val_param' => 'Resetar a senha do meu cartão farmácia',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        } else {
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }



                        break;
                    case 43:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        switch ($msgCliente) {
                            case "alimentacao":
                            case "valealimentacao":
                            case "va":
                            case "alimentação":
                            case "1":
                            case "valealimentação":
                                $toSwitch = 1;
                                break;
                            case "refeicao":
                            case "valerefeicao":
                            case "2":
                            case "refeição":
                            case "valerefeição":
                            case "vr":
                                $toSwitch = 2;
                                break;
                            default:
                                $toSwitch = $msgInicial;
                                break;
                        }
                        $toTest = strtolower($msgCliente);
                        // dd($toSwitch);
                        switch ($toSwitch) {
                            case 1:
                            case 'alimentacao':
                            case 'alimentaçao':
                            case 'alimentação':
                                $tipoAl = 'Alimentação';
                                break;
                            case 2:
                            case 'refeicao':
                            case 'refeiçao':
                            case 'refeição':
                                $tipoAl = 'Refeição';
                                break;
                            case 0:
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                return ['ok' => true, 'reason' => 'reason', 'params' => $paramsOb, 'autoRotaAlternativa' => 15];
                                break;
                            default:
                                $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                                $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                                $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                                break;
                        }
                        // dd($reason);

                        if (!empty($reason)) {
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        }
                        // dd($paramsOb->toArray());
                        ChatCliParams::create([
                            'nome_param' => "tipo_vale_alimentacao",
                            'val_param' => $tipoAl,
                            'id_chat' => $chat->id
                        ]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();


                        return ['ok' => true, 'reason' => "", 'params' => $paramsOb];

                        break;
                    case 44:

                        $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        // $reason[1] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        break;
                    case 45:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        if (!empty($tryIntention[22]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $motivo = 'Perda';
                        }
                        if (!empty($tryIntention[23]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            $motivo = 'Roubo';
                        }
                        if (!empty($tryIntention[24]) || $msgInicial == 3 || $msgInicial == "03") {
                            $msgCliente = "3";
                            $motivo = 'Quebra';
                        }
                        if (!empty($tryIntention[25]) || $msgInicial == 4 || $msgInicial == "04") {
                            $msgCliente = "4";
                            $motivo = 'Chip com defeito';
                        }
                        if (!empty($tryIntention[26]) || $msgInicial == 5 || $msgInicial == "05") {
                            $msgCliente = "5";
                            $motivo = 'Outros';
                        }

                        if (!empty($motivo)) {
                            ChatCliParams::create([
                                'nome_param' => "solicitacao",
                                'val_param' => 'Benefícios',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios",
                                'val_param' => 'Vale alimentação',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "solicitacao_beneficios_va",
                                'val_param' => 'Emitir 2ª via do cartão vale alimentação',
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "motivo_solicitacao",
                                'val_param' => $motivo,
                                'id_chat' => $chat->id
                            ]);
                            ChatCliParams::create([
                                'nome_param' => "cpf_usuario",
                                'val_param' => $chat->cpf_cnpj,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                        }
                        $reason[0] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1, 2, 3, 4 e 5. Confirme a opção desejada e digite novamente.";
                        $reason[2] = " Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar...";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];

                        break;
                    case 46:
                        $date = $msgCliente;
                        $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019";
                        $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019";
                        // $reason[1] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                        $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                        // dd($date);
                        if (sizeOf(explode("/", $date)) > 0) {
                            $date = "01/" . $msgCliente;
                            // var_dump(); # true
                            $valideDate = GlobalHelper::validateDate($date, 'd/m/Y');
                        }
                        // dd($valideDate);
                        if (!empty($valideDate)) {
                            if ($valideDate) {
                                //Capturar periodo
                                ChatCliParams::create([
                                    'nome_param' => "periodo",
                                    'val_param' => $msgCliente,
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao",
                                    'val_param' => 'Benefícios',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao_beneficios",
                                    'val_param' => 'Vale alimentação',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao_beneficios_va",
                                    'val_param' => 'Emitir extrato de utilização e disponibilização do Vale Alimentação',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "cpf_usuario",
                                    'val_param' => $chat->cpf_cnpj,
                                    'id_chat' => $chat->id
                                ]);
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                // dd($paramsOb);
                                return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 112];
                            } else {
                                return ['ok' => false, 'reason' => $reason];
                            }
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }

                        break;
                    case 47:
                        $toTest = strtolower($msgCliente);
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        if (!empty($tryIntention[30]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            $tipoAl = 'Metropolitano';
                        }
                        if (!empty($tryIntention[31]) || $msgInicial == 2 || $msgInicial == "02") {
                            $msgCliente = "2";
                            $tipoAl = 'Urbano';
                        }
                        if ($msgInicial == 0 || $msgInicial == "0") {
                            return ['ok' => false, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 15];
                        }
                        if (isset($tipoAl)) {
                            ChatCliParams::create([
                                'nome_param' => "tipo_vale_transporte",
                                'val_param' => $tipoAl,
                                'id_chat' => $chat->id
                            ]);
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        }
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        $reason[0] = "As opções disponíveis são: 1 e 2 . Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponíveis são: 1 e 2 . Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar... ";
                        return ['ok' => false, 'reason' => $reason, 'params' => $paramsOb];
                        break;

                    case 48:
                        $msgInicial = $msgCliente;
                        $msgCliente = strtolower($msgCliente);
                        $msgCliente = str_replace(" ", "", $msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msgInicial);
                        if (!empty($tryIntention[28]) || $msgInicial == 1 || $msgInicial == "01") {
                            $msgCliente = "1";
                            return ['ok' => true, 'reason' => ""];
                        }
                        $reason[0] = "As opções disponiveis são: 1. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar... ";
                        return ['ok' => false, 'reason' => $reason];
                        break;
                    case 49:
                        $str = preg_replace('/[^0-9]+/', '', $msgCliente);

                        ChatCliParams::create([
                            'nome_param' => "telefone_atual_colaborador",
                            'val_param' => $msgCliente,
                            'id_chat' => $chat->id
                        ]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        return ['ok' => true, 'reason' => "", 'params' => $paramsOb];
                        break;
                    case 50:
                        ChatCliParams::create([
                            'nome_param' => "telefone_novo_colaborador",
                            'val_param' => $msgCliente,
                            'id_chat' => $chat->id
                        ]);
                        ChatCliParams::create([
                            'nome_param' => "solicitacao",
                            'val_param' => 'Processo de ponto',
                            'id_chat' => $chat->id
                        ]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        return ['ok' => true, 'reason' => "", 'params' => $paramsOb, 'autoRotaAlternativa' => 114];
                        break;
                    case 51:
                        return ['ok' => true, 'reason' => ""];
                        break;
                    case 58:
                        //Capturar nome do plano de saude
                        ChatCliParams::create([
                            'nome_param' => "operadora",
                            'val_param' => $msgCliente,
                            'id_chat' => $chat->id
                        ]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();

                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb];

                        break;
                    case 119:
                        //Capturar nome do plano de saude
                        ChatCliParams::create([
                            'nome_param' => "operadora",
                            'val_param' => $msgCliente,
                            'id_chat' => $chat->id
                        ]);
                        // dd($intencao_cliente);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb];

                        break;
                    case 59:
                        $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        // $reason[1] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                        $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                        // dd($msgCliente);
                        // $date = "01/".$msgCliente;
                        $date = $msgCliente;

                        if (sizeOf(explode("/", $date)) > 0) {
                            $date = "01/" . $msgCliente;
                            // var_dump(); # true
                            $valideDate = GlobalHelper::validateDate($date, 'd/m/Y');
                        }
                        if (!empty($valideDate)) {
                            if ($valideDate) {
                                //Capturar periodo
                                ChatCliParams::create([
                                    'nome_param' => "periodo",
                                    'val_param' => $msgCliente,
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao",
                                    'val_param' => 'Benefícios',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao_beneficios",
                                    'val_param' => 'Assistência médica',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao_beneficios_am",
                                    'val_param' => 'Emitir extrato de coparticipação Assistência Médica',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "cpf_usuario",
                                    'val_param' => $chat->cpf_cnpj,
                                    'id_chat' => $chat->id
                                ]);
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 112];
                            } else {
                                return ['ok' => false, 'reason' => $reason];
                            }
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }

                        break;
                    case 60:
                        $date = $msgCliente;
                        $reason[0] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        $reason[1] = "O periodo informado não confere. Confirme se os dados estão corretos. Lembrando que o periodo é composto de MÊS/ANO, lembrando que deve ser inserido em formato numerico 05/2019.";
                        // $reason[1] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                        $reason[2] = "O periodo não está no formato necessário, favor inserir novamente. Informamos que é a última tentativa. Pode digitar... ";
                        // dd($date);
                        if (sizeOf(explode("/", $date)) > 0) {
                            $date = "01/" . $msgCliente;
                            // var_dump(); # true
                            $valideDate = GlobalHelper::validateDate($date, 'd/m/Y');
                        }
                        // dd($valideDate);
                        if (!empty($valideDate)) {
                            if ($valideDate) {
                                //Capturar periodo
                                ChatCliParams::create([
                                    'nome_param' => "periodo",
                                    'val_param' => $msgCliente,
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao",
                                    'val_param' => 'Benefícios',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "solicitacao_beneficios",
                                    'val_param' => 'Vale transporte',
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "cpf_usuario",
                                    'val_param' => $chat->cpf_cnpj,
                                    'id_chat' => $chat->id
                                ]);
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 112];
                                // return ['ok' => true, 'reason' => '', 'params' => $paramsOb];
                            } else {
                                return ['ok' => false, 'reason' => $reason];
                            }
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }

                        break;
                    case 61:
                        $toTest = strtolower($msgCliente);
                        $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar... ";
                        $msg = strtolower($msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        $stat = -1;
                        if (!empty($tryIntention[2]) || $msg == 1 || $msg == "01") {
                            $stat = 1;
                        }
                        if (!empty($tryIntention[3]) || $msg == 2 || $msg == "02") {
                            $stat = 0;
                        }
                        $chat->isSatisfeitoAtendimento = $stat;
                        $chat->save();
                        if ($stat >= 0) {
                            return ['ok' => true, 'reason' => ''];
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }

                        break;
                    case 62:
                        $reason[0] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[1] = "As opções disponiveis são: 1 e 2. Confirme a opção desejada e digite novamente.";
                        $reason[2] = "Ainda não foi inserida uma opção disponivel. Informamos que é a última tentativa. Pode digitar... ";
                        $msg = strtolower($msgCliente);
                        $tryIntention = GlobalHelper::seekIntention($msg);
                        $stat = -1;
                        if (!empty($tryIntention[2]) || $msg == 1 || $msg == "01") {
                            $stat = 1;
                        }
                        if (!empty($tryIntention[3]) || $msg == 2 || $msg == "02") {
                            $stat = 0;
                        }
                        $chat->isSatisfeitoInfs = $stat;
                        $chat->save();
                        if ($stat >= 0) {
                            return ['ok' => true, 'reason' => ''];
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }
                        break;
                    case 63:
                        $str = preg_replace('/[^0-9]+/', '', $msgCliente);

                        ChatCliParams::create([
                            'nome_param' => "numero_contato",
                            'val_param' => $str,
                            'id_chat' => $chat->id
                        ]);
                        $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();

                        return ['ok' => true, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 14];

                        break;
                    default:
                        return ['ok' => false, 'reason' => '', 'params' => $paramsOb, 'autoRotaAlternativa' => 51];
                        break;
                }
                break;

            case 101:
                //Arvore Teste
                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                $msg = $msgCliente;
                switch ($chat->fase_bot) {
                    case 120:
                        break;
                    case 121:
                        break;
                    case 122:
                        break;
                    case 123:
                        break;
                    case 124:
                        break;
                    case 125:

                        break;
                }
                break;

            case 6:
                return ['ok' => true, 'reason' => ""];
                break;
            case 7:
                switch ($chat->fase_bot) {
                    case 90:
                        if (GlobalHelper::validadorCpfCnpj($msgCliente)) {
                            $soap = new SoapRecupera();
                            $ret = $soap->consultaCPF($msgCliente);
                            $cod = $ret->ConsultarClientePorCPFResult->StatusRetorno->CodigoRetorno;
                            $reason[0] = "Cpf inválido. Por favor, tente novamente - $cod";
                            $reason[1] = "Cpf inválido. Por favor, tente novamente - $cod";
                            $reason[2] = "Cpf inválido. Por favor, tente novamente. Última tentativa - $cod";
                            if ((int)$cod > 0) {
                                //cpf não encontrado ou problema na api
                                return ['ok' => false, 'reason' => $reason];
                            }
                            $nome_cliente = $ret->ConsultarClientePorCPFResult->Clientes->Cliente->Nome;
                            $cpfCli = $ret->ConsultarClientePorCPFResult->Clientes->Cliente->CPF;
                            $saida = "\n";
                            $chat->cpf_cnpj = $cpfCli;
                            $chat->save();
                            ChatCliParams::create([
                                'nome_param' => "nome-cliente",
                                'val_param' => $nome_cliente,
                                'id_chat' => $chat->id
                            ]);

                            $data_calc = (string) Date('Y-m-d');
                            $cpf = $msgCliente;
                            unset($soap);
                            $soap = new SoapRecupera();
                            $dividas = $soap->ConsultarDividaEmAberto($cpf, $data_calc);
                            $cod = $dividas->ConsultarDividaEmAbertoResult->StatusRetorno->CodigoRetorno;
                            if ((int)$cod > 0) {
                                return ['ok' => false, 'reason' => $reason];
                            }
                            $contratos = $dividas->ConsultarDividaEmAbertoResult->Contratos;
                            $contratosArr = [];
                            $api = new FortBrasilApi;
                            // dd($api);
                            try {
                                // dd($ret);
                                $ret = $api->getDadosCartao($msgCliente);
                                if (!empty($ret)) {
                                    $cod = $ret->code;
                                    switch ($ret->code) {
                                        case 200:
                                            $encontrado = true;
                                            foreach ($ret->data as $dt) {
                                                $num_cartao = $dt->numeroCartao;
                                                $icon = $dt->icon;
                                                // $cont->cartao_mask = $num_cartao;
                                                // $cont->cartao_logo = $icon;
                                                // $cont->save();
                                            }
                                            break;
                                        default:
                                            $encontrado = false;
                                            $msg = "Algo deu errado nesta requisição";
                                            break;
                                    }
                                }
                            } catch (Exception $e) {
                                // dd($e->getMessage());
                            }

                            foreach ($contratos as $ctr => $contrato) {
                                $chat->contrato = $contrato->CodigoContrato;
                                $cod_contrato = $contrato->CodigoContrato; #"<button class='btn btn-default form-control clickVal' value=''>$contrato->CodigoContrato</button>";
                                $contratosArr[$contrato->CodigoContrato] = ['type' => 'button', 'value' => $contrato->CodigoContrato, 'text' => $num_cartao ?? $contrato->CodigoContrato];
                            }
                            $chat->save();
                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb, 'extras' => $contratosArr];
                        } else {
                            $reason[0] = "Cpf inválido. Por favor, tente novamente";
                            $reason[1] = "Cpf inválido. Por favor, tente novamente";
                            $reason[2] = "Cpf inválido. Por favor, tente novamente. Última tentativa";
                            return ['ok' => false, 'reason' => $reason];
                        }
                        break;
                    case 94:
                        //Procurar por contrato
                        $cpf = $chat->cpf_cnpj;
                        $data = Carbon::now()->format('Y-m-d');
                        $soap = new SoapRecupera();
                        $ret = $soap->SolicitarOpcoesPagamento($cpf, $data);
                        $cod = $ret->SolicitarOpcoesPagamentoResult->CodigoSolicitacaoOpcoesPagamento ?? 0;
                        if ((int)$cod > 0) {
                            $chat->cod_opcoes_pag = $cod;
                            $chat->save();
                            for ($i = 1; $i < 20; $i++) {
                                $ofertas = $soap->ConsultarOpcoesPagamento($cpf, $cod);
                                if ((int)$ofertas->ConsultarOpcoesPagamentoResult->StatusRetorno->CodigoRetorno > 0) {
                                    $msg = "Oferta:" . $cod . " - " . (int)$ofertas->ConsultarOpcoesPagamentoResult->StatusRetorno->CodigoRetorno . " " . $ofertas->ConsultarOpcoesPagamentoResult->StatusRetorno->MensagemRetorno;
                                    sleep(4);
                                } else {
                                    $offToGo = $ofertas;
                                    break;
                                }
                            }
                        }
                        if (!empty($offToGo)) {
                            $planos = $offToGo->ConsultarOpcoesPagamentoResult->OpcoesPagamento->OpcaoPagamento->Planos->Plano;
                            foreach ($planos as $ctr => $plano) {
                                $qtdParcs = (int)$plano->QtdeParcelas;
                                if ($qtdParcs > 0) {
                                    $texto = ($qtdParcs + 1) . "x de R$" . number_format($plano->ValorEntrada, 2, ',', '.');
                                } else {
                                    $texto = "À Vista - R$" . number_format($plano->ValorEntrada, 2, ',', '.');
                                }
                                $contratosArr[$plano->CodigoPlano] = ['type' => 'button', 'value' => $plano->CodigoPlano, 'text' => $texto];
                            }
                        } else {
                            //Ver qual é o ponto alternativo da árvore
                        }
                        return ['ok' => true, 'reason' => "", 'extras' => $contratosArr];
                        break;
                    case 95:
                        $cpf = $chat->cpf_cnpj;
                        $cod_opcoes_pag = $chat->cod_opcoes_pag;
                        $cod_plano = $msgCliente;
                        $soap = new SoapRecupera;
                        // dd($cpf,$cod_opcoes_pag,$cod_plano);
                        // $ret = $soap->ConfirmarOpcaoPagamento($cpf,$cod_opcoes_pag,$cod_plano);
                        // if(empty($confirmacao)){
                        //Fazer request para selecionar oferta, armazenar código de parcelamento; Em seguida gerar o boleto.
                        $cnf = $soap->ConfirmarOpcaoPagamento($cpf, $cod_opcoes_pag, $cod_plano);
                        if ($cnf->ConfirmarOpcaoPagamentoResult->StatusRetorno->CodigoRetorno > 0) {
                            //Houve algum erro durante esta requisição, tratar e depois retornar para tela
                            $msg = $cnf->ConfirmarOpcaoPagamentoResult->StatusRetorno->MensagemRetorno;
                            #TODO - 25-03-2020
                            //Codigo 9 -> OFerta já confirmada, apenas devolver o boleto $cnf->ConfirmarOpcaoPagamentoResult->StatusRetorno->CodigoRetorno
                            // return; $msg;
                        }
                        // if(!empty($msg))
                        // dd($msg);
                        $cod_parcelamento = $cnf->ConfirmarOpcaoPagamentoResult->Parcelamento->CodigoParcelamento;
                        $data_parcelamento = explode("T", $cnf->ConfirmarOpcaoPagamentoResult->Parcelamento->DataParcelamento)[0];
                        if (is_array($cnf->ConfirmarOpcaoPagamentoResult->Parcelamento->Parcelas->Parcela)) {
                            $venc_parcela = explode("T", $cnf->ConfirmarOpcaoPagamentoResult->Parcelamento->Parcelas->Parcela[0]->DataVencimento)[0];
                        } else {
                            $venc_parcela = explode("T", $cnf->ConfirmarOpcaoPagamentoResult->Parcelamento->Parcelas->Parcela->DataVencimento)[0];
                        }
                        // $confirmacao = new ConfirmacaoOpcaoPagamento();
                        // $confirmacao->id_plano = $plano;
                        // $confirmacao->codigo_parcelamento = $cod_parcelamento;
                        // $confirmacao->data_pagamento = $data_parcelamento;
                        // $confirmacao->data_parcela = $venc_parcela;
                        // $confirmacao->id_cliente = $cliente->id;
                        // $confirmacao->save();

                        $qtd_parcs = (int)substr($msgCliente, -1);
                        $chat->cod_acordo = $cod_parcelamento;
                        ChatCliParams::create([
                            'nome_param' => "acordo",
                            'val_param' => $cod_parcelamento,
                            'id_chat' => $chat->id
                        ]);
                        ChatCliParams::create([
                            'nome_param' => "condicao-parcelamento",
                            'val_param' => $qtd_parcs > 0 ? ($qtd_parcs + 1) . "x " : 'À vista ',
                            'id_chat' => $chat->id
                        ]);
                        // $chat->cod_confirmacao
                        $chat->data_pagamento = $data_parcelamento;
                        $chat->data_parcela = $venc_parcela;
                        $chat->save();

                        //Fazer Requisição do Boleto
                        for ($i = 1; $i <= 5; $i++) {
                            $bol = $soap->EmitirBoletoPDF($cpf, $cod_parcelamento, $venc_parcela, $data_parcelamento);
                            // dd($bol);
                            if ((int)$bol->EmitirBoletoPDFResult->StatusRetorno->CodigoRetorno > 0) {
                                //Houve algum erro durante esta requisição, tratar e depois retornar para tela
                                $msg = (int)$bol->EmitirBoletoPDFResult->StatusRetorno->CodigoRetorno . " - " . $bol->EmitirBoletoPDFResult->StatusRetorno->MensagemRetorno;
                                //Codigo 9 -> OFerta já confirmada, apenas devolver o boleto $cnf->ConfirmarOpcaoPagamentoResult->StatusRetorno->CodigoRetorno
                                //Codigo 999 -> Erro no registro do boleto
                                // dd($msg);
                                // sleep(2);
                            } else {
                                $str_boleto = $bol->EmitirBoletoPDFResult->BoletoPDF;
                                $chat->url_boleto = base64_encode($str_boleto);
                                $chat->save();
                            }
                        }
                        // dd($bol);

                        if (!empty($str_boleto)) {
                            // print_r($str_boleto);
                            // $boleto = new BoletoCliente;
                            // $boleto->id_plano = $plano;
                            // $boleto->id_confirmacao = $confirmacao->id;
                            // $boleto->id_cliente = $cliente->id;
                            // $boleto->base64_boleto = base64_encode($str_boleto);
                            // $boleto->save();
                            // // dd($boleto);
                            // $a = "<a class='collapsed btn btn-default' target='_blank' href='/ajaxLoadF/downloadBoleto?bol=$boleto->id&cod_parc=$cod_parcelamento'>$cod_parcelamento.pdf</a><br> ";
                            $texto = "$cod_parcelamento.pdf";
                            $contratosArr[$cod_parcelamento] = ['type' => 'button', 'value' => $chat->id, 'text' => $texto, 'evitarClick' => true, 'href' => base64_encode($str_boleto)];
                            // $contratosArr[$cod_parcelamento] = ['type'=>'text','value'=>'','text'=>"Agradecemos por negociar com a FortBrasil - O crédito que chega junto.Dúvidas, acesse https://www.fortbrasil.com.br/"];

                            $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => true, 'reason' => "", 'params' => $paramsOb, 'extras' => $contratosArr];
                            // die();
                        } else {
                            // $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                            return ['ok' => false, 'reason' => "Opa, parece que houve um problema no nosso servidor de geração de boletos. Por favor, tente novamente mais tarde."];
                        }


                        break;
                }
                return ['ok' => true, 'reason' => ''];
                break;

            case 8:
                switch ($chat->fase_bot) {
                    case 101:
                        $reason[0] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $reason[1] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $reason[2] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        if (GlobalHelper::validadorCpfCnpj($msgCliente)) {
                            $forns = NGasFornecedores::where('cpf_cnpj', $msgCliente)->get();
                            if ($forns->count() > 0) {
                                $chat->cpf_cnpj = $forns->first()->cpf_cnpj;
                                $chat->save();
                                return ['ok' => true, 'reason' => ""];
                            } else {
                                return ['ok' => false, 'reason' => $reason];
                            }
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }
                        break;
                    case 110:
                        $reason[0] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $reason[1] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $reason[2] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $c = $chat->cpf_cnpj;
                        $forns = NGasFornecedores::where(['cpf_cnpj' => $c, 'id_ebs' => $msgCliente])->get();
                        if ($forns->count() > 0) {
                            return ['ok' => true, 'reason' => ""];
                        } else {
                            return ['ok' => false, 'reason' => $reason];
                        }
                        break;
                    case 102:
                        $reason[0] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $reason[1] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $reason[2] = "Os dados não foram identificados. Por favor, verifique e digite novamente.";
                        $btnsExtras[0] = ['type' => 'button', 'value' => 'Sim', 'text' => 'Sim'];
                        $btnsExtras[1] = ['type' => 'button', 'value' => 'Não', 'text' => 'Não'];
                        $vales = NGasValeGasFase2::where('senha_aleatoria', $msgCliente)->get();
                        // dd($msgCliente,$vales);
                        if ($vales->count() > 0) {
                            $vale = $vales->first();
                            if ($vale->is_disponivel == 1) {
                                $chat->contrato = $msgCliente;
                                $chat->save();
                                return ['ok' => true, 'reason' => '', 'extras' => $btnsExtras];
                            } else {
                                return ['ok' => false, 'reason' => $reason, 'autoRotaAlternativa' => 107, 'extras' => $btnsExtras];
                            }
                        } else {
                            return ['ok' => false, 'reason' => $reason, 'autoRotaAlternativa' => 106, 'extras' => $btnsExtras];
                        }
                        break;
                    case 103:
                        $reason[0] = "Código não utilizado.";
                        $reason[1] = "Código não utilizado.";
                        $reason[2] = "Código não utilizado.";
                        $btnsExtras[0] = ['type' => 'button', 'value' => 'Sim', 'text' => 'Sim'];
                        $btnsExtras[1] = ['type' => 'button', 'value' => 'Não', 'text' => 'Não'];
                        switch ($intencao_cliente) {
                            case 2:
                                $data_consumo = Carbon::now();
                                // $data_consumo = Carbon::now()->format('d/m/Y H:i:s');

                                $valeG = NGasValeGasFase2::where('senha_aleatoria', $chat->contrato)->get()->first();
                                $fornG = NGasFornecedores::where('cpf_cnpj', $chat->cpf_cnpj)->get()->first();
                                $valeG->is_disponivel = 0;
                                $valeG->id_fornecedor_consumo = $fornG->id;
                                $valeG->data_consumo = $data_consumo->format('Y-m-d H:i:s');
                                $valeG->save();
                                //Armazenar parametros para mensagem
                                $log = new NGasLogs;
                                $log->id_chat = $chat->id;
                                $log->id_valegas = $valeG->id;
                                $log->id_fornecedor = NGasFornecedores::where('cpf_cnpj', $chat->cpf_cnpj)->get()->first()->id;
                                $log->save();
                                // dd($log,$data_consumo);
                                ChatCliParams::create([
                                    'nome_param' => "codigo",
                                    'val_param' => $chat->contrato,
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "data",
                                    'val_param' => $data_consumo->format('d/m/Y H:i:s'),
                                    'id_chat' => $chat->id
                                ]);
                                ChatCliParams::create([
                                    'nome_param' => "codigo-conf",
                                    'val_param' => $log->id,
                                    'id_chat' => $chat->id
                                ]);
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->get();
                                return ['ok' => true, 'reason' => "", 'params' => $paramsOb, 'extras' => $btnsExtras];
                                break;
                            default:
                                return ['ok' => false, 'reason' => $reason, 'autoRotaAlternativa' => 108, 'extras' => $btnsExtras];
                                break;
                        }
                        break;
                    case 104:
                        switch ($intencao_cliente) {
                            case 2:
                                $paramsOb = ChatCliParams::where(['id_chat' => $chat->id])->delete();
                                break;
                        }
                        return ['ok' => true, 'reason' => ""];
                        break;
                    default:
                        return ['ok' => true, 'reason' => ""];

                        break;
                }

                break;

            default:
                return ['ok' => false, 'reason' => "Opa! Este cliente ainda possui árvore implantada\n"];
                break;
        }
    }
}
