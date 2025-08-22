<?php

namespace App\WSR;

use Illuminate\Database\Eloquent\Model;

class ChatSituacoes extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'chat_situacoes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id_chat',
        'id_situacao',
        'id_situacao_anterior',
        'id_user',
        'is_atendimento'
    ];
}
