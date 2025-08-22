<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NGasPagamentoNFGov extends Model
{
    protected $table = "pagamento_nfgov";
    protected $fillable = [
      'id_nfgov',
      'valor_pago',
      'observacao',
      'a_1',
    ];

    public function nf(){
      return $this->hasOne('App\NGasNFGov','id','id_nfgov');
    }


}
