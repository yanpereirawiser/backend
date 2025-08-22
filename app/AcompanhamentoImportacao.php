<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AcompanhamentoImportacao extends Model
{
        /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'acompanhamento_importacoes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
      'arquivo',
      'status',
      'total_linhas',
      'percentual',
      'start',
      'end'
    ];
}
