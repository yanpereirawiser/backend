<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TituloFuncionario extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'titulos_funcionarios';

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
      'id_fornecedor',
      'id_recibo_fornecedor'
    ];

    public function fornecedor(){
      return $this->hasOne('App\NGas\NGasFornecedores','id','id_fornecedor');
    }
    public function recibo(){
      return $this->hasOne('App\ReciboFornecedorFuncionario','id','id_recibo_fornecedor');
    }
    public function vale(){
      return $this->hasOne('App\NGas\NGasValeGasFase2','id','id_valegas');
    }
    public function lote(){
      return $this->hasOne('App\NGas\NGasLotes','id','id_lote');

    }
}
