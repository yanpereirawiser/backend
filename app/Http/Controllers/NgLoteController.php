<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\NGas\NGasLotes as Mod;


class NgLoteController extends Controller
{
  use
    TraitController;

  protected $model;
  protected $relationships = [
    'status',
    // 'historicoStatus',
    'empresa',
    'filial',
    'tipoVale'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
