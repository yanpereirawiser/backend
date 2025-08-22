<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NotaDeDebito extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notas_debito';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
      'id_lote',
      'centro_nome',
      'endereco',
      'municipio',
      'cnpj',
      'cep',
      'insc_estadual',
      'quantidade',
      'valor_unitario',
      'valor_total',
      'valor_extenso',
      'justificativa'
    ];

    public function lote(){
      return $this->hasOne('App\NGas\NGasLotes','id','id_lote');
    }

}
