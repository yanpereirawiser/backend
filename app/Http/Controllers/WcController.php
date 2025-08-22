<?php

namespace App\Http\Controllers;

use App\Canais;
use Illuminate\Support\Facades\Log;

use App\WSR\Msg;
use App\Operador;
use App\Statuses;
use App\WSR\Chat;
use App\LogWebChat;
use App\WSR\Receiver;
use App\WSR\Situacoes;
use App\Events\NovoChat;
use App\WSR\ChatSituacoes;
use Illuminate\Http\Request;
use App\Mail\WiserChannelEmail;
use IWasHereFirst2\LaravelMultiMail\Facades\MultiMail;

class WcController extends Controller
{

    public function updateSituacaoChat(Request $request){
        $id_chat = $request->idChat;
        $id_situacao = $request->id_situacao;
        $id_user = $request->id_user;
        $isOperador = $request->isOperador ?? 1;


        $chat = Chat::find($id_chat);
        /**
         * Registo dos eventos de mudança
         *  TODO 29/06/2020 - 11:36
         *   DOING 
         *   DONE 29/06/2020 - 14:00
         * 
         **/
        
         ChatSituacoes::create([
            'id_chat' => $id_chat,
            'id_situacao_anterior' => $chat->id_situacao,
            'id_situacao' => $id_situacao,
            'id_user' => $id_user,
            'is_atendimento' => $isOperador
         ]);

         
         $chat->id_situacao = $id_situacao;
         $chat->save();
         return response()->json($chat,200);
        
    }

    public function getSituacoes(Request $request){
        $sits = Situacoes::orderBy('situacao','asc')->where('ativo',1)->get();
        foreach($sits as $sit){
            $saida[$sit->id] = ['desc'=>$sit->situacao,'id'=>$sit->id];
        }
        return response()->json($saida ?? '',!empty($saida) ? 200 : 204);
    }
    public function getMessages(Request $request){
        $msgs = Msg::where('id_chat',$request->id_chat)->get();
        $arr = [];
        foreach($msgs as $ms){
            $obj = new \StdClass;
            $obj->isSeen = true;
            $fromClient = (bool)$ms->fromClient;
            $obj->isSent = !$fromClient;
            $obj->is_anexo =$ms->is_anexo;
            $obj->anexo_type =$ms->anexo_type;
            $obj->textContent = $ms->msg;
            $obj->time = $ms->data_msg->format('Y-m-d H:i:s');
            $arr[] = $obj;
        }
        $data = [
            'isPinned' => true,
            'msg' => $arr
        ];

        return response()->json($data,200);
    }
    public function getChatsByUser(Request $request){
        /**
         * TODO
         * FILTRO Search - 17/06/2020
         * DOING - 19/06/2020 10:25
         * ENDTODO -> 29/09/2020 09:00
         * AUTOR: Amarildo
        */
        try{
            $situacao = $request->id_situacao ?? false;
            $contato  = $request->nome_contato ?? false;
            $chats = Chat::query();
            $chats = $chats->where(['id_atendente'=>$request->idUser,'status'=>1]);
            if($contato){
                $chats = $chats->where('contato',$contato);
            }
            if($situacao){
                $chats = $chats->whereIn('id_situacao',$situacao);
            }
            $chats = $chats->orderBy('ultima_interacao_from_cliente','desc');
            $chats = $chats->paginate(10);
            $data = [
                'data' => $chats ?? null,
                'numchats' => $chats->count(),
                'numChatsPendentes' => null,
                'numChatsPendentes10Min' => null,
                'numChatsPendentes10ate30' => null,
                'numChatsPendentesOver30' => null
            ];
            return response()->json($data,!empty($chats) ? 200 : 204);
        }catch(Exception $e){
            return response()->json($e,500);
        }      
    }
    public function getChat(Request $request){
        ##TODO
        ### Filtro de Search - 17/06/2020
        ##ENDTODO
        $chat = Chat::find($request->idChat);
        $chat->counter=0;
        $chat->save();
        $chat->id_user = $chat->id_atendente ?? 0;
        $chat->is_operador = $chat->is_operador ;
        //Evento de retirada
        event(new \App\Events\NovoChat($chat->toArray()));
        $data = [
            
                'chat' => $chat ?? null,
                'msgs' => $chat->msgs ?? []
            
        ];
        return response()->json($data,!empty($chat) ? 200 : 204);
    }
    public function logWebChat(Request $request){
        return LogWebChat::create($request->all());
    }

    public function getWebChat(Request $request){
        $sessionId = $request->sessionId;
        $receiver = $request->receiver;
        $rec = Receiver::where('pivot',$receiver)->get();
        if($rec->count() > 0){
            $rec = $rec->first();
            $chat = Chat::where([
                'id_canal'=>$rec->id_canal,
                'contato'=>$sessionId,
                'status'=>1,
                'id_cliente'=>$rec->id_cliente
            ])->get();
            if($chat->count() > 0){
                return response()->json(['msgs'=> $chat->first()->msgs ],200);

            }else{
                return response()->json(['msg'=>'Cliente não possui chats.'],204);

            }

        }else{
            return response()->json(['msg'=>'Receiver não encontrado'],204);
        } 
    }
    public function getStartFilters(Request $request){
        $id_gestor = $request->idg;

        #13/08/2020#
        $canais = Canais::all();//Aplicar Filtro de Operação
        $situacoes = Situacoes::all();//Aplicar Filtro de Operação
        $atendentes =  Operador::all(); //Aplicar filtro do gestor/Operação
        $statuses = Statuses::all(); //Aplicar Filtro de Operação

        $data = [
            'canais' => $canais,
            'situacoes' => $situacoes,
            'atendentes' => $atendentes,
            'statuses' => $statuses,
        ];


        return response()->json($data,200);

    }
    public function updateStatusOperador(Request $request){
        $operador = Operador::find($request->id_operador);
        $operador->status = $request->status;
        return response()->json($operador->save(),200);


    }
    public function getCanais(Request $request){
        return response()->json(Canais::where('ativo',1)->get(),200);
    }

    public function sendOnChannel($msg,$to,$anexos,$from='wiser.contatosite@activox.com.br'){
        $to="amarildo.pena@wisertecnologia.com.br";
        if(count($anexos[$from]) > 0){
            foreach($anexos[$from] as $anexo){
                $url_file = $_SERVER['DOCUMENT_ROOT']."\\anexos\\".$anexo['msg'];
                // dd($url_file);
            }
         $mail = \MultiMail::to($to)->addAttachment($url_file)->from($from)->send(new WiserChannelEmail($msg));
        dd($mail);
        }
        // $mail = \MultiMail::to($to)->from($from)->addAttachment()->send(new WiserChannelEmail($msg));
        // $mail->;
        // $mail->addAttachment('');
        return true;
        // return $mail->send() ;
        // return \MultiMail::;
    }

    public function sendMessage(Request $request){
        ##TODO
        ### Filtro de Search - 17/06/2020
        ##ENDTODO
        // $msg['id'] = 997;
        // $msg['title'] = 'WS -  Enviando mensagem';
        $chat = Chat::with('icon')->find($request->id_chat);
        if($chat->counter > 0 ){
            $chat->counter++;
        }else{
            $chat->counter = 1;
        }
        $chat->save();
        $chat = $chat->toArray();
        $msg['id_chat'] = $request->id_chat;
        $msg['id_operador_chat'] = $chat->id_atendente ?? 0;
        $msg['id_canal'] = $request->id_canal ?? 3;
        $msg['msg'] = $request->msg;
        $msg['id_user'] = $request->id_user ?? null;
        $msg['is_operador'] = $request->is_operador ?? 0;
        $msg['nome_perfil'] = $request->nome_perfil;
        $msg['sync'] = $request->sync;
        $msg['data_msg'] = $request->data_msg;
        $msg['fromClient']  = $request->fromClient ?? 1;

        $msgModel = new Msg($msg);
        $msgModel->save();
        $msg['id'] = $msgModel->id;

        // if($msg['id_canal'] == 4 ){
        if($msg['id_canal'] == 4 && $msg['fromClient'] == 0){
            //enviar e-mail para cliente
            $anexos = $request->atts;
            $anexos_from = $request->atts_from;
            // $from = indexOf($request->atts);
            if(count($request->atts["contato@nacionalgas.com.br"]) > 0){
                // dd($request->atts_from);
                // dd($anexos);
            }
            $to = $chat['unique_chat'];
            $this->sendOnChannel($msg['msg'],$to,$anexos,$anexos_from);
        }
        // dd(msg)
        event(new \App\Events\SendMessage($msg));
        // Log::debug(event(new \App\Events\SendMessage($msg)));
        event(new \App\Events\NovoChat((array)$chat));
        return response()->json($msgModel,200);
    }
    public function receiveMessage(Request $request){
        ##TODO
        ### Filtro de Search - 17/06/2020
        ##ENDTODO
        $receiver = $request->receiver;
        $msg = $request->msg;
        $atts_from = $request->atts_from;
        $atts = $request->atts;
        $contato = $request->contato;
        $rec = Receiver::where('pivot',$receiver)->get();
        if(empty($request->data_msg)){
            $dt = (string)Date('Y-m-d H:i:s');
        }else{
            $dt = $request->data_msg;
        }
        // dd($rec->count());
        if($rec->count() > 0){
            $rec = $rec->first();
            $id_canal = $rec->id_canal;
            $chat = Chat::with('icon')->where([
                'contato' => $contato,
                'id_canal' => $id_canal,
                'id_cliente' => $rec->id_cliente,
                'status' => 1,
            ])
            ->get();
            if($chat->count() == 0){
                $chat = new Chat([
                    'id_atendente' => 1,
                    'is_operador' => 1,
                    'id_cliente' => $rec->id_cliente,
                    'id_situacao' => 21,
                    'id_canal' => $rec->id_canal,
                    'contato' => $contato,
                    'unique_chat' => $contato,
                    'plataforma' =>  $rec->id_canal,
                    'status' => 1,
                    'data_ultima_interacao' => $dt,
                    'ultima_interacao_from_cliente' => $dt,
                    'counter' => 1,
                ]);
                $chat->save();
                // $chats->with('icon');
                // $nChat = Chat::with('icon')->find($chat->id);
                $arr_chat = $chat->toArray();
                // dd($arr_chat);
                // event(new \App\Events\NovoChat($arr_chat));
                // dd('ok');

            }else{
                $chat = $chat->first();
                $chat->data_ultima_interacao = $dt;
                $chat->save();
            }
            
            
            $id_chat = $chat->id;
            $id_canal = $chat->id_canal;
            $nome_perfil = $chat->contato;
            $sync = 1;
            $data_msg = $dt;
            $fromClient = 1;
            $newReq = new Request();
            $newReq->replace([
                'id_chat' => $id_chat,
                'id_canal' => $id_canal,
                'msg' => $msg,
                'id_user' => null,
                'id_atendente' => 1,
                'is_operador' => 1,
                'atts' => $atts,
                'atts_from' => $atts_from,
                'nome_perfil' => $nome_perfil,
                'sync' => $sync,
                'data_msg' => $data_msg,
                'fromClient' =>$fromClient
            ]);
            
            return $this->sendMessage($newReq);
        }else{
            //Criar chat generico ? 
            //Criar arvore de atendimento genérico
        }
        
    }
    public function updateChat(Request $request){
        ##TODO
        ### Filtro de Search - 17/06/2020
        ##ENDTODO
        $id = $request->id;
        $chat = Chat::find($id);
        // $chatTogo = Chat::find($id)->toArray();
        // return $request->id_situacao;
        $chat->update($request->all());
        $chat->id_user = $chat->id_atendente ?? 0;
        $chat->is_operador = $chat->is_operador ;
        //Evento de retirada
        event(new \App\Events\NovoChat($chat->toArray()));
        return response()->json($chat,200);

    }
}

