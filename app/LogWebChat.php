<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LogWebChat extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id_chat',
        'nome_cliente',
        'email',
        'telefone',
        'contato',
        'receiver'
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'log_web_chat';
}
