<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    // protected $connection = 'argon';
    protected $table = 'chat';
    protected $fillable = [
        'contato',
        'contrato',
        'cod_acordo',
        'data_pagamento',
        'data_parcelamento',
        'cod_opcoes_pag',
        'url_boleto',
        'plataforma',
        'tentativa_fase',
        'id_cliente',
        'id_servico',
        'dataConsulta',
        'nome',
        'cpf_cnpj',
        'fase_bot',
        'unique_chat',
        'falou_apos_encerramento',
        'status',
        'email',
        'ultimo_anexo',
        'isSatisfeitoAtendimento',
        'isSatisfeitoInfs',
    ];

    public function msgs(){
        return $this->hasMany('App\Msg','id_chat','id');
    }

    public function faseBot(){
        return $this->hasOne('App\FasesBot','id','fase_bot');
    }

    public function saveMsg($msg,$fromBot=false,$nome_perfil='bot'){
        return Msg::create([
            'id_chat'=>$this->id,
            'msg'=>$msg,
            'fromClient'=>(int)$fromBot,
            'nome_perfil'=>$nome_perfil
        ]);
    }

    public function servico(){
        return $this->hasOne('App\Servicos','id','id_servico');
    }

    public function cliente(){
        return $this->hasOne('App\Cliente','id','id_cliente');
    }

}
