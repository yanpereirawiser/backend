<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CalendarioExcecoesUser extends Model
{
      /**
     * The connection name for the model.
     *
     * @var string
     */
    protected $connection = 'argon';
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'calendario_excecoes_user';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'data_nao_atendimento',
        'is_data_recorrente_mes',
        'is_data_recorrente_ano',
        'id_user'
    ];

    public function user(){
        return $this->belongsTo('App\User');
    }
}
