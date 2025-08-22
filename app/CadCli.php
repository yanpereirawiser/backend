<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CadCli extends Model
{
    protected $table = 'cad_cli';
    protected $fillable = [ 
        'id',
        'key',
        'nome_cli',
        'valor_mensalidade',
        'script',
        'venc_cli',
        'created_at',
        'updated_at'
    ];
}
