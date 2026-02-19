<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
  /**
   * Retorna os lotes de vales funcionários (tipo 4)
   * Filtra por mês e ano
   *
   * @param Request $request
   * @return \Illuminate\Http\JsonResponse
   */
  public function getLotesFuncionarios(Request $request)
  {
    try {
      $mes = $request->input('mes', date('m'));
      $ano = $request->input('ano', date('Y'));

      $lotes = DB::table('ngas_lotes')
        ->select('id', 'nome_lote', 'total_importados')
        ->whereMonth('created_at', $mes)
        ->whereYear('created_at', $ano)
        ->where('id_tipo_vale', 4)
        ->orderBy('total_importados', 'DESC')
        ->get();

      return response()->json($lotes);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Erro ao recuperar lotes: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Retorna os lotes de vales sociais (tipo 2)
   * Filtra por mês e ano
   *
   * @param Request $request
   * @return \Illuminate\Http\JsonResponse
   */
  public function getLotesSocial(Request $request)
  {
    try {
      $mes = $request->input('mes', date('m'));
      $ano = $request->input('ano', date('Y'));
      $lotes = DB::table('ngas_lotes')
        ->select('id', 'nome_lote', 'total_importados')
        ->whereMonth('created_at', $mes)
        ->whereYear('created_at', $ano)
        ->where('id_tipo_vale', 2)
        ->orderBy('total_importados', 'DESC')
        ->get();

      return response()->json($lotes);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Erro ao recuperar lotes: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Retorna estatísticas gerais do dashboard
   *
   * @param Request $request
   * @return \Illuminate\Http\JsonResponse
   */
  public function getEstatisticas(Request $request)
  {
    try {
      $mes = $request->input('mes', date('m'));
      $ano = $request->input('ano', date('Y'));

      // Total de lotes
      $totalLotes = DB::table('ngas_lotes')
        ->whereMonth('created_at', $mes)
        ->whereYear('created_at', $ano)
        ->count();

      // Total de vales
      $totalVales = DB::table('ngas_valegas_fase2 as vales')
        ->join('ngas_lotes', 'vales.id_lote', '=', 'ngas_lotes.id')
        ->whereMonth('ngas_lotes.created_at', $mes)
        ->whereYear('ngas_lotes.created_at', $ano)
        ->count();

      // Recibos funcionários
      $recibosFuncionarios = DB::table('recibo_fornecedor_funcionarios')
        ->whereMonth('created_at', $mes)
        ->whereYear('created_at', $ano)
        ->count();

      // Recibos sociais
      $recibosSociais = DB::table('recibo_fornecedor_social')
        ->whereMonth('created_at', $mes)
        ->whereYear('created_at', $ano)
        ->count();

      return response()->json([
        'success' => true,
        'data' => [
          'totalLotes' => $totalLotes,
          'totalVales' => $totalVales,
          'recibosFuncionarios' => $recibosFuncionarios,
          'recibosSociais' => $recibosSociais
        ],
        'filtros' => [
          'mes' => $mes,
          'ano' => $ano
        ]
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Erro ao recuperar estatísticas: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Retorna status dos vales (Disponível, Consumido, Vencido)
   *
   * @param Request $request
   * @return \Illuminate\Http\JsonResponse
   */
  public function getStatusVales(Request $request)
  {
    try {
      $mes = $request->input('mes', date('m'));
      $ano = $request->input('ano', date('Y'));

      // Intervalo de datas (performance-friendly)
      $dataInicio = "$ano-$mes-01";
      $dataFim = date('Y-m-d', strtotime("$dataInicio +1 month"));

      $statusVales = DB::table('ngas_lotes as lotes')
        ->select(
          'lotes.id_tipo_vale',
          DB::raw('COUNT(CASE
        WHEN vales.data_consumo IS NOT NULL THEN 1
    END) AS vales_consumidos'),
          DB::raw('COUNT(CASE
        WHEN vales.data_consumo IS NULL
         AND vales.data_validade < CURDATE() THEN 1
    END) AS vales_vencidos'),
          DB::raw('COUNT(CASE
        WHEN vales.data_consumo IS NULL
         AND vales.data_validade >= CURDATE()
         AND vales.is_disponivel = 1 THEN 1
    END) AS vales_disponiveis')
        )
        ->join('ngas_valegas_fase2 as vales', 'vales.id_lote', '=', 'lotes.id')
        ->whereBetween('lotes.created_at', [$dataInicio, $dataFim])
        ->whereIn('lotes.id_tipo_vale', [2, 4])
        ->groupBy('lotes.id_tipo_vale')
        ->get()
        ->keyBy('id_tipo_vale');

      return response()->json([
        'success' => true,
        'data' => [
          'social' => $statusVales->get(2, [
            'vales_disponiveis' => 0,
            'vales_vencidos' => 0,
            'vales_consumidos' => 0,
          ]),
          'funcionario' => $statusVales->get(4, [
            'vales_disponiveis' => 0,
            'vales_vencidos' => 0,
            'vales_consumidos' => 0,
          ])
        ],
        'filtros' => [
          'mes' => (int) $mes,
          'ano' => (int) $ano,
          'tipos_vale' => [2, 4]
        ]
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Erro ao recuperar status dos vales: ' . $e->getMessage()
      ], 500);
    }
  }
}
