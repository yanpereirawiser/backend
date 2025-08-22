<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CodigosDisponiveis extends Model
{
  /**
   * The table associated with the model.
   *
   * @var string
   */
  protected $table = 'codigos_disponiveis';

  /**
   * The attributes that are mass assignable.
   *
   * @var array
   */
  protected $fillable = [
    'senha_aleatoria'
  ];

  public $timestamps = false;
}
