<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class NGasLogs extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ngas_log_valegas';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id_chat',
        'id_valegas',
        'id_fornecedor',
    ];
}
