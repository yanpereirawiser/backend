<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Intencoes extends Model
{
    /**
     * The connection name for the model.
     *
     * @var string
     */
    // protected $connection = 'argon';
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'labels_base_aprendizado';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'label',
        'is_generico'
    ];
}
