<?php

namespace App\WSR;

use Illuminate\Database\Eloquent\Model;

class FasesBot extends Model
{
    // protected $connection = 'argon';
    protected $table = 'fases_bot';
    protected $fillable = [
        'nome',
        'descricao',
        'ordem',
        'reflete',
        'id_operacao',
        'id_responsavel',
        'is_endpoint',
        'id_happyday',
        'id_rota_alternativa',
        'id_predecessor',
        'idle_status',
        'max_tentativas'
    ];

    public function happyday(){
        return $this->find($this->id_happyday);
    }
    public function alternativa(){
        return $this->find($this->id_rota_alternativa);
    }


}
