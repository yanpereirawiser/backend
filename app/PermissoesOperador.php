<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PermissoesOperador extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id_operador',
        'id_cliente',
        'id_canal'
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'permissoes_operador';
}
