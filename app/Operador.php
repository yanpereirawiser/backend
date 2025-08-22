<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Operador extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nome',
        'sobrenome',
        'dt_nasc',
        'cpf',
        'telefone',
        'ativo',
        'status',
        'imagem_perfil',
        'isGestor',
        'data_ultimo_login',
        'data_ultima_atividade',
        'horario_atendimento_inicio',
        'horario_atendimento_fim',
        'operador_role',
        'email',
        'login',
        'pass'
    ];
    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = ['pass'];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['text','value','label'];
    public function getTextAttribute()
    {
        return $this->login." - ".$this->cpf;
    }
    public function getLabelAttribute()
    {
        return $this->login." - ".$this->cpf;
    }
    public function getValueAttribute()
    {
        return $this->id;
    }

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'operadores';
}
