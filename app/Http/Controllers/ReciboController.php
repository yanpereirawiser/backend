<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\ReciboFornecedor as Mod;

class ReciboController extends Controller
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
