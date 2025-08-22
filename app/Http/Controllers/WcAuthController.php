<?php

namespace App\Http\Controllers;

use App\Operador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class WcAuthController extends Controller
{
    public function loginGestor(Request $req){
        $login = $req->login;
        $pass = $req->pass;
        
        $data['msg'] = "Usuário não encontrado";
        $data['data'] = [];

        $operador = Operador::where(['login'=>$login,'is_gestor',1])->get();
        if($operador->count() > 0){
            $operador = $operador->first();
            if(Hash::check($pass,$operador->pass)){
                unset($data['msg']);
                $data['data'] = $operador->toArray();
                return response()->json($data,200);
            }else{
                $data['msg'] = "Senha inválida";
                return response()->json($data,401);
            }
        }
        return response()->json($data,401);
    }
    public function login(Request $req){

        // $gameShark = $req->gs; -> Moment->now() --> Converter para data do log

        $login = $req->login;
        $pass = $req->pass;
        
        $data['msg'] = "Usuário não encontrado";
        $data['data'] = [];

        $operador = Operador::where('login',$login)->get();
        if($operador->count() > 0){
            $operador = $operador->first();
            if(Hash::check($pass,$operador->pass)){
                unset($data['msg']);
                $data['data'] = $operador->toArray();
                return response()->json($data,200);
            }else{
                $data['msg'] = "Senha inválida";
                return response()->json($data,401);
            }
        }
        return response()->json($data,401);
    }

    public function novoOperador(Request $req){


        $operador = new Operador;
        
    }
}
