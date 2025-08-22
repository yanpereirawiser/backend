<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class LoteLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'lote_logs';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
      'id_lote',
      'id_user',
      'status_anterior',
      'novo_status',
    ];
}
