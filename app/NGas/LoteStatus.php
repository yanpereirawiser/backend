<?php

namespace App\NGas;

use Illuminate\Database\Eloquent\Model;

class LoteStatus extends Model
{
  /**
   * The table associated with the model.
   *
   * @var string
   */
  protected $table = 'ngas_status_lote';
  /**
   * The attributes that are mass assignable.
   *
   * @var array
   */
  protected $fillable = [
    'titulo',
    'descricao',
    'is_endpoint',
    'bloqueio_editar',
    'bloqueio_total',
  ];
}
