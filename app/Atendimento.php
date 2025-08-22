<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Atendimento extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'data_hora',
        'id_cliente',
        'duracao',
        'id_servico',
        'id_chat',
        'id_forma_pagamento'
    ];
}
