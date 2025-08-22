<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class NGasFiliais extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'filiais';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'razao_social',
        'endereco',
        'complemento',
        'bairro',
        'cep',
        'cidade',
        'estado',
        'telefone',
        'email',
        'cnpj',
    ];
}
