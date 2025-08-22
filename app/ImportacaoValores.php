<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ImportacaoValores extends Model
{
    protected $table = 'importacao_valores';
    /**
     * The attributes that are mass assignable.
     *
    * @var array
     */
    protected $fillable = [
        'mes_ano',
        'data_inicial',
        'empresa',
        'filial',
        'uf',
        'municipio',
        'cnpj_cliente',
        'revendedor',
        'endereco',
        'id_carga',
        'preco_venda',
        'custo',
        'taxa_entrega',
        'codigo_ebs',
        'id_filial',
        'codigo_filial',
    ];

    public function carga(){
        return $this->hasOne('App\ImportacaoCarga','id','id_carga');
    }
}
