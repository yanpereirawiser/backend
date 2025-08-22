<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PerfilModuloPermissao extends Model
{
  /**
   * The table associated with the model.
   *
   * @var string
   */
  protected $table = 'perfil_modulo_permissao';

  /**
   * The attributes that are mass assignable.
   *
   * @var array
   */
  protected $fillable = [
    'id_modulo',
    'id_perfil',
    'pode_criar',
    'pode_ler',
    'pode_atualizar',
    'pode_deletar'
  ];
}
