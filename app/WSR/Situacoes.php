<?php

namespace App\WSR;

use Illuminate\Database\Eloquent\Model;

class Situacoes extends Model
{

    protected $value = "";
    protected $text = "";
    public function __construct(){
        $this->text = $this->situacao;
        $this->value = $this->id;
    }


    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'situacoes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'situacao',
        'ativo',
        'value'
    ];
    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['text','value','label'];
    protected $attributes = [
        'text' => '',
        'value' => ''
    ];

    public function getTextAttribute()
    {
        return $this->situacao;
    }
    public function getLabelAttribute()
    {
        return $this->situacao;
    }
    public function getValueAttribute()
    {
        return $this->id;
    }
}
