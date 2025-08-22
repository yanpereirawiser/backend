<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\NGas\NGasNotasSociais as Mod;


class NotasSociaisController extends Controller
{
  use
  TraitController;

  protected $model;
  protected $relationships = [
    'lote'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
