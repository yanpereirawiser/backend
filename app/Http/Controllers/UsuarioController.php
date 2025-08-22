<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\User as Mod;

class UsuarioController extends Controller
{
  use
    TraitController;

  protected $model;
  protected $relationships = [];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
