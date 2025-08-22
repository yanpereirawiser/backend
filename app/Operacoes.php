<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Operacoes extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'operacoes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'descricao',
        'contato_unico'
    ];

    public function getMensagensPendentes()
    {
        $msgs = DB::select("SELECT 
                            m.id AS id_msg ,sync AS enviado,contato_unico AS contato_operacao, m.msg AS texto,c.contato AS contato_cliente
                            FROM msg m
                            INNER JOIN chat c ON m.id_chat = c.id
                            INNER JOIN operacoes o ON c.id_operacao = o.id
                            WHERE m.sync = 0
                            AND o.contato_unico = '$this->contato_unico'
                            AND m.fromClient = 0
                            AND c.plataforma = 1");
        $msgs = array_map(function ($value) {
            return (array) $value;
        }, $msgs);
        // dd($msgs);
        return $msgs;
    }
}
