<?php

namespace App\WSR;

use App\Canais;
use App\Statuses;
use App\WSR\FasesBot;
use App\WSR\Situacoes;
use App\MsgFaseCliente;
use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    protected $table = 'chat';
    protected $fillable = [
        'contato',
        'plataforma',
        'tentativa_fase',
        'id_cliente',
        'id_situacao',
        'qtd_msg_nao_lidas',
        'data_ultima_interacao',
        'ultima_interacao_from_cliente',
        'id_atendente',
        'is_operador',
        'id_servico',
        'id_canal',
        'unique_chat',
        'dataConsulta',
        'telefone',
        'nome',
        'cpf_cnpj',
        'fase_bot',
        'status',
        'counter'
    ];
    
     
    public function msgs()
    {
        return $this->hasMany('App\WSR\Msg', 'id_chat', 'id');
    }

    public function lastFaseCliente(){
        $id_chat = $this->id;
        $fase_cli = MsgFaseCliente::where(['id_cliente'=>$id_chat])->get()->last();
        $fase = FasesBot::find($fase_cli->id_fase_bot);
        $data = [
            'last_fase' =>$fase->id,
            'last_sucessor' => $fase->id_sucessor,
            'last_predecessor' => $fase->id_predecessor,
        ];
        return $data;
    }

    public function faseBot()
    {
        return $this->hasOne('App\FasesBot', 'id', 'fase_bot');
    }

    public function icon(){
        return $this->hasOne('App\Canais','id','plataforma');
    }

    public function saveMsg($msg, $fromBot = false, $nome_perfil = 'bot')
    {
        return Msg::create([
            'id_chat' => $this->id,
            'msg' => $msg,
            'fromClient' => (int) $fromBot,
            'nome_perfil' => $nome_perfil
        ]);
    }

    public function servico()
    {
        return $this->hasOne('App\Servicos', 'id', 'id_servico');
    }

    public function cliente()
    {
        return $this->hasOne('App\Cliente', 'id', 'id_cliente');
    }
    public function canal(){
        return $this->hasOne('App\Canais','id','plataforma');
    }

    public function atendente(){
        return $this->hasOne('App\Operador','id','id_atendente');
    }
    public function stt(){
        return $this->hasOne('App\Statuses','id','status');
    }
    public function situacao(){
        return $this->hasOne('App\WSR\Situacoes','id','id_situacao');
    }
    protected $with = ['icon','atendente','stt','canal','situacao','cliente'];

}
