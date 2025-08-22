<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\NGas\NGasFiliais as Mod;

class FiliaisController extends Controller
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
