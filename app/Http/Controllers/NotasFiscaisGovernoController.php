<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\NGasNFGov as Mod;


class NotasFiscaisGovernoController extends Controller
{
  use
  TraitController;

  protected $model;
  protected $relationships = [
    'pagamentos'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
