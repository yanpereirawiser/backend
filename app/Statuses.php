<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Statuses extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'statuses';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'descricao'
    ];
    protected $appends = ['text','value','label'];
    protected $attributes = [
        'text' => '',
        'value' => ''
    ];

    public function getTextAttribute()
    {
        return $this->descricao;
    }
    public function getLabelAttribute()
    {
        return $this->descricao;
    }
    public function getValueAttribute()
    {
        return $this->id;
    }
}
