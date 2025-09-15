<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class NGasFornecedores extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nome',
        'cpf_cnpj',
        'cep',
        'endereco',
        'id_filial',
        'id_ebs',
        'cidade'
    ];
    public function filial(){
        return $this->hasOne('App\NGas\NGasFiliais','id','id_filial');
      }
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ngas_fornecedores';

}
