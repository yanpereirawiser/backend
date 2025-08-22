<?php

namespace App;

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
        'id_cad_cli',
        'id_responsavel',
        'is_endpoint',
        'id_happyday',
        'intent_to',
        'intent_val',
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
