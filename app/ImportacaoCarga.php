<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ImportacaoCarga extends Model
{
    protected $table = 'importacao_cargas';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mes_ano',
        'status'
    ];

    public function valores(){
        return $this->hasMany('App\ImportacaoValores','id_carga','id');
    }
}
