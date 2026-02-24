<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;

class NotaDebitoFuncionarios extends Model implements AuditableContract
{
    use Auditable;
    protected $table = 'nota_debito_funcionarios';

   protected $fillable = [
    'id_nota_fechamento',
    'data_inclusao_fechamento',
    'fechamento_disponivel',
    'mes_ref',
    'valor_gerado',
    'valor_custo',
    'valor_recibos',
    'qtd_recibos',
    'num_nota_mes',
    'is_fechamento',
    'recibos',
    'notas',
    'id_user',
    'id_coligada',
   ];

   public function empresa()
   {
     return $this->hasOne('App\NGas\NGasEmpresas', 'id', 'id_coligada');
   }

}
