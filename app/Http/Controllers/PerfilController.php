<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\Perfil as Mod;


class PerfilController extends Controller
{
  use
    TraitController;

  protected $model;
  protected $relationships = [
    'permissoes'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
