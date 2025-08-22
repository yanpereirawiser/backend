<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NotaDeCredito extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notas_credito';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
      'id_lote',
      'observacao',
      'qtd_validados',
      'qtd_invalidos',
      'valor_gerado',
      'id_coligada',
      'id_user',
      'nota_fiscal',
      'is_pago',
      'data_pagamento',
      'id_user_pagamento',
    ];
}
