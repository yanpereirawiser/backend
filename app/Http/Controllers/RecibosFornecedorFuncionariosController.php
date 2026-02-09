<?php

namespace App\Http\Controllers;

use App\LogsRecibo;
use  App\ReciboFornecedorFuncionario as Mod;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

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

  public function destroy($id)
  {

    try {
      if (auth()->user()->perfil->descricao != 'ADMIN') {
        throw new AuthorizationException();
      }

      DB::transaction(function () use ($id) {

        DB::statement("
        UPDATE ngas_valegas_fase2 v
        INNER JOIN ngas_lotes l ON v.id_lote = l.id
        SET
            v.id_recibo_credito_pagamento = NULL,
            v.id_fornecedor_recibo = NULL,
            v.data_fornecedor_recibo = NULL
        WHERE l.id_tipo_vale = 4
          AND v.id_recibo_credito_pagamento = ?
      ", [$id]);

        DB::table('titulos_funcionarios')
          ->where('id_recibo_fornecedor', $id)
          ->delete();

        Mod::find($id)->delete();
      });

      return response()->json([
        'success' => true,
        'message' => 'Recibo excluído com sucesso'
      ], 200);
    } catch (AuthorizationException $authEx) {
      return response()->json([
        'success' => false,
        'message' => 'Você não tem permissão para executar esta ação.'
      ], 403);
    } catch (\Throwable $e) {

      return response()->json([
        'success' => false,
        'message' => 'Erro ao excluir recibo',
        'error'   => $e->getMessage()
      ], 500);
    }
  }

  public function getAnos()
  {
    $anos = DB::table('recibo_fornecedor_funcionarios')
    ->select(
        DB::raw('YEAR(created_at) AS ano')
      )
    ->groupBy(DB::raw('YEAR(created_at)'))
    ->pluck('ano');

    return response()->json($anos);
  }
}
