<?php

namespace App;

use App\NGas\NGasLotes;
use App\NGas\NGasValeGasFase2;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;

class ReciboFornecedorFuncionario extends Model implements AuditableContract
{

    use Auditable;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'recibo_fornecedor_funcionarios';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
      'valor_gerado',
      'id_fornecedor',
      'id_filial',
      'qtd_validados',
      'validados',
      'qtd_invalidos',
      'id_nota_debito_funcionario',
      'mes_ref_nota_debito',
      'data_vinculo_nota_debito',
      'invalidos',
      'is_pago',
      'data_pagamento',
      'ebs_valido',
      'id_user_ebs',
      'obs_ebs',
      'data_validacao_ebs',
      'nf',
      'id',
      'id_coligada',
      'id_importacao_valores',
      'documento_faturamento',
      'numero_ordem'
    ];
    public function filial(){
      return $this->hasOne('App\NGas\NGasFiliais','id','id_filial');
    }

    public function fornecedor(){
        return $this->hasOne('App\NGas\NGasFornecedores', 'id','id_fornecedor');
    }
    public function coligada(){
      return $this->hasOne('App\NGas\NGasEmpresas','id','id_coligada');
    }

    public function titulos(){
      return $this->hasMany("App\TituloFuncionario", 'id_recibo_fornecedor', 'id');
    }

    public function lotes(){
      $validados = $this->validados;
      $bls = NGasValeGasFase2::select('id_lote',DB::raw('count(id) as qtdVales'))
      ->where('id_recibo_credito_pagamento',$this->id)
      ->whereIn('id_lote',NGasLotes::where('id_tipo_vale',4)->select('id')->get())
      ->groupBy('id_lote')->get();
      // dd($bls);
      return $bls;
    }
    public function valoresImportacaoRecibo(){
    return $this->hasOne("App\ImportacaoValores", 'id', 'id_importacao_valores');
    }
    public function lotesPagos(){
      $validados = $this->validados;
      $bls = NGasValeGasFase2::whereIn('senha_aleatoria',explode(",",$validados))
      ->whereNotNull('id_recibo_credito_pagamento')
      ->select('id_lote','id_recibo_credito_pagamento',DB::raw('count(id) as qtdVales'))
      ->whereIn('id_lote',NGasLotes::where('id_tipo_vale',4)->select('id')->get())
      ->groupBy(['id_lote','id_recibo_credito_pagamento'])->get();
     return $bls;
    }
}
