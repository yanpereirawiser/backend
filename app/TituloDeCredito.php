<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TituloDeCredito extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'titulos_credito';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
      'senha_aleatoria',
      'id_lote',
      'id_valegas',
      'valor',
      'id_user',
      'id_coligada',
      'id_fornecedor',
      'id_recibo_fornecedor'
    ];
    public function lote(){
      return $this->hasOne('App\NGas\NGasLotes','id','id_lote');
    }
    public function fornecedor(){
      return $this->hasOne('App\NGas\NGasFornecedores','id','id_fornecedor');
    }
    public function recibo(){
      return $this->hasOne('App\ReciboFornecedor','id','id_recibo_fornecedor');
    }
}

