<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Perfil extends Model
{
  /**
   * The table associated with the model.
   *
   * @var string
   */
  protected $table = 'perfis';

  /**
   * The attributes that are mass assignable.
   *
   * @var array
   */
  protected $fillable = [
    'descricao',
    'id_grupo_sso'
  ];

  public function permissoes(){
    return $this->hasMany('App\PerfilModuloPermissao','id_perfil','id');
  }
}
