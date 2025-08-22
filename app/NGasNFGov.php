<?php

namespace App;


use Illuminate\Database\Eloquent\Model;

class NGasNFGov extends Model
{
    protected $table = "notas_fiscais_governo_vale_social";
    protected $fillable = [
      'id_nota_social',
      'numero',
      'data_emissao',
      'valor',
      'nota_paga',
      'data_pagamento',
      'id_user_criacao',
      'id_user_pagamento',
    ];
    public function lote(){
      return $this->belongsTo('App\Ngas\NGasLotes','id_nota_social');
    }
    public function pagamentos(){
      return $this->hasMany('App\NGasPagamentoNFGov','id','id_nfgov');
    }
}
