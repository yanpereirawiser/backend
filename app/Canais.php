<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Canais extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'canais';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */

    protected $appends = ['text','label','value'];
    public function getTextAttribute()
    {
        return $this->nome;
    }
    public function getLabelAttribute()
    {
        return $this->nome;
    }
    public function getValueAttribute()
    {
        return $this->id;
    }

    protected $fillable = [
        'nome',
        'icon',
        'ativo',
    ];
}
