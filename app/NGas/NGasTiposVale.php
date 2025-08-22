<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class NGasTiposVale extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tipo_vale';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'nome'
    ];
}
