<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class MsgFaseCliente extends Model
{
    /**
     * The connection name for the model.
     *
     * @var string
     */
    // protected $connection = 'chat';
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'interacao_cliente_fase';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id_cliente',
        'id_fase_bot',
        'tentativa_fase',
        'resposta',
        'data_resposta',
        'ack',
        'id_msg_whatsapp',
        'enviada',
        'mensagem_cliente',
        'id_intencao'
    ];
}
