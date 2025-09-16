<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class NGasNotasSociais extends Model
{
    protected $table = "notas_sociais";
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
      'justificativa',
      'documento_faturamento'
    ];

    public function lote(){
      return $this->hasOne('App\NGas\NGasLotes','id','id_lote');
    }
    public function titulos(){
      return $this->hasMany('App\TituloSocial','id_lote','id');
    }
    public function nfGov(){
      return $this->hasMany('App\NGasNFGov','id','id_nota_social');
    }
}
