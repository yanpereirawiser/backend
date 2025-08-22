<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class NGasEmpresas extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ngas_empresas';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nome',
        'razao_social',
        'endereco',
        'ebs',
        'municipio',
        'estado',
        'cep',
        'inscricao_estadual',
        'cpf_cnpj',
        'telefone',
        'tipo_baixa'
    ];
}
