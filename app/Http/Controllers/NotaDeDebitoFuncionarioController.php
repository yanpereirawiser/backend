<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\NotaDebitoFuncionarios as Mod;


class NotaDeDebitoFuncionarioController extends Controller
{
  use
  TraitController;

  protected $model;
  protected $relationships = [
    'empresa'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
