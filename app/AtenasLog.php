<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AtenasLog extends Model
{
    #Logger Request - LEMBRAR DE IMPLANTAR MONGO!!
    // protected $connection = 'chat';
    protected $table = 'log_atenas';
    protected $fillable = [
        'id_chat',
        'id_msg',
        'req',
        'res',
        'status'
    ];
}
