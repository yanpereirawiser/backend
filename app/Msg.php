<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Msg extends Model
{
    // protected $connection = 'argon';
    protected $table = 'msg';
    protected $fillable = [
        'id_chat',
        'msg',
        'fromClient',
        'nome_perfil',
        'data_msg'
    ];

    public function chat(){
        return $this->hasOne('App\Chat','id','id_chat');
    }
}
