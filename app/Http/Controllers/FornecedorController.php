<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\NGas\NGasFornecedores as Mod;


class FornecedorController extends Controller
{
  use
    TraitController;

  protected $model;
  protected $relationships = [
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
