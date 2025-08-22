<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\ReciboFornecedorSocial as Mod;


class RecibosFornecedorSocialController extends Controller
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
