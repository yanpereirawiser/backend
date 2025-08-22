<?php

namespace App\NGas;

use App\ReciboFornecedor;
use App\ReciboFornecedorFuncionario;
use App\ReciboFornecedorSocial;
use App\TituloSocial;
use Illuminate\Database\Eloquent\Model;

class NGasValeGasFase2 extends Model
{
  protected $table = 'ngas_valegas_fase2';

  protected $fillable = [
    'id',
    'cod_seq',
    'cod_ret_grafica',
    'senha_aleatoria',
    'data_validade',
    'is_disponivel',
    'id_lote',
    'recibo',
    'data_consumo',
    'data_pagamento',
    'id_log_pagamento',
    'id_fornecedor_recibo',
    'id_recibo_credito_pagamento',
    'data_fornecedor_recibo',
    'id_coligada',
  ];
  public function lote()
  {
    return $this->hasOne('App\NGas\NGasLotes', 'id', 'id_lote');
  }
  public function fornecedor()
  {
    return $this->hasOne('App\NGas\NGasFornecedores', 'id', 'id_fornecedor_consumo');
  }
  public function fornecedorRecibo()
  {
    return $this->hasOne('App\NGas\NGasFornecedores', 'id', 'id_fornecedor_recibo');
  }
  public function recibo()
  {
    switch($this->lote->id_tipo_vale){
      case 1:
        $recibo = ReciboFornecedor::where('validados', 'like', '%' . $this->senha_aleatoria . '%')
        ->get();
        if (!empty($recibo->first())) {
          return $recibo;
        } else {
          return null;
        }
      case 2:
        $tit = TituloSocial::where('senha_aleatoria', $this->senha_aleatoria )
        ->where('id_lote', $this->id_lote)
        ->first();
        \Log::debug('Recibo encontrado: ', [$tit,$this->id_lote]);

        $recibo = $tit->recibo ?? null;

        if (!empty($recibo)) {
          return $recibo;
        } else {
          return null;
        }
      case 4:
        $recibo = ReciboFornecedorFuncionario::where('validados', 'like', '%' . $this->senha_aleatoria . '%')
        ->get();
        if (!empty($recibo->first())) {
          return $recibo->first();
        } else {
          return null;
        }
        break;
      default:
        return null;
    }
  }
  public function reciboFuncionarios(){
    return $this->hasOne("App\ReciboFornecedorFuncionario",'id','id_recibo_credito_pagamento');
  }

}
