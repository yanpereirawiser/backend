<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class NGasValeGas extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ngas_valegas';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'cod_seq',
        'senha_aleatoria',
        'data_validade',
        'is_disponivel',
        'data_consumo',
        'id_fornecedor_consumo',
    ];
}
