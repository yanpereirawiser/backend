<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\ImportacaoValores as Mod;


class CargaValoresController extends Controller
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
