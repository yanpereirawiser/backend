<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\TituloSocial as Mod;


class TitulosSociaisController extends Controller
{
  use
  TraitController;

  protected $model;
  protected $relationships = [
    'fornecedor',
    'recibo',
    'lote',
    'vale'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }

}
