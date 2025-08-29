<?php

namespace App\Http\Controllers;

use  App\ReciboFornecedorFuncionario as Mod;


class RecibosFornecedorFuncionariosController extends Controller
{
  use
  TraitController;

  protected $model;
  protected $relationships = [
    'fornecedor',
    'filial'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }
}
