<?php

namespace App\Http\Controllers;

use App\LogsRecibo;
use App\ReciboFornecedor;
use App\ReciboFornecedorFuncionario;
use Illuminate\Http\Request;
use  App\ReciboFornecedorSocial as Mod;
use App\ReciboFornecedorSocial;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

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

  public function update($id, Request $request)
  {
    $request->validate([
      'nf' => 'required|string|max:255',
      'tipo' => 'required|string|in:funcionario,social,coligado',
    ], [
      'nf.required' => 'O campo NF é obrigatório.',
      'nf.string' => 'O campo NF deve ser uma string.',
      'nf.max' => 'O campo NF deve ter no máximo 255 caracteres.',
      'tipo.required' => 'O campo tipo é obrigatório.',
      'tipo.string' => 'O campo tipo deve ser uma string.',
      'tipo.in' => 'O campo tipo deve ser um dos seguintes valores: funcionario, social, coligado.',
    ]);
    try {

      $tipo = $request->tipo;
      $notaFiscal = null;
      $titulos = null;
      $vales = null;

      $notaFiscal = ReciboFornecedorSocial::find($id);
      $this->authorize('update', $notaFiscal);
      if (!$notaFiscal) {
        return response()->json(['error' => 'Nota Fiscal não encontrada'], 404);
      }

      $titulos = $notaFiscal->titulos();
      $vales = $notaFiscal->vales();

      if (isset($request->id_fornecedor)) {
        if ($titulos && $vales) {
          $titulos->update(['id_fornecedor' => $request->id_fornecedor]);
          $vales->update(['id_fornecedor_recibo' => $request->id_fornecedor]);

          if ($request->id_fornecedor != $notaFiscal->id_fornecedor) {
            LogsRecibo::criarLog(
              $tipo,
              $notaFiscal->id,
              'id_fornecedor',
              $notaFiscal->id_fornecedor ?? 0,
              $request->id_fornecedor
            );
          }

          if ($request->id_filial != $notaFiscal->id_filial) {
            LogsRecibo::criarLog(
              $tipo,
              $notaFiscal->id,
              'id_filial',
              $notaFiscal->id_filial ?? 0,
              $request->id_filial
            );
          }
        }
      }

      if ($request->nf != $notaFiscal->nf) {
        LogsRecibo::criarLog(
          $tipo,
          $notaFiscal->id,
          'nf',
          $notaFiscal->nf,
          $request->nf
        );
      }

      // Atualizar a nota fiscal
      $notaFiscal->update($request->all());


      return response()->json($notaFiscal);
    } catch (AuthorizationException $authEx) {
      return response()->json([
        'success' => false,
        'message' => 'Você não tem permissão para executar esta ação.'
      ], 403);
    } catch (\Exception $ex) {
      return response()->json([
        'error' => 'Erro ao atualizar nota fiscal',
        'message' => $ex->getMessage()
      ], 500);
    }
  }

  public function destroy($id)
  {
    try {
      $recibo = ReciboFornecedorSocial::find($id);
      $this->authorize('delete', $recibo);

      DB::transaction(function () use ($id) {

        LogsRecibo::criarLog(
          'social',
          $id,
          'delete',
          'delete',
          'delete'
        );

        //Liberar os vales
        DB::statement("
                UPDATE ngas_valegas_fase2 v
                INNER JOIN ngas_lotes l ON v.id_lote = l.id
                SET
                    v.id_recibo_credito_pagamento = NULL,
                    v.id_fornecedor_recibo = NULL,
                    v.data_fornecedor_recibo = NULL
                WHERE l.id_tipo_vale = 2
                  AND v.id_recibo_credito_pagamento = ?
            ", [$id]);

        // Excluir títulos
        DB::table('titulos_sociais')
          ->where('id_recibo_fornecedor', $id)
          ->delete();

        //  Excluir recibo
        DB::table('recibo_fornecedor_social')
          ->where('id', $id)
          ->delete();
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
}
