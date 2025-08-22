<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CalendarioUser extends Model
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
    protected $table = 'calendario_user';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'data_atendimento',
        'is_data_recorrente_mes',
        'hora_inicio',
        'hora_fim',
        'id_user'
    ];

    public function user(){
        return $this->belongsTo('App\User');
    }
}
