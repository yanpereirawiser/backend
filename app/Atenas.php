<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Jeylabs\Wit\Wit;

class Atenas extends Model
{
    protected $saver;
    private $token = "M2LHNIU5LX6NQ47KG6V7Z6AF6WHQ5GQR";
    public $wit;
    protected $password;
    protected $bearer;


    function __construct()
    {
        $access_token = $this->token;
        $wit = new Wit($access_token, $isAsyncRequests = false);
        $this->wit = $wit;
    }

    public function getIntent($texto){
        $response = $this->wit->getIntentByText($texto);
        return $response;
    }

    public function refletir($arr){
        $texto = $arr["msg"]->msg;
        $fase = $arr["fase"];
        $operacao = $arr["operacao"];
        $myBody = [
            'texto' => $texto,
            'fase' => $fase,
            'operacao' => $operacao
        ];
        $response = $this->wit->getIntentByText($texto);
        $id_chat = $arr["id_chat"];
        $id_msg = $arr["id_msg"];
        
        // $request = $this->saver->post($url,  ['json'=>$myBody]);
        #Logger Request - LEMBRAR DE IMPLANTAR MONGO!!
        $log =  AtenasLog::create([
            'id_chat' => $id_chat,
            'id_msg' => $id_msg,
            'req' => json_encode(['json'=>$myBody]),
            'res' => json_encode($response),
            'status' => 200,#(int)$request->getStatusCode()
        ]);
        // dd($response);

        // $response = json_decode($request->getBody(), true);
        //dd($response);
    
        return $response;
    }
    public function refletir_old($arr){
        #$url = "http://10.0.0.103:8080/get_class";
        $url = "http://localhost:8080/get_class";
        #$url = "http://162.241.75.145:8080/get_class";
        //dd($arr);
        $myBody = [
            "msg"=> $arr["msg"]->msg,
            "operacao"=> $arr["operacao"],
            "fase"=> $arr["fase"],
            "to_save"=>"0"
        ];
        $id_chat = $arr["id_chat"];
        $id_msg = $arr["id_msg"];
        $request = $this->saver->post($url,  ['json'=>$myBody]);
        #Logger Request - LEMBRAR DE IMPLANTAR MONGO!!
        $log =  AtenasLog::create([
            'id_chat' => $id_chat,
            'id_msg' => $id_msg,
            'req' => json_encode(['json'=>$myBody]),
            'res' => $request->getBody(),
            'status' => (int)$request->getStatusCode()
        ]);

        $response = json_decode($request->getBody(), true);
        //dd($response);
    
        return $response;
    }

    public function intencaoGetInt(string $intencao){
        $intencoes = Intencoes::where('label',$intencao)->get();
        if($intencoes->count()>0){
            return $intencoes->first()->id;
        }else{
            return 1;
        }
    }



    public function responderIntencao($chat,$intencao_cliente,$msgCliente,$autoPulo=false,$reason=null,$saudacao=null,$autoRotaAlternativa=null,$params=null,$extras=null){
        //dd($reason);
        return ArvoreRespostaIntencao::processaFaseChat($chat,$intencao_cliente,$msgCliente,$autoPulo,$reason,$saudacao,$autoRotaAlternativa,$params,$extras);
    }
}
