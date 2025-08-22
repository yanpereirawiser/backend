<?php

namespace App\WSR;

use Illuminate\Database\Eloquent\Model;

class Msg extends Model
{

    protected $table = 'msg';
    protected $fillable = [
        'id_chat',
        'msg',
        'sync',
        'is_anexo',
        'anexo_type',
        'fromClient',
        'nome_perfil',
        'data_msg'
    ];

    public function chat()
    {
        return $this->belongsTo('App\WSR\Chat');
    }

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = ['created_at', 'updated_at', 'data_msg'];
}
