<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use  App\NGas\NGasLotes as Mod;


class NgLoteController extends Controller
{
  use
    TraitController;

  protected $model;
  protected $relationships = [
    'status',
    // 'historicoStatus',
    'empresa',
    'filial',
    'tipoVale'
  ];
  public function __construct(Mod $model)
  {
    $this->model = $model;
  }

  public function filterLote(Request $request)
  {
    $columnsFilter = $request->columns_search;

    isset($request->all()['limit']) ? $limit = $request->all()['limit']  : $limit = 15;
    isset($request->all()['order']) ? $order = $request->all()['order']  : $order = null;
    if ($order !== null) {
      $order = explode(',', $order);
    }
    isset($order[0]) ? $order[0] = $order[0] : $order[0] = $this->model->getKeyName() ?? 'id';
    isset($order[1]) ? $order[1] = $order[1] : $order[1] = 'asc';
    isset($request->all()['where']) ? $where = $request->all()['where'] : $where = [];

    isset($request->all()['like']) ? $like = $request->all()['like'] : $like = null;
    if ($like) {
      $like = explode(',', $like);
      $like[1] = '%' . $like[1] . '%';
    }


    $result = $this->model->orderBy($order[0], $order[1])
      ->where($where)
      ->with($this->relationships())
      ->where(function ($query) use ($like, $columnsFilter) {
        if ($like) {
          foreach ($columnsFilter as $column) {
            if (strpos($column, '.') !== false) {
              // relacionamento
              [$relation, $field] = explode('.', $column);
              $query->orWhereHas($relation, function ($q) use ($field, $like) {
                $q->where($field, 'like', $like[1]);
              });
            } else {
              // coluna normal
              $query->orWhere($column, 'like', $like[1]);
            }
          }
        }
      })
      ->paginate($limit);

    $data = array(
      'status'    => 200,
      'data'      => $result,
      'message'   => 'success',
      'error'     => '',
      'recordsTotal' => (int) $result->total(),
      'recordsFiltered' => (int) $result->total(),
    );

    return response()->json($data);
  }
}
