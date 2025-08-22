<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AgendaMarcacoes extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
                            'id_cliente',
                            'id_servico',
                            'valor_servico',
                            'valor_desconto',
                            'cupom',
                            'data_hora_conclusao_atendimento',
                            'data_servico',
                            'nota'
                        ];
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
    protected $table = 'agenda_marcacoes';
}
