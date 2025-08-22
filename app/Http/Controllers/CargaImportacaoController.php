<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\ImportacaoCarga as Mod;


class CargaImportacaoController extends Controller
{
    use
    TraitController;

    protected $model;
    protected $relationships = [
        // 'valores'
    ];
    public function __construct(Mod $model)
    {
      $this->model = $model;
    }
}
