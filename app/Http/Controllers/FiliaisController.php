<?php

namespace App\Http\Controllers;

use App\Http\Resources\FiliaisResource;
use Illuminate\Http\Request;
use App\NGas\NGasFiliais as Mod;
use App\NGas\NGasFiliais;
use Illuminate\Support\Facades\DB;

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

  public function getFiliais()
  {
    try {
      $filiais = NGasFiliais::select(['id', 'razao_social'])
        ->whereRaw("UPPER(razao_social) not like '%INATIVO%'")
        ->orderBy('razao_social', 'asc')
        ->get();

      return response()->json([
        'error' => false,
        'results' => FiliaisResource::collection($filiais)
      ]);
    } catch (\Exception $ex) {
      return response()->json([
        'error' => true,
        'msg' => $ex->getMessage()
      ], 500);
    }
  }
}
