<?php

namespace App\Http\Controllers;

use App\Operador;
use App\WSR\Chat;
use App\Operacoes;
use Illuminate\Http\Request;

class GestorWcController extends Controller
{
    public function login(Request $req){
        // $gameShark = $req->gs; -> Moment->now() --> Converter para data do log

      
    }

    public function listarAtendimentos(Request $request){
        $id_cliente = 10;
        $situacao = $request->situacao ?? null;
        $status = $request->status ?? null;
        $atendente = $request->atendente ?? null;
        $canal = $request->canal ?? null;

        $chats = Chat::where('id_cliente',$id_cliente);
        if(!empty($situacao)){
            $chats = $chats->where('id_situacao',$situacao);
        }
        if(!empty($status)){
            $chats = $chats->where('status',$status);
        }
        if(!empty($atendente)){
            $chats = $chats->where('id_atendente',$atendente);
        }
        if(!empty($canal)){
            $chats = $chats->where('plataforma',$canal);
        }

        return response()->json($chats->paginate(10) ?? [], 200);
    }

    public function listarUsuarios(Request $request){
        $operadores = Operador::all();
        // Operacoes::all();
        return response()->json($operadores);
    }

    public function editarUsuario(Request $request){
        
    }

    public function editarAtendimento(Request $request){
        
    }
}
