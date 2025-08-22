<?php

namespace App\WSR;

use Illuminate\Database\Eloquent\Model;

class Receiver extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'pivot',
        'id_cliente',
        'id_canal',
        'is_bot',
        'url_bot',
        'ativo',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'receiver';

}
