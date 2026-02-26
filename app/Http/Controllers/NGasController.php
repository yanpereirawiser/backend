<?php

namespace App\Http\Controllers;

use App\AcompanhamentoImportacao;
use App\ImportacaoCarga;
use ZipArchive;
use App\NGas\NgasLogsReciboFuncionarios;

set_time_limit(0);
ini_set('memory_limit', '2048M');
use Illuminate\Auth\Access\AuthorizationException;
use App\Extenso;
use App\Http\Services\IntegracoesSapService;
use App\ImportacaoValores;
use App\Imports\CargaImport;
use App\NGas\NGasFiliais;
use App\WSR\Msg;
use App\WSR\Chat;
use Carbon\Carbon;
use App\NGas\NGasLogs;
use Illuminate\Http\Request;
use App\NGas\NGasFornecedores;
use App\NGas\NGasLotes;
use App\NGas\NGasNotasSociais;
use App\NGas\NGasEmpresas;
use App\NGas\NGasValeGasFase2;
use App\NGasNFGov;
use App\NGasPagamentoNFGov;
use App\NotaDebitoFuncionarios;
use App\NotaDeDebito;
use App\ReciboFornecedor;
use App\ReciboFornecedorFuncionario;
use App\ReciboFornecedorSocial;
use App\TituloDeCredito;
use App\TituloFuncionario;
use App\Jobs\CargaImportacaoJob;
use App\LogsRecibo;
use App\TituloSocial;
use App\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as FacadesExcel;

class NGasController extends Controller
{
 /** @var IntegracoesSapService */
  protected $sapService;

  public function __construct(IntegracoesSapService $sapService)
  {
      $this->sapService = $sapService;
  }

  public function visaoReciboFuncionario(Request $request)
  {
    $notasQuery = ReciboFornecedorFuncionario::query();
    $revs = NGasFornecedores::query();
    $revFilter = 0;

    if (!empty($request->id_recibo)) {
      $notasQuery->where('id', $request->id_recibo);
    } else {
      if (!empty($request->data_inicio)) {
        $notasQuery->where('created_at', '>=', Carbon::parse($request->data_inicio));
      } elseif(!empty($request->ano)) {
        $notasQuery->whereYear('created_at', $request->ano);
      } else {
        $notasQuery->where('created_at', '>', Carbon::now()->subDays(90));
      }

      if (!empty($request->data_fim)) {
        $notasQuery->where('created_at', '<=', $request->data_fim);
      }

      if (!empty($request->nome_lote)) {
        $lotesId = NGasLotes::where('nome_lote', 'like', "%$request->nome_lote%")->pluck('id');
        $notasQuery->whereIn('id_lote', $lotesId);
      }

      if (!empty($request->id_filial)) {
        $notasQuery->where('id_filial', $request->id_filial);
      }

      if (!empty($request->cnpjRev)) {
        $revFilter = 1;
        $revs->where('cpf_cnpj', 'like', "%$request->cnpjRev%");
      }

      if (!empty($request->nomeRev)) {
        $revFilter = 1;
        $revs->where('nome', 'like', "%$request->nomeRev%");
      }

      if (!empty($request->nf)) {
        $notasQuery->where('nf', 'like', "%$request->nf%");
      }

      if (isset($request->ebs_lancado) && $request->ebs_lancado !== '') {
        $notasQuery->where('ebs_valido', $request->ebs_lancado);
      }

      if ($revFilter > 0) {
        $revsId = $revs->pluck('id');
        $notasQuery->whereIn('id_fornecedor', $revsId);
      }
    }

    $limit = intval($request->get('limit', 10));
    $paginado = $notasQuery->orderBy('id', 'desc')->with(['fornecedor.filial', 'coligada'])->paginate($limit);

    $paginado->getCollection()->transform(function ($recibo) {
      $lotes = $recibo->lotes();
      $strLotes = collect($lotes)->pluck('id_lote')->implode(',');
      return [
        'recibo' => $recibo->id,
        'lote' => $strLotes ?: 'Não Informado',
        'nota_debito' => $recibo->id_nota_debito_funcionario ?? 'Indefinida',
        'fornecedor' => $recibo->fornecedor->nome ?? 'Desconhecido',
        'recibo_nf' => $recibo->nf ?? 'Não Informada',
        'fornecedorCnpj' => $recibo->fornecedor->cpf_cnpj ?? '',
        'filial' => $recibo->fornecedor->filial->razao_social ?? '',
        'id_filial' => $recibo->fornecedor->filial->id ?? '',
        'coligada' => $recibo->coligada->nome ?? 'Não Informada',
        'valor_recibo' => $recibo->valor_gerado,
        'lancado_ebs' => $recibo->ebs_valido,
        'qtd_validados' => $recibo->qtd_validados,
        'documento_faturamento' => $recibo->documento_faturamento ?? '',
        'numero_ordem' => $recibo->numero_ordem ?? '',
        'nf' => $recibo->nf,
        'baixado' => $recibo->is_pago,
        'tem_permissao' => auth()->user()->perfil->descricao == 'ADMIN'
      ];
    });
    return response()->json($paginado);
  }

  // public function statusImportacao(){
  //   $id = session('import');

  //   return response([
  //       'started' => filled(cache("start_date_$id")),
  //       'finished' => filled(cache("end_date_$id")),
  //       'current_row' => (int) cache("current_row_$id"),
  //       'total_rows' => (int) cache("total_rows_$id"),
  //   ]);
  // }
  public function novaCarga(Request $request)
  {
    try {
      $arq = $request->file;
      $mes_ref = Carbon::createFromFormat('Y-m-d', $request->mes_ref)->format("Y-m-01");

      $id = Carbon::now()->timestamp;
      session(['import' => $id]);

      //muda status da carga referente ao mes para inativo
      ImportacaoCarga::atualizaStatusCargaMes($mes_ref);

      // cria nova carga ativa do mes
      $carga = ImportacaoCarga::novaCargaMes($mes_ref);

      //cria acompanhamento e salva arquivo temporario
      [$acomp, $path] = AcompanhamentoImportacao::criaAcompanhamentoImportacao($request, $carga);

      $idAcomp = $acomp->id;
      new CargaImportacaoJob(
        $path,
        $acomp,
        $carga->id,
        $idAcomp
      );

      dispatch(new CargaImportacaoJob(
        $path,
        $acomp,
        $carga->id,
        $idAcomp
      ));

      return response()->json('Dados importados com sucesso', 200);
    } catch (\Exception $e) {
      return response()->json([$e->getMessage(), $e->getLine(), $e->getFile()],500);
    }
  }

  public function validacaoCarga(Request $request)
  {
    try {
      $validaCarga = new ImportacaoCarga();
      $validaCarga = $validaCarga->validacaoCarga(
        $request->file('file')
      );

      return response()->json([
        'error' => false,
        'data' => $validaCarga
      ]);
    } catch (\Exception $e) {
      throw new Exception($e->getMessage());
    }
  }

  public function downloadZipLayout()
  {
    $arquivosParaZipar = [
      public_path('layout-arquivos/modelo.xlsx'),
      public_path('layout-arquivos/orientacoes_campos_excel.pdf'),
    ];

    $zipName = 'modelo_' . time() . '.zip';
    $zipPath = storage_path('app/' . $zipName);

    $zip = new \ZipArchive;

    if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === TRUE) {

      foreach ($arquivosParaZipar as $arquivo) {

        if (file_exists($arquivo)) {
          $zip->addFile($arquivo, basename($arquivo));
        }
      }

      $zip->close();

      return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    return response()->json(['error' => 'Erro ao criar ZIP'], 500);
  }


  public function getDadosReciboFuncionario(Request $request)
  {
    try {
      $id = $request->id;
      $rec = ReciboFornecedorFuncionario::find($id);
      $reg = explode(",", $rec->validados);
      $mes_ref = Carbon::createFromFormat('Y-m-d H:i:s', $rec->created_at)->subMonthNoOverflow(1)->format("Y-m-01");
      $cnpj_rev = $rec->fornecedor->cpf_cnpj;
      // $cargas_ativas = ImportacaoCarga::select('id')->where('status', 1)->get();
      // $custos = ImportacaoValores::where(['cnpj_cliente'=>$cnpj_rev,'mes_ano'=>$mes_ref])->whereIn('id_carga',$cargas_ativas)->first();
      $custos = $rec->valoresImportacaoRecibo;
      $p_venda = $custos->preco_venda;
      $custo = $custos->custo;
      $taxa_entrega = $custos->taxa_entrega;
      //NotaDeDebito
      if (sizeOf($reg) > 0) {
        $reg = $reg[0];
      }
      $vg = NGasValeGasFase2::where('senha_aleatoria', $reg)->get()->first();
      $lote = NGasLotes::find($vg->id_lote);
      $filial = NGasFiliais::find($lote->id_filial);
      return response()->json([
        'recibo' => $rec,
        'filial' => $filial,
        'custo' => $custo,
        'preco_venda' => $p_venda,
        'taxa_entrega' => $taxa_entrega,
      ]);
    } catch (\Exception $e) {
      return response()->json(['msg' => $e->getMessage(), 'type' => "error"], 500);
    }
  }
  public function getDadosReciboColigada(Request $request)
  {
    try {
      $id = $request->id;
      $rec = ReciboFornecedor::find($id);
      $reg = explode(",", $rec->validados);
      if (sizeOf($reg) > 0) {
        $reg = $reg[0];
      }
      $vg = NGasValeGasFase2::where('senha_aleatoria', $reg)->get()->first();
      $lote = NGasLotes::find($vg->id_lote);
      $filial = NGasFiliais::find($lote->id_filial);
      return response()->json([
        'recibo' => $rec,
        'filial' => $filial
      ]);
    } catch (\Exception $e) {
      return response()->json(['msg' => $e->getMessage(), 'type' => "error"], 500);
    }
  }

  public function getNotaFiscalGoverno (Request $request){
    $id_nota_social = $request->id;
    $nfs = NGasNFGov::where('id_nota_social',$id_nota_social)->get();
    $lote = NGasLotes::select(['documento_faturamento_sap','nota_fiscal_sap'])->find($id_nota_social);
    if($nfs->count()>0) $nfs = $nfs->last();
    return response()->json(['nf'=>$nfs,'lote'=>$lote]);
  }
  public function lancarNotaFiscalGoverno(Request $request)
  {


    $numero_nota = $request->numero_nota;
    $data_emissao = $request->data_emissao;
    $valor = $request->valor;
    $id_nota_social = $request->id_nota_social;

    $nfs = NGasNFGov::where('id_nota_social',$id_nota_social)->get();
    if($nfs->count()>0){
      $nf = $nfs->last();
      $nf->numero = $numero_nota;
      $nf->data_emissao = $data_emissao;
      $nf->valor = $valor;
      $nf->id_user_criacao = auth()->user()->id;
      $nf->save();
    }else{
      $nf = NGasNFGov::create([
        'id_nota_social' => $id_nota_social,
        'numero' => $numero_nota,
        'data_emissao' => $data_emissao,
        'valor' => $valor,
        'id_user_criacao' => auth()->user()->id,
      ]);
    }

    $lote = NGasLotes::find($id_nota_social);

    $lote->documento_faturamento_sap = $request->documento_faturamento;
    $lote->nota_fiscal_sap = $request->numero_nota;
    $lote->save();
    return response()->json($nf);
  }
  public function lancarPagamentoNotaFiscalGoverno(Request $request)
  {
    $id_nf = $request->id_nf;
    $valor = $request->valor_pago;
    $obs = $request->observacao;
    $a1 = $request->a_1;
    $nf = NGasNFGov::find($id_nf);
    if (!empty($nf)) {
      $pgt = new NGasPagamentoNFGov;
      $pgt->id_nfgov = $id_nf;
      $pgt->valor_pago = $valor;
      $pgt->observacao = $obs;
      $pgt->a1 = $obs;
      $pgt->save();
      return response()->json($pgt);
    } else {
      return response()->json('Nota não encontrada');
    }
  }
  public function visaoRecibo(Request $request)
  {

    $notas = ReciboFornecedor::query();
    if (!empty($request->id_nota)) {
      $notas->where('id', $request->id_nota);
    }
    if (!empty($request->data_inicio)) {
      $notas->where('id', '>', $request->data_inicio);
    }
    if (!empty($request->data_fim)) {
      $notas->where('id', '<', $request->data_fim);
    }
    $notas = $notas->orderBy('id', 'asc')->get();
    $arr_saida = [];
    foreach ($notas as $recibo) {
      $lotes = $recibo->lotes();
      if (sizeOf($lotes) > 0) {
        foreach ($lotes as $lt) {
          $fornecedor = $recibo->fornecedor;
          $l = NGasLotes::find($lt->id_lote);
          if (!empty($l->id)) {
            $ar = [
              'recibo' => $recibo->id,
              'total' => $recibo->qtd_validados,
              'lote' => $l->id,
              'nota_debito' => $l->notaDebito->id ?? 'n/a',
              'valor_recibo' => $recibo->valor_gerado,
              'lancado_ebs' => $recibo->ebs_valido,
              'baixado' => $recibo->is_pago ? 'Sim' : 'Não',
              'nf' => $recibo->nf
            ];
            $arr_saida[] = $ar;
          }
        }
      }
    }
    return response()->json($arr_saida);
  }
  public function visaoReciboSocial(Request $request)
  {

    $notas = ReciboFornecedorSocial::query();
    $revs = NGasFornecedores::query();
    $revFilter = 0;
    if (!empty($request->id_recibo)) {
      $notas->where('id', $request->id_recibo);
    } else {
      if (!empty($request->data_inicio)) {
        $notas->where('created_at', '>=', Carbon::parse($request->data_inicio));
      } else if(!empty($request->ano)) {
        $notas->whereYear('created_at', $request->ano);
      }
      else {
        $notas = $notas->where('created_at', '>', Carbon::now()->subDays(90));
      }
      if (!empty($request->data_fim)) {
        $notas = $notas->where('created_at', '<=', $request->data_fim);
      }
      if (!empty($request->nome_lote)) {
        $lotesId = NGasLotes::where('nome_lote', 'like', "%$request->nome_lote%")->select('id')->get();
        $notas = $notas->whereIn('id_lote', $lotesId);
      }
      if (!empty($request->id_filial)) {
        $notas = $notas->where('id_filial', '=', "$request->id_filial");
      }
      if (!empty($request->cnpjRev)) {
        $revFilter = 1;
        $revs = $revs->where('cpf_cnpj', 'like', "%$request->cnpjRev%");
      }
      if (!empty($request->nomeRev)) {
        $revFilter = 1;
        $revs = $revs->where('nome', 'like', "%$request->nomeRev%");
      }
      if (!empty($request->nf)) {
        $notas = $notas->where('nf', 'like', "%$request->nf%");
      }
      if (isset($request->ebs_lancado)) {
        if ($request->ebs_lancado >= 0) {
          $notas = $notas->where('ebs_valido', '=', $request->ebs_lancado);
        }
      }
    }

    $user = auth()->user();

    // if (!empty($request->limite)) {
    //   $notas = $notas->limit($request->limite);
    // }

    if ($revFilter > 0) {
      $revsId = $revs->select('id')->get();
      $notas = $notas->whereIn('id_fornecedor', $revsId);
    }
    $notas = $notas->get();
    $arr_saida = [];
    // $arrErr = [];
    try {
      foreach ($notas as $recibo) {
        $lotes = $recibo->lotes();
        if ($lotes == null) {
          continue;
        }
        if (sizeOf($lotes) > 0) {
          foreach ($lotes as $lt) {
            $l = NGasLotes::find($lt->id_lote);
            if (!empty($l->id)) {
              $ar = [
                'recibo' => $recibo->id,
                'lote' => $l->id,
                'nota_debito' => $l->notaSocial->id ?? '',
                'fornecedor' => $recibo->fornecedor->nome ?? '',
                'recibo_nf' => $recibo->nf,
                'numero_ordem' => $recibo->numero_ordem,
                'documento_faturamento' => $recibo->documento_faturamento,
                'documento_faturamento_notacredito' => $recibo->documento_faturamento_notacredito,
                'fornecedorCnpj' => $recibo->fornecedor->cpf_cnpj ?? '',
                'filial' => $recibo->filial->cidade ?? '',
                'valor_recibo' => ((float)$l->valor_un * (float)$lt->qtdVales),
                'lancado_ebs' => $recibo->ebs_valido,
                'qtd_validados' => $recibo->qtd_validados,
                'data_recibo' => $recibo->created_at
                    ? Carbon::parse($recibo->created_at)->format('d/m/Y H:i')
                    : null,
                'baixado' => $recibo->is_pago ? "Sim" : 'Não',
                'tem_permissao' => $user->perfil->descricao == 'ADMIN'
              ];
              $arr_saida[] = $ar;
            }
          }
        } else {
          // array_push($arrErr,$recibo->validados,$recibo);
        }
      }
      return response()->json($arr_saida);
    } catch (\Exception $e) {
      Log::error($e->getMessage());
      return response()->json('Erro ao obter valores, Lotes sem notas sociais', 500);
    }
  }
  public function lancarReciboFornecedorSocial(Request $request)
  {
    $id_recibo = $request->id_recibo;
    $lote = ReciboFornecedorSocial::find($id_recibo);
    $lancado_ebs = $request->lancado_ebs;
    $data_lancamento = $request->data_lancamento;
    $obs = $request->obs;
    if (empty($lote->id)) {
      return '';
    }
    $lote->obs_ebs = $obs;
    $lote->data_validacao_ebs = $data_lancamento;
    $lote->data_pagamento = $data_lancamento;
    $lote->ebs_valido = $lancado_ebs;
    $lote->is_pago = $lancado_ebs;
    $lote->save();
    return response()->json($lote);
  }
  public function lancaEbsReciboSocial(Request $request)
  {
    $user_id = auth()->user()->id;
    $notaSocial = $request->id_nota;
    $obs = $request->id_nota;
    $data = $request->id_nota;
    $data = $request->id_nota;
    $nota = NGasNotasSociais::find($notaSocial);
  }
  public function lancarEbsLote(Request $request)
  {
    $id_lote = $request->id_lote;
    $lote = NGasLotes::find($id_lote);
    $lancado_ebs = $request->lancado_ebs;
    $data_lancamento = $request->data_lancamento;
    $obs = $request->obs;
    if (empty($lote->id)) {
      return '';
    }
    $lote->observacao_ebs = $obs;
    $lote->data_validacao_ebs = $data_lancamento;
    $lote->ebs_valido = $lancado_ebs;
    $lote->save();
    return response()->json($lote);
  }


  public function lancarEbsNota(Request $request)
  {
    $user_id = auth()->user()->id;
    $id_recibo = $request->id_recibo;
    $data_ebs = Carbon::parse($request->data_ebs)->format('Y-m-d H:i:s');
    $obs = $request->obs;
    $recibo = ReciboFornecedor::where('id', $id_recibo)->get();
    if ($recibo->count() > 0) {
      $recibo = $recibo->first();
      if ($recibo->ebs_valido != 1) {
        $recibo->ebs_valido = 1;
        $recibo->id_user_ebs = $user_id;
        $recibo->data_validacao_ebs = $data_ebs;
        $recibo->obs_ebs = $obs;
        $recibo->save();
      }
    }
    return response()->json($recibo);
  }

  public function lancarEbsNotaFuncionario(Request $request)
  {
    $user_id = auth()->user()->id;
    $id_recibo = $request->id_recibo;
    $data_ebs = Carbon::parse($request->data_ebs)->format('Y-m-d H:i:s');
    $obs = $request->obs;
    $recibo = ReciboFornecedorFuncionario::where('id', $id_recibo)->get();
    if ($recibo->count() > 0) {
      $recibo = $recibo->first();
      if ($recibo->ebs_valido != 1) {
        $recibo->ebs_valido = 1;
        $recibo->id_user_ebs = $user_id;
        $recibo->data_validacao_ebs = $data_ebs;
        $recibo->obs_ebs = $obs;
        $recibo->save();
      }
    }
    return response()->json($recibo);
  }

  public function lancarCreditoRecibo(Request $request)
  {
    $id_recibo = $request->id_recibo;
    $nf = $request->nf;
    $data = $request->data;
    $recibo = ReciboFornecedor::find($id_recibo);
    $lotes = NGasLotes::where('id_tipo_vale', 1)->select('id')->get();
    if (empty($recibo->is_pago)) {
      NGasValeGasFase2::whereIn('id_lote', $lotes)->whereIn("senha_aleatoria", explode(",", $recibo->validados))->update(['id_recibo_credito_pagamento' => $recibo->id]);
      $recibo->is_pago = 1;
      $recibo->nf = $nf;
      $recibo->data_pagamento = Carbon::parse($data)->format('Y-m-d H:i:s');
      $recibo->save();
    }
    return response()->json($recibo);
  }
  public function lancarCreditoReciboSocial(Request $request)
  {
    $id_recibo = $request->id_recibo;
    $nf = $request->nf;
    $data = $request->data;
    $recibo = ReciboFornecedorSocial::find($id_recibo);
    // dd($recibo);
    $lotesSociais = NGasLotes::where('id_tipo_vale', 2)->select('id')->get();
    if (empty($recibo->is_pago)) {
      NGasValeGasFase2::whereIn("senha_aleatoria", explode(",", $recibo->validados))->whereIn('id_lote', $lotesSociais)->update(['id_recibo_credito_pagamento' => $recibo->id]);
      // $recibo->is_pago = 1;
      $recibo->nf = $nf;
      $recibo->data_pagamento = Carbon::parse($data)->format('Y-m-d H:i:s');
      $recibo->save();
    }
    return response()->json($recibo);
  }
  public function correcaoCreditoReciboSocial(Request $request)
  {
    $id_recibo = $request->id_recibo;
    $nf = $request->nf;
    $data = $request->data;
    $recibo = ReciboFornecedorSocial::find($id_recibo);
    $lotesSociais = NGasLotes::where('id_tipo_vale', 2)->select('id')->get();
    NGasValeGasFase2::whereIn("senha_aleatoria", explode(",", $recibo->validados))->whereIn('id_lote', $lotesSociais)->update(['id_recibo_credito_pagamento' => $recibo->id]);
    $recibo->nf = $nf;
    $recibo->data_pagamento = Carbon::parse($data)->format('Y-m-d H:i:s');
    $recibo->save();

    return response()->json($recibo);
  }

  // public function novaNotaCredito(Request $request){
  //   /*
  //     id_nota_debito
  //     observacao
  //     valor
  //     id_fornecedor
  //   */
  //   $id_nota = $request->id_nota_debito;
  //   $nota = NotaDeDebito::find($id_nota);
  //   $notaCredito = new NotaDeCredito;
  //   $notaCredito->id_lote = $nota->lote->id;
  //   $notaCredito->id_nota_debito = $id_nota;
  //   $notaCredito->observacao = $request->observacao??'';
  //   $notaCredito->valor_gerado = $request->valor??'';
  //   $notaCredito->id_fornecedor = $request->id_fornecedor??'';
  //   $notaCredito->id_user = auth()->user()->id ??'';
  //   $notaCredito->save();

  //   return response()->json($notaCredito);
  // }
  // public function novoTituloCredito(Request $request){

  // }

  public function contabilidadeNotas(Request $request)
  {
    $data_inicio = $request->data_inicio ?? Carbon::now()->firstOfMonth()->startOfDay()->format('Y-m-d H:i:s');
    $data_fim = $request->data_fim ?? Carbon::now()->lastOfMonth()->endOfDay()->format('Y-m-d H:i:s');
    $notas = NotaDeDebito::where('created_at', '>', $data_inicio)
      ->where('created_at', '<', $data_fim)
      ->get();
    $data = array();
    foreach ($notas as $nota) {
      $dadosLote = isset($nota->lote) ? $nota->lote->valesDisponiveisContabilidade() : [];
      $a = [
        'id_nota' => $nota->id,
        'id_lote' => $nota->lote->id,
        'ebs_valido' => $nota->lote->ebs_valido,
        'data_validacao_ebs' => $nota->lote->data_validacao_ebs,
        'observacao_ebs' => $nota->lote->observacao_ebs,
        'valor_emitido_debito' => $nota->valor_total,
        'creditoDisponivel' => $nota->lote->creditoDisponivel(),
        'creditoConsumido' => array_sum($dadosLote['lotePagoDesc'] ?? []),
        'det_creditoConsumido' => $dadosLote['lotePagoDesc'] ?? null
      ];
      array_push($data, $a);
    }
    return response()->json($data);
  }
  public function contabilidadeNotasSociais(Request $request)
  {
    $data_inicio = '2020-01-01';
    $data_fim = $request->data_fim ?? Carbon::now()->lastOfMonth()->endOfDay()->format('Y-m-d H:i:s');
    $notas = NGasNotasSociais::where('created_at', '>', $data_inicio)
      ->where('created_at', '<', $data_fim)
      ->get();
    $data = array();
    // dd($notas);
    foreach ($notas as $nota) {
      $dadosLote = $nota->lote->valesDisponiveisContabilidadeSocial();
      // dd($dadosLote);
      $a = [
        'id_nota' => $nota->id,
        'id_lote' => $nota->lote->id,
        'ebs_valido' => $nota->lote->ebs_valido,
        'data_validacao_ebs' => $nota->lote->data_validacao_ebs,
        'observacao_ebs' => $nota->lote->observacao_ebs,
        'valor_emitido_debito' => $nota->valor_total,
        'creditoDisponivel' => $nota->lote->creditoDisponivelSocial(),
        'creditoConsumido' => array_sum($dadosLote['lotePagoDesc'] ?? []),
        'det_creditoConsumido' => $dadosLote['lotePagoDesc'] ?? null
      ];
      array_push($data, $a);
    }
    return response()->json($data);
  }

  public function contabilidadeNotasFuncionario(Request $request)
  {
    $data_inicio = '2020-01-01';
    $data_fim = $request->data_fim ?? Carbon::now()->lastOfMonth()->endOfDay()->format('Y-m-d H:i:s');
    $notas = NGasNotasSociais::where('created_at', '>', $data_inicio)
      ->where('created_at', '<', $data_fim)
      ->get();
    $data = array();
    // dd($notas);
    foreach ($notas as $nota) {
      $dadosLote = $nota->lote->valesDisponiveisContabilidadeFuncionario();
      // dd($dadosLote);
      $a = [
        'id_nota' => $nota->id,
        'id_lote' => $nota->lote->id,
        'ebs_valido' => $nota->lote->ebs_valido,
        'data_validacao_ebs' => $nota->lote->data_validacao_ebs,
        'observacao_ebs' => $nota->lote->observacao_ebs,
        'valor_emitido_debito' => $nota->valor_total,
        'creditoDisponivel' => $nota->lote->creditoDisponivelFuncionario(),
        'creditoConsumido' => array_sum($dadosLote['lotePagoDesc'] ?? []),
        'det_creditoConsumido' => $dadosLote['lotePagoDesc'] ?? null
      ];
      array_push($data, $a);
    }
    return response()->json($data);
  }


  // public function validaValeFuncionario(Request $request)
  // {
  //   $vales = $request->vales ?? [];
  //   $id_fornecedor = $request->id_fornecedor;
  //   $now = Carbon::now()->format('Y-m-d H:i:s');
  //   $vales_retorno = array();
  //   $invalidos = array();
  //   $validos = array();
  //   $total_credito = 0;
  //   $recibo = new ReciboFornecedorFuncionario;
  //   $idsLoteColigada = NGasLotes::where('id_tipo_vale', 4)->where('vencimento_validacao_revenda', '>=', Carbon::now())->select('id')->get();
  //   $recibo->id_fornecedor = $id_fornecedor;
  //   $recibo->save();
  //   foreach ($vales as $vale) {
  //     $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLoteColigada)->get();
  //     if ($vl->count() == 0) {
  //       $vales_retorno[$vale] = [0, "vale não encontrado em lotes ativos"];
  //       $invalidos[] = $vale;
  //     } else {
  //       $vl = $vl->last();
  //       if (empty($vl->id_fornecedor_recibo)) {
  //         $vl->id_fornecedor_recibo = $id_fornecedor;
  //         $vl->data_fornecedor_recibo = $now;
  //         $vl->id_recibo_credito_pagamento = $recibo->id;
  //         $vl->save();
  //         $vales_retorno[$vale] = [1, "OK;" . $vl->lote->valor_un];
  //         $total_credito += (float)$vl->lote->valor_un;
  //         $validos[] = $vale;
  //       } else {
  //         $vales_retorno[$vale] = [0, "Vale já utilizado"];
  //         $invalidos[] = $vale;
  //       }
  //     }
  //   }

  //   $recibo->valor_gerado = $total_credito;
  //   $recibo->validados = implode(',', $validos);
  //   $recibo->qtd_validados = sizeOf($validos);
  //   $recibo->invalidos = implode(',', $invalidos);
  //   $recibo->qtd_invalidos = sizeOf($invalidos);
  //   $recibo->save();
  //   foreach ($validos as $vale) {
  //     $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLoteColigada)->get()->first();
  //     TituloDeCredito::create([
  //       'senha_aleatoria' => $vale,
  //       'id_lote' => $vl->lote->id ?? null,
  //       'id_valegas' => $vl->id,
  //       'valor' => $vl->lote->valor_un ?? null,
  //       'id_user' => auth()->user()->id,
  //       'id_coligada' => auth()->user()->id,
  //       'id_fornecedor' => $id_fornecedor,
  //       'id_recibo_fornecedor' => $recibo->id
  //     ]);
  //   }

  //   return response()->json(['cnpj' => $recibo->fornecedor->cpf_cnpj, 'vales' => $vales_retorno, 'recibo' => $recibo]);
  // }

  public function validaValeSocial(Request $request)
  {
    $vales = $request->vales ?? [];
    $id_fornecedor = $request->id_fornecedor;
    $ordem_venda = $request->ordem_venda ?? '';
    $filial = empty($request->filial) ? 1 : $request->filial;
    $now = Carbon::now()->format('Y-m-d H:i:s');
    $vales_retorno = array();
    $invalidos = array();
    $validos = array();
    $total_credito = 0;
    $recibo = new ReciboFornecedorSocial;
    $recibo->id_filial = $filial;
    $recibo->id_fornecedor = $id_fornecedor;
    $recibo->save();
    $lotesSociais = NGasLotes::where('id_tipo_vale', 2)->where('vencimento_validacao_revenda', '>=', Carbon::now())->select('id')->get();
    // dd(Carbon::now(),$vales,$lotesSociais);
    foreach ($vales as $vale) {
      $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $lotesSociais)->whereNull('id_recibo_credito_pagamento')->get();
      if ($vl->count() == 0) {
        $vales_retorno[$vale] = [0, "vale não encontrado em lotes sociais ativos"];
        $invalidos[] = $vale;
      } else {
        $vl = $vl->first();
        if (empty($vl->id_fornecedor_recibo)) {
          $vl->id_fornecedor_recibo = $id_fornecedor;
          $vl->data_fornecedor_recibo = $now;
          $vl->id_recibo_credito_pagamento = $recibo->id;
          $vl->save();
          $vales_retorno[$vale] = [1, "OK;" . $vl->lote->valor_un];
          $total_credito += (float)$vl->lote->valor_un;
          $validos[] = $vale;
        } else {
          $vales_retorno[$vale] = [0, "Vale já utilizado"];
          $invalidos[] = $vale;
        }
      }
    }

    $recibo->valor_gerado = $total_credito;
    $recibo->validados = implode(',', $validos);
    $recibo->qtd_validados = sizeOf($validos);
    $recibo->invalidos = implode(',', $invalidos);
    $recibo->qtd_invalidos = sizeOf($invalidos);
    $recibo->save();
    $forn = NGasFornecedores::find($id_fornecedor);
    foreach ($validos as $vale) {
      $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $lotesSociais)->first();
      TituloSocial::create([
        'senha_aleatoria' => $vale,
        'id_lote' => $vl->lote->id ?? null,
        'id_valegas' => $vl->id,
        'valor' => $vl->lote->valor_un ?? null,
        'id_user' => auth()->user()->id,
        'id_fornecedor' => $id_fornecedor,
        'id_recibo_fornecedor' => $recibo->id
      ]);
    }
    $cnpj_filial = '';
    if (!empty($recibo->filial)) {
      $cnpj_filial = $recibo->filial->cnpj;
    }

    $docFaturamento = $vl->lote->documento_faturamento;

    //Chamar API do SAP
    $retorno = $this->criarOrdemRemessaEntregaFutura($recibo->id,$docFaturamento,$ordem_venda);
    Log::info("Retorno SAP Ordem Venda Social: ".json_encode($retorno));
    if(!empty($retorno->response_sap->data->d->SalesOrder)){
      $numero_ordem_sap = $retorno->response_sap->data->d->SalesOrder;
      Log::info("Ordem de Venda Social criada no SAP: ".$numero_ordem_sap);
      $recibo->numero_ordem_sap = $numero_ordem_sap;
      $recibo->save();
    }else{
      Log::error("Erro ao criar Ordem de Venda Social no SAP: ".json_encode($retorno));
    }

    return response()->json(['vales' => $vales_retorno, 'recibo' => $recibo, 'cnpj' => $forn->cpf_cnpj, 'cnpj_filial' => $cnpj_filial]);
  }

  private function criarOrdemRemessaEntregaFutura($idRecibo,$ordem_venda_cancelar="",$doc_referencia_futura=""){
    return $this->sapService->criarOrdemVendaSocial(["id_recibo" => $idRecibo,"ordem_venda_cancelar"=>$ordem_venda_cancelar,"doc_referencia_futura"=>$doc_referencia_futura]);
  }
  public function validaValeSocialV2(Request $request)
  {
      $vales = $request->vales ?? [];
      $id_fornecedor = $request->id_fornecedor;
      $ordem_venda = $request->ordem_venda ?? '';
      $filial = empty($request->filial) ? 1 : $request->filial;
      $now = Carbon::now()->format('Y-m-d H:i:s');
      $documentoFaturamentoLote = '';

      $vales_retorno = [];
      $invalidos = [];
      $validos = [];
      $total_credito = 0;

      $recibo = new ReciboFornecedorSocial;
      $recibo->id_filial = $filial;
      $recibo->id_fornecedor = $id_fornecedor;
      $recibo->save();

      $lotesSociais = NGasLotes::where('id_tipo_vale', 2)
          ->where('vencimento_validacao_revenda', '>=', Carbon::now())
          ->select('id')->get();

      foreach ($vales as $vale) {
          // Agora o frontend deve enviar o ID do vale escolhido
          $vl = NGasValeGasFase2::where('id', $vale['id'])
                ->where('senha_aleatoria', $vale['senha'])
                ->whereIn('id_lote', $lotesSociais)
                ->whereNull('id_recibo_credito_pagamento')
                ->first();

          if (!$vl) {
              $vales_retorno[$vale['senha']] = [0, "vale não encontrado ou já utilizado"];
              $invalidos[] = $vale['senha'];
              continue;
          }

          if (empty($vl->id_fornecedor_recibo)) {
              $vl->id_fornecedor_recibo = $id_fornecedor;
              $vl->data_fornecedor_recibo = $now;
              $vl->id_recibo_credito_pagamento = $recibo->id;
              $vl->save();

              $vales_retorno[$vale['senha']] = [1, "OK;" . $vl->lote->valor_un];
              $total_credito += (float)$vl->lote->valor_un;
              $validos[] = $vale['senha'];

              TituloSocial::create([
                  'senha_aleatoria' => $vale['senha'],
                  'id_lote' => $vl->lote->id ?? null,
                  'id_valegas' => $vl->id,
                  'valor' => $vl->lote->valor_un ?? null,
                  'id_user' => auth()->user()->id,
                  'id_fornecedor' => $id_fornecedor,
                  'id_recibo_fornecedor' => $recibo->id
              ]);
              $documentoFaturamentoLote = $vl->lote->documento_faturamento_sap;

          } else {
              $vales_retorno[$vale['senha']] = [0, "Vale já utilizado"];
              $invalidos[] = $vale['senha'];
          }
      }

      $recibo->valor_gerado = $total_credito;
      $recibo->validados = implode(',', $validos);
      $recibo->qtd_validados = count($validos);
      $recibo->invalidos = implode(',', $invalidos);
      $recibo->qtd_invalidos = count($invalidos);
      $recibo->save();

      Log::info("Payloada Ordem Venda: ".json_encode([$recibo->id,$ordem_venda,$documentoFaturamentoLote]));

      //Chamar API do SAP
      $retorno = $this->criarOrdemRemessaEntregaFutura($recibo->id,$ordem_venda,$documentoFaturamentoLote);
      Log::info("Retorno SAP Ordem Venda Social: ".json_encode($retorno));
      $forn = NGasFornecedores::find($id_fornecedor);
      $cnpj_filial = $recibo->filial->cnpj ?? '';

      return response()->json([
          'vales' => $vales_retorno,
          'recibo' => $recibo,
          'cnpj' => $forn->cpf_cnpj,
          'cnpj_filial' => $cnpj_filial
      ]);
  }
  public function validaValeColigada(Request $request)
  {
    $vales = $request->vales ?? [];
    $id_fornecedor = $request->id_fornecedor;
    $now = Carbon::now()->format('Y-m-d H:i:s');
    $vales_retorno = array();
    $invalidos = array();
    $validos = array();
    $total_credito = 0;
    $recibo = new ReciboFornecedor;
    $idsLoteColigada = NGasLotes::where('id_tipo_vale', 1)->where('vencimento_validacao_revenda', '>=', Carbon::now())->select('id')->get();
    $recibo->id_fornecedor = $id_fornecedor;
    $recibo->save();
    foreach ($vales as $vale) {
      $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLoteColigada)->get();
      if ($vl->count() == 0) {
        $vales_retorno[$vale] = [0, "vale não encontrado em lotes ativos"];
        $invalidos[] = $vale;
      } else {
        $vl = $vl->last();
        if (empty($vl->id_fornecedor_recibo)) {
          $vl->id_fornecedor_recibo = $id_fornecedor;
          $vl->data_fornecedor_recibo = $now;
          $vl->id_recibo_credito_pagamento = $recibo->id;
          $vl->save();
          $vales_retorno[$vale] = [1, "OK;" . $vl->lote->valor_un];
          $total_credito += (float)$vl->lote->valor_un;
          $validos[] = $vale;
        } else {
          $vales_retorno[$vale] = [0, "Vale já utilizado"];
          $invalidos[] = $vale;
        }
      }
    }

    $recibo->valor_gerado = $total_credito;
    $recibo->validados = implode(',', $validos);
    $recibo->qtd_validados = sizeOf($validos);
    $recibo->invalidos = implode(',', $invalidos);
    $recibo->qtd_invalidos = sizeOf($invalidos);
    $recibo->save();
    foreach ($validos as $vale) {
      $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLoteColigada)->get()->first();
      TituloDeCredito::create([
        'senha_aleatoria' => $vale,
        'id_lote' => $vl->lote->id ?? null,
        'id_valegas' => $vl->id,
        'valor' => $vl->lote->valor_un ?? null,
        'id_user' => auth()->user()->id,
        'id_coligada' => auth()->user()->id,
        'id_fornecedor' => $id_fornecedor,
        'id_recibo_fornecedor' => $recibo->id
      ]);
    }

    return response()->json(['cnpj' => $recibo->fornecedor->cpf_cnpj, 'vales' => $vales_retorno, 'recibo' => $recibo]);
  }

  public function emitirNotaDebitoFuncionarios(Request $request)
  {
    try {
      $data_referente = $request->data_referente;
      $data_referente_temporaria = Carbon::createFromFormat("Y-m-d", $data_referente)->endOfMonth()->format('Y-m-d');
      $id_coligada = $request->id_coligada;
      $num_nota = $request->num_nota ?? 1;
      $mes_ref = Carbon::now()->subMonthNoOverflow(1)->format('Y-m-01');

      $now = Carbon::now()->format('Y-m-d H:i:s');
      $min = Carbon::createFromFormat("Y-m-d", Carbon::now()->format('Y-m-25'));
      $max = Carbon::createFromFormat("Y-m-d", Carbon::now()->format('Y-m-31'));

      $cpMin = Carbon::createFromFormat("Y-m-d", $data_referente)->subMonthNoOverflow()->format('Y-m-25');
      $cpMax = Carbon::createFromFormat("Y-m-d", $data_referente)->format('Y-m-25 23:59:59');

      $cpRefMin = Carbon::createFromFormat("Y-m-d", Carbon::now()->format('Y-m-d'));
      $cpRefMax = Carbon::createFromFormat("Y-m-d", $data_referente_temporaria);


      if ($cpRefMin->lt($min)) {
        // return response()->json(["msg"=>"A data inicial não pode ser inferior ao dia 25 do mês anterior"],500);
      }
      if ($cpRefMax->gt($max)) {
        // return response()->json(["msg"=>"A data limite não pode ser superior ao dia 25 do mês corrente"],500);
      }

      if ($num_nota < 5) {
        $rows = ReciboFornecedorFuncionario::where('valor_gerado', '>', '0')
          // ->where('id',173)
          ->where('id_coligada', $id_coligada)
          ->whereNull('id_nota_debito_funcionario')
          ->whereBetween('created_at', [$cpMin, $cpMax])
          ->get();
        // dd($cpMin, $cpMax, $rows,$id_coligada);
        $sumNotas = 0;
        $sumQtds = 0;
        $sumCustos = 0;
        $totalCustoRecibo = [];
        $numsRecibos = '';
        if (count($rows) > 0) {
          foreach ($rows as $row) {
            // $custo = $listaCustos->where('cnpj_cliente',$row->fornecedor->cpf_cnpj)->first();
            $custo = $row->valoresImportacaoRecibo;
            if ($custo->custo >= 0) {
              $delta = (float)$custo->preco_venda - (float)$custo->custo;
              $sumCustos -= (int)$row->qtd_validados * $delta;
              $totalCustoRecibo[$row->id] = ((int)$row->qtd_validados) * $delta;
            }
            $sumNotas += (float)$row->valor_gerado;
            $sumQtds += (int)$row->qtd_validados;
            $numsRecibos .= $row->id . ',';
          }
          $nt = NotaDebitoFuncionarios::where('num_nota_mes', $num_nota)->where('id_coligada', $id_coligada)->where('mes_ref', $mes_ref)->get();
          if ($nt->count() > 0) {
            return response()->json(["msg" => "Já foi emitida nota de débito com este mês de referência para esta coligada"], 500);
          }
          // dd($totalCustoRecibo,$sumCustos,$sumNotas,$sumQtds);
          $numsRecibos = substr($numsRecibos, 0, -1);
          $notaDebito = new NotaDebitoFuncionarios;
          $notaDebito->id_coligada = $id_coligada;
          $notaDebito->mes_ref = $mes_ref;
          $notaDebito->valor_custo = $sumCustos;
          $notaDebito->valor_gerado = $sumNotas + $sumCustos;
          $notaDebito->valor_recibos = $sumNotas;
          $notaDebito->qtd_recibos = $rows->count();
          $notaDebito->num_nota_mes = $num_nota;
          $notaDebito->is_fechamento = false;
          $notaDebito->recibos = $numsRecibos;
          $notaDebito->notas = '';
          $notaDebito->id_user = auth()->user()->id;
          $notaDebito->save();
          $notaDebito->empresa ?? '';
          $notaDebito->empresa->razao_social  ?? '';
          $notaDebito->empresa->cpf_cnpj  ?? '';
          $notaDebito->empresa->estado  ?? '';
          $notaDebito->empresa->municipio  ?? '';
          $notaDebito->empresa->cep  ?? '';
          $notaDebito->empresa->endereco  ?? '';


          ReciboFornecedorFuncionario::where('valor_gerado','>','0')
          ->whereNull('id_nota_debito_funcionario')
          ->where('id_coligada',$id_coligada)
          ->whereBetween('created_at',[$cpMin,$cpMax])
          ->update(['id_nota_debito_funcionario' => $notaDebito->id,'mes_ref_nota_debito'=>$mes_ref,'data_vinculo_nota_debito'=>$now]);

           try{
          $retorno = $this->sapService->criarNotaDebitoFuncionarios(["numero_nota_debito" => $notaDebito->id]);
          Log::info("Retorno SAP Nota Débito Funcionários: ".json_encode($retorno));
        }catch(Exception $e){
          Log::error("Erro ao criar nota de débito no SAP", ['error' => $e->getMessage()]);
        }
          return response()->json($notaDebito,200);
        }else{
          return response()->json(["msg"=>"Não foram encontrados recibos disponíveis neste período, tente novamente usando outro filtro"],500);
        }
      } else {
        if ($num_nota >= 6) {
          return response()->json(["msg" => "Numero da nota não pode ser superior a 5"], 500);
        }
        //Fazer funcao checagem do dia 25, em caso de FDS ou feriado, postergar próximo dia úlil #TODO
        $notas = '';
        $recibos = '';
        $vales = ''; #não sei se precisa, mas vou deixar aqui pro caso de ser necesário
        $valor_total = 0;
        $qtd_recibos = 0;
        $nds = NotaDebitoFuncionarios::where(['mes_ref' => $mes_ref])->whereIn('num_nota_mes', [1, 2, 3, 4])->whereNull('id_nota_fechamento')->get();
        if ($nds->count() == 0)
          return response()->json(["msg" => "Mês de referência sem notas encontradas. $mes_ref"], 500);
        // elseif($nds->count()<4)
        //   return response()->json(["msg"=>"São necessárias 4 notas no mês antes de emitir a nota de fechamento. ".$nds->count()." encontradas"],500);
        //
        foreach ($nds as $ord => $nd) {
          $recibos .= $nd->recibos;
          $notas .= $nd->id;
          if ($ord <= 3 && !empty($nds[$ord + 1])) {
            $recibos .= ',';
            $notas .= ',';
          }
          $valor_total += (float)$nd->valor_gerado;
          $qtd_recibos += (int)$nd->qtd_recibos;
        }
        $nota_fechamento = new NotaDebitoFuncionarios([
          'data_inclusao_fechamento' => Carbon::now(),
          'fechamento_disponivel' => 0,
          'mes_ref' => $mes_ref,
          'valor_gerado' => $valor_total,
          'qtd_recibos' => $qtd_recibos,
          'num_nota_mes' => 5,
          'is_fechamento' => 1,
          'recibos' => $recibos,
          'notas' => $notas,
          'id_user' => auth()->user()->id
        ]);
        $nota_fechamento->save();
        foreach ($nds as $ord => $nd) {
          $nd->id_nota_fechamento = $nota_fechamento->id;
          $nd->fechamento_disponivel = 0;
          $nd->data_inclusao_fechamento = Carbon::now();
          $nd->save();
        }
        $data = [
          'nota_fechamento' => $nota_fechamento
        ];

        return response()->json($data,200);
      }
    } catch (Exception $e) {
      return response()->json("Erro ao obter dados.. " . $e->getMessage(), 500);
    }
  }

  public function consultaTipoBaixaVales(Request $request)
  {
    $vales = $request->vales ?? [];
    try {
      if (sizeOf($vales) == 0)
        throw new Exception("Lista de vales vazia");

      $idsLote = NGasLotes::where('id_tipo_vale', 4)
        ->where('vencimento_validacao_revenda', '>=', Carbon::now())
        ->select('id')->get();

      $saida = [];
      foreach ($vales as $vale) {
        $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLote)->get();
        if ($vl->count() == 0) {
          $saida[$vale] = "Vale não encontrado em lotes funcionários ativos";
          continue;
        }
        $vl = $vl->first();
        $saida[$vale] = $vl->lote->empresa->tipo_baixa ?? 'Não encontrada tipo de baixa para esta empresa';
      }
      return $saida;
    } catch (Exception $e) {
      return response()->json("Erro ao obter dados.. " . $e->getMessage(), 500);
    }
  }

  public function validaValeFuncionario(Request $request)
  {
    $vales = $request->vales ?? [];
    // $id_coligada =  $request->id_coligada;
    $id_filial =  $request->id_filial;
    $nf =  $request->nf;
    $id_fornecedor = $request->id_fornecedor;
    // $id_empresa = $request->lote->id_empresa;
    $filial = empty($request->filial) ? 1 : $request->filial;
    $now = Carbon::now()->subMonthNoOverflow(1)->format('Y-m-d H:i:s');
    $start_now = Carbon::now()->subMonthNoOverflow(1)->firstOfMonth()->format('Y-m-d');
    $dia = Carbon::now()->subMonthNoOverflow(1)->firstOfMonth()->format('d');
    $end_now = Carbon::now()->subMonthNoOverflow(1)->endOfMonth()->format('Y-m-d');
    $vales_retorno = array();
    $validos = array();
    $invalidos = array();
    $validosColig = array();
    $validosColig = array();
    $total_credito = 0;
    $total_creditoColig = [];

    $idsLote = NGasLotes::where('id_tipo_vale', 4)
      ->where('vencimento_validacao_revenda', '>=', Carbon::now())
      // ->where('id_empresa',$id_coligada)
      // ->where('id_filial',$id_filial)
      ->select('id')->get();

    $forn = NGasFornecedores::find($id_fornecedor);
    $valor_un = 0;
    #Obter Valor unitário para este fornecedor + mes_referencia
    try {
      $cargas_ativas = ImportacaoCarga::select('id')->where('status', 1)->get();

      $vals = ImportacaoValores::where('mes_ano', '>=', $start_now)
        ->whereIn('id_carga', $cargas_ativas)
        ->where('mes_ano', '<=', $end_now)
        ->where('cnpj_cliente', $forn->cpf_cnpj)
        ->get();
      if ($vals->count() == 0)
        return response()->json(['msg' => "Data de referência não encontrada para este fornecedor"], 500);

      $val = $vals->last();
      if ($val->carga->status == 0)
        return response()->json(['msg' => "A carga desta data de referência está inativa"], 500);

      $valor_un = (float)$val->taxa_entrega + (float)$val->preco_venda;
    } catch (\Exception $e) {
      return response()->json(['msg' => "Não foi possível obter o valor " . $e->getMessage()]);
    }
    $vlsColig = [];
    foreach ($vales as $vale) {
      $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLote)
        ->whereNull('id_recibo_credito_pagamento')->get();
      if ($vl->count() == 0) {
        $vales_retorno['invalidos'][$vale] = [0, "Vale não encontrado em lotes ativos"];
        $invalidos[] = $vale;
      } else {
        $vl = $vl->last();
        if (empty($vl->id_recibo_credito_pagamento)) {
          $vlsColig[$vl->lote->empresa->id][] = $vale;
          $vl->id_fornecedor_recibo = $id_fornecedor;
          $vl->data_fornecedor_recibo = $now;
          $vl->save();
          $vales_retorno[$vl->lote->empresa->id][$vale] = [1, "OK;" . $valor_un];
          $total_credito += (float)$valor_un;

          $validos[] = $vale;
          $validosColig[$vl->lote->empresa->id][] = $vale;
          if (empty($total_creditoColig[$vl->lote->empresa->id])) {
            $total_creditoColig[$vl->lote->empresa->id] = $valor_un;
          } else {
            $total_creditoColig[$vl->lote->empresa->id] += $valor_un;
          }
        } else {
          $vales_retorno['invalidos'][$vale] = [0, "Vale já utilizado"];
          $invalidos[] = $vale;
          $invalidosColig[$vl->lote->empresa->id][] = $vale;
        }
      }
    }
    $recibosOut = [];
    if (sizeOf($vlsColig) > 0) {
      foreach ($vlsColig as $coligada => $vales) {
        if (empty($invalidosColig[$coligada])) {
          $invalidosColig[$coligada] = [];
        }
        $recibo = new ReciboFornecedorFuncionario();
        $recibo->id_fornecedor = $id_fornecedor;
        $recibo->id_filial = $filial;
        $recibo->nf = $nf;
        $recibo->id_coligada = $coligada;
        $recibo->valor_gerado = $total_creditoColig[$coligada];
        $recibo->validados = implode(',', $validosColig[$coligada]);
        $recibo->qtd_validados = sizeOf($validosColig[$coligada]);
        $recibo->invalidos = implode(',', $invalidosColig[$coligada]);
        $recibo->qtd_invalidos = sizeOf($invalidosColig[$coligada]);
        $recibo->id_importacao_valores = $val->id;
        $recibo->save();
        $recibosOut[$coligada][] = $recibo;
        foreach ($vales as $vale) {
          $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLote)->get();
          if ($vl->count() > 0) {
            $vl = $vl->last();
            $vl->id_recibo_credito_pagamento = $recibo->id;
            $vl->save();
          }
        }
      }
    }
    foreach ($validos as $vale) {
      $vl = NGasValeGasFase2::where('senha_aleatoria', $vale)->whereIn('id_lote', $idsLote)->get()->first();
      TituloFuncionario::create([
        'senha_aleatoria' => $vale,
        'id_lote' => $vl->lote->id ?? null,
        'id_valegas' => $vl->id,
        'valor' => $valor_un ?? null,
        'id_user' => auth()->user()->id,
        'id_fornecedor' => $id_fornecedor,
        'id_recibo_fornecedor' => $vl->reciboFuncionarios->id
      ]);
    }
    $cnpj_filial = '';
    if (!empty($recibo->filial)) {
      Log::info($recibo->filial);
      $cnpj_filial = $recibo->filial->cnpj;
      $data = [];
      foreach ($recibosOut as $colig => $recs) {
        $dt = [];
        foreach ($recs as $ctr => $rec) {
          $dt['rec'] = $rec;
          $dt['cnpj'] = $rec->fornecedor->cpf_cnpj;
          $dt['vales'] = $vales_retorno[$colig];
          $dt['invalidos'] = $rec->invalidos;
          $dt['coligada'] = $rec->coligada;
          $dt['taxa_entrega'] = (float)$val->taxa_entrega;
          $dt['preco_vendaa'] = (float)$val->preco_venda;
          $dt['cnpj_filial'] = $cnpj_filial;
          $dt['id_filial'] = $rec->filial->id;
        }
        $dt['invalidos'] = $vales_retorno['invalidos'] ?? '';
        array_push($data, $dt);
      }
      // array_push($data,$dt);

    } else {
      $data['invalidos'] = $vales_retorno['invalidos'];
    }

    return response()->json($data);
  }

  public function validaValeFuncionarioV2(Request $request)
  {
      $vales = $request->vales ?? [];
      $id_filial = $request->id_filial;
      $nf = $request->nf;
      $id_fornecedor = $request->id_fornecedor;
      $filial = empty($request->filial) ? 1 : $request->filial;

      $now = Carbon::now()->subMonthNoOverflow(1)->format('Y-m-d H:i:s');
      $start_now = Carbon::now()->subMonthNoOverflow(1)->firstOfMonth()->format('Y-m-d');
      $end_now = Carbon::now()->subMonthNoOverflow(1)->endOfMonth()->format('Y-m-d');

      $vales_retorno = [];
      $validos = [];
      $idsValidados = [];
      $invalidos = [];
      $validosColig = [];
      $invalidosColig = [];
      $total_credito = 0;
      $total_creditoColig = [];

      $idsLote = NGasLotes::where('id_tipo_vale', 4)
          ->where('vencimento_validacao_revenda', '>=', Carbon::now())
          ->pluck('id');

      $forn = NGasFornecedores::find($id_fornecedor);
      if (!$forn) {
          return response()->json(['msg' => "Fornecedor não encontrado"], 400);
      }

      # Obter valor unitário
      try {
          $cargas_ativas = ImportacaoCarga::select('id')->where('status', 1)->get();
          $vals = ImportacaoValores::whereBetween('mes_ano', [$start_now, $end_now])
              ->whereIn('id_carga', $cargas_ativas)
              ->where('cnpj_cliente', $forn->cpf_cnpj)
              ->get();

          if ($vals->count() == 0) {
              return response()->json(['msg' => "Data de referência não encontrada para este fornecedor"], 500);
          }

          $val = $vals->last();
          if ($val->carga->status == 0) {
              return response()->json(['msg' => "A carga desta data de referência está inativa"], 500);
          }

          $valor_un = (float)$val->taxa_entrega + (float)$val->preco_venda;
      } catch (\Exception $e) {
          return response()->json(['msg' => "Não foi possível obter o valor: " . $e->getMessage()], 500);
      }

      $vlsColig = [];
      foreach ($vales as $valeObj) {
          $idVale = $valeObj['id'] ?? null;
          $senhaAleatoria = $valeObj['senha_aleatoria'] ?? null;

          if (!$idVale || !$senhaAleatoria) {
              $vales_retorno['invalidos'][] = [$idVale, "Formato inválido de vale"];
              continue;
          }

          $vl = NGasValeGasFase2::where('id', $idVale)
              ->whereIn('id_lote', $idsLote)
              ->first();

          if (!$vl) {
              $vales_retorno['invalidos'][$senhaAleatoria] = [0, "Vale não encontrado em lotes ativos"];
              $invalidos[] = $senhaAleatoria;
              continue;
          }

          if (empty($vl->id_recibo_credito_pagamento)) {
              $coligadaId = $vl->lote->empresa->id;

              $vlsColig[$coligadaId][] = $idVale;
              $vl->id_fornecedor_recibo = $id_fornecedor;
              $vl->data_fornecedor_recibo = $now;
              $vl->save();

              $vales_retorno[$coligadaId][$senhaAleatoria] = [1, "OK;" . $valor_un];
              $total_credito += $valor_un;

              $validos[] = $senhaAleatoria;
              $idsValidados[] = $idVale;
              $validosColig[$coligadaId][] = $senhaAleatoria;

              $total_creditoColig[$coligadaId] = ($total_creditoColig[$coligadaId] ?? 0) + $valor_un;
          } else {
              $coligadaId = $vl->lote->empresa->id;
              $vales_retorno['invalidos'][$senhaAleatoria] = [0, "Vale já utilizado"];
              $invalidos[] = $senhaAleatoria;
              $invalidosColig[$coligadaId][] = $senhaAleatoria;
          }
      }
      # Gerar recibos
      $recibosOut = [];
      if (count($vlsColig) > 0) {
          foreach ($vlsColig as $coligada => $valesColig) {
              if (empty($invalidosColig[$coligada])) {
                  $invalidosColig[$coligada] = [];
              }
              $recibo = new ReciboFornecedorFuncionario();
              $recibo->id_fornecedor = $id_fornecedor;
              $recibo->id_filial = $filial;
              $recibo->nf = $nf;
              $recibo->id_coligada = $coligada;
              $recibo->valor_gerado = $total_creditoColig[$coligada];
              $recibo->validados = implode(',', $validosColig[$coligada]);
              $recibo->qtd_validados = count($validosColig[$coligada]);
              $recibo->invalidos = implode(',', $invalidosColig[$coligada]);
              $recibo->qtd_invalidos = count($invalidosColig[$coligada]);
              $recibo->id_importacao_valores = $val->id;
              $recibo->save();

              $recibosOut[$coligada][] = $recibo;

              foreach ($valesColig as $idVale) {
                  $vl = NGasValeGasFase2::where('id', $idVale)
                      ->whereIn('id_lote', $idsLote)
                      ->first();
                  if ($vl) {
                      $vl->id_recibo_credito_pagamento = $recibo->id;
                      $vl->save();
                  }
              }
          }
      }

      # Criar títulos
      foreach ($idsValidados as $idVale) {
          $titulo = TituloFuncionario::where('id_valegas', $idVale)
              ->get();
          $vl = NGasValeGasFase2::where('id', $idVale)->first();

          if ($titulo->count() == 0) {
              TituloFuncionario::create([
                  'senha_aleatoria' => $vl->senha_aleatoria,
                  'id_lote' => $vl->lote->id ?? null,
                  'id_valegas' => $vl->id,
                  'valor' => $valor_un ?? null,
                  'id_user' => auth()->user()->id,
                  'id_fornecedor' => $id_fornecedor,
                  'id_recibo_fornecedor' => $vl->reciboFuncionarios->id ?? null
              ]);
          }else{
              Log::info("Título já existe para vale id: $idVale");
              foreach($titulo as $t){
                 $t->id_recibo_fornecedor = $vl->reciboFuncionarios->id ?? null;
                 $t->save();
              }
          }
      }

      # Montar resposta
      $data = [];
      if (!empty($recibo->filial)) {
          $cnpj_filial = $recibo->filial->cnpj;
          foreach ($recibosOut as $colig => $recs) {
              foreach ($recs as $rec) {
                  $data[] = [
                      'rec' => $rec,
                      'cnpj' => $rec->fornecedor->cpf_cnpj,
                      'vales' => $vales_retorno[$colig] ?? [],
                      'invalidos' => $rec->invalidos,
                      'coligada' => $rec->coligada,
                      'taxa_entrega' => (float)$val->taxa_entrega,
                      'preco_venda' => (float)$val->preco_venda,
                      'cnpj_filial' => $cnpj_filial,
                      'id_filial' => $rec->filial->id,
                  ];

                  try{
                    $retorno = $this->sapService->criarNotaCreditoFuncionarios(["id_recibo" => $rec->id]);
                    Log::info("Retorno SAP Ordem Venda Social: ".json_encode($retorno));
                  }
                  catch(\Exception $e){
                    Log::error("Erro ao criar nota de crédito no SAP para recibo id: ".$rec->id." - ".$e->getMessage());
                  }

              }
          }
      } else {
          $data['invalidos'] = $vales_retorno['invalidos'] ?? [];
      }

      return response()->json($data);
  }


  public function novaNotaDebito(Request $request)
  {
    $lote = NGasLotes::find($request->id_lote);
    if (!empty($lote->notaDebito->id)) {
      $nota = $lote->notaDebito;
    } else {
      $nota = new NotaDeDebito;
      $nota->id_lote = $lote->id;
      $nota->centro_nome = $lote->empresa->nome  ?? '';
      $nota->endereco = $lote->empresa->endereco  ?? '';
      $nota->municipio = $lote->empresa->municipio  ?? '';
      $nota->cnpj = $lote->empresa->cpf_cnpj  ?? '';
      $nota->cep = $lote->empresa->cep  ?? '';
      $nota->insc_estadual = $lote->empresa->inscricao_estadual  ?? '';
      $nota->quantidade = $lote->total_registros;
      $nota->valor_unitario = $lote->valor_un;
      $nota->valor_total = $lote->valor_total_lote;
      $nota->valor_extenso = Extenso::converte($lote->valor_total_lote);
      $nota->justificativa = $request->observacao ?? $lote->observacao_ebs;
      $nota->save();
    }
    return response()->json($nota);
  }

  public function novoReciboSocial(Request $request)
  {
    $lt = $request->id_lote;
    $lote = NGasLotes::with('filial')->find($lt);
    if (!empty($lote->notaSocial->id)) {
      $fs = NGasValeGasFase2::where('id_lote', $lote->id)->get()->first()->cod_seq;
      $ls = NGasValeGasFase2::where('id_lote', $lote->id)->get()->last()->cod_seq;
      $nota = $lote->notaSocial;
    } else {
      $nota = new NGasNotasSociais();
      $nota->id_lote = $lote->id;
      $nota->centro_nome = $lote->empresa->nome ?? '';
      $nota->endereco = $lote->empresa->endereco ?? '';
      $nota->municipio = $lote->empresa->municipio ?? '';
      $nota->cnpj = $lote->empresa->cpf_cnpj ?? '';
      $nota->cep = $lote->empresa->cep ?? '';
      $nota->insc_estadual = $lote->empresa->inscricao_estadual ?? '';
      $nota->quantidade = $lote->total_registros;
      $nota->valor_unitario = $lote->valor_un;
      $nota->valor_total = $lote->valor_total_lote;
      $nota->valor_extenso = Extenso::converte($lote->valor_total_lote);
      $nota->justificativa = $request->observacao ?? $lote->observacao_ebs;
      $nota->save();
      $fs = NGasValeGasFase2::where('id_lote', $lote->id)->get()->first()->cod_seq;
      $ls = NGasValeGasFase2::where('id_lote', $lote->id)->get()->last()->cod_seq;
    }
    $vls = NGasValeGasFase2::where('id_lote', $lt)->select('senha_aleatoria')->get();
    $imp = null;
    if ($vls->count() > 0)
      $imp = $vls->implode('senha_aleatoria', ',');
    return response()->json(['imp' => $imp, 'nota' => $nota, 'lote' => $lote, 'max_min' => "$fs A $ls"]);
  }

  public function downloadNgasLote(Request $request)
  {
    $lote = NGasLotes::find($request->id_lote);
    $venc = $lote->data_vencimento;
    $valor_un = $lote->valor_un;
    $obj = $lote->exportarCsvGrafica();
    $saida = "codigo;vencimento;valor;numero_do_vale;numero_lote;nome_lote\r\n";
    foreach ($obj as $ob) {
      $saida .= $ob['cod_seq'] . ";" . explode(" ", $venc)[0] . ";" . $valor_un . ";" . $ob['senha_aleatoria'] . ";" . $lote->id . ";" . $lote->nome_lote . "\r\n";
    }
    return response()->attachment($saida);
  }

  public function csvLote(Request $request)
  {
    $lote = NGasLotes::find($request->id_lote);
    $dt_venc = $lote->data_vencimento;
    $valor_un = $lote->valor_un;
    $obj = $lote->exportarCsvGrafica();
    $saida = "codigo;vencimento;valor;numero_do_vale;numero_lote;nome_lote\r\n";
    if (sizeOf($obj) < 100000) {
      foreach ($obj as $ob) {
        // dd($ob);
        $saida .= $ob['cod_seq'] . ";" . explode(" ", $dt_venc)[0] . ";" . $valor_un . ";" . $ob['senha_aleatoria'] . ";" . $lote->id . ";" . $lote->nome_lote . "\r\n";
      }
    } else {
      $i = 0;
      foreach ($obj as $ob) {
        $i++;
        $saida .= $ob['cod_seq'] . ";" . explode(" ", $dt_venc)[0] . ";" . $valor_un . ";" . $ob['senha_aleatoria'] . ";" . $lote->id . ";" . $lote->nome_lote . "\r\n";
        if ($i == 1000) break;
      }
    }

    //  return response()->attachment($saida);
    $data = [
      'csv' => $saida,
      'url' => env('URL_DOWNLOAD_VALEGAS') . $request->id_lote
      // 'url' => 'http://localhost:8000/api/v1/downloadNgasLote?id_lote=' . $request->id_lote
      // 'url' => 'http://bkendngashomolog.wiserdev.com.br/api/v1/downloadNgasLote?id_lote=' . $request->id_lote
    ];
    return response()->json($data);
  }
  public function novoLote(Request $request)
  {
    // Checar se existe qtd (criação), caso contrário capturar arquivo (importação)
    $qtd = $request->qtd_vales ?? null;
    // dd($request->all());
    if (!empty($qtd)) {
      // Criar novo lote


      $valor_total = empty($request->valor_total_lote) ? (float)$request->valor_un * (int)$qtd : $request->valor_total_lote ?? 0;
      $valor_un = empty($request->valor_un) ? (float)$request->valor_total_lote / (int)$qtd  : $request->valor_un ?? 0;


      $lote = new \App\NGas\NGasLotes;
      $lote->nome_lote = $request->nome_lote;
      $lote->id_empresa = $request->id_empresa;
      $lote->id_filial = $request->id_filial;
      $lote->id_tipo_vale = $request->id_tipo_vale;
      $lote->id_user = auth()->user()->id;
      $lote->total_registros = $qtd;
      $lote->valor_un = $valor_un;
      $lote->data_vencimento = $request->vencimento . ' 23:59:59';
      $lote->vencimento_validacao_revenda = $request->vencimento_validacao_revenda . ' 23:59:59';
      $lote->valor_total_lote = $valor_total;
      $lote->save();
    } else {
      // Procurar por arquivo antes de criar o lotes
      $name = uniqid(date('HisYmd'));
      $extension = $request->arquivo->extension();
      $nameFile = "{$name}.{$extension}";
      $nome_antigo = "{$request->arquivo->getClientOriginalName()}.{$request->arquivo->getClientOriginalExtension()}";
      $upload = $request->arquivo->storeAs('uploads', $nameFile);
      $file = Storage::get($upload);
      $qtd = explode("\r\n", $file);
      $qtdRegistros = 0;
      foreach ($qtd as $ctr => $q) {
        $q = str_replace('"', "", $q);
        if ($q == "senha_aleatoria" || $q == "numerovale" || $q == "" || empty($q)) {
          continue;
        } else {
          $qtdRegistros++;
        }
      }
      // dd($qtdRegistros);
      // $qtd = sizeOf($qtd) - 1;

      $valor_total = empty($request->valor_total_lote) ? (float)$request->valor_un * $qtdRegistros : $request->valor_total_lote ?? 0;
      $valor_un = empty($request->valor_un) ? (float)$request->valor_total_lote / $qtdRegistros : $request->valor_un ?? 0;

      $lote = new \App\NGas\NGasLotes;
      $lote->nome_lote = $request->nome_lote;
      $lote->id_empresa = $request->id_empresa;
      $lote->id_filial = $request->id_filial;
      $lote->id_tipo_vale = $request->id_tipo_vale;
      $lote->id_user = auth()->user()->id;
      $lote->total_registros = $qtdRegistros;
      $lote->valor_un = $valor_un;
      $lote->data_vencimento = $request->vencimento;
      $lote->vencimento_validacao_revenda = $request->vencimento_validacao_revenda;
      $lote->valor_total_lote = $valor_total;
      $lote->nome_antigo_arquivo = $nome_antigo;
      $lote->arquivo = $nameFile;
      $lote->save();
      // dd($upload);
      // dd($request->all());

    }
    return response()->json($lote, 200);
  }
  public function detalhesVale(Request $request)
  {
    $sequencial = !empty($request->sequencial) ? $request->sequencial : '';
    $numero_vale = !empty($request->numero_vale) ? $request->numero_vale : '';
    $id_lote = !empty($request->id_lote) ? $request->id_lote : '';
    $id_recibo = !empty($request->id_recibo) ? $request->id_recibo : '';
    $qv = NGasValeGasFase2::query();
    if (!empty($sequencial)) {
      $qv->where('cod_seq', $sequencial);
    }
    if (!empty($numero_vale)) {
      $qv->where('senha_aleatoria', $numero_vale);
    }
    if (!empty($id_lote)) {
      $qv->where('id_lote', $id_lote);
    }
    if (!empty($id_recibo)) {
      $qv->where('id_recibo_credito_pagamento', $id_recibo);
    }
    $qv = $qv->with(['fornecedor', 'fornecedorRecibo'])->get();

    if ($qv->count() == 0) {
      return response()->json([], 200);
    }

    foreach ($qv as $item) {
      $item->recibo = $item->recibo() ?? null;
      $item->fornecedor = $item->fornecedorRecibo ?? null;
    }


    return response()->json($qv, 200);
  }

  public function redefinirSenha(Request $request)
  {
    $email = $request->email;
    $user = User::where('email', $email)->get();
    if ($user->count() > 0) {
      $user = $user->first();
      if (empty($user->pass_reset)) {
        $hash = \Hash::make('novaSenha');
        $user->pass_reset = $hash;
        $user->save();
      }
      return response()->json(['msg' => 'E-mail enviado', 'token' => $user->pass_reset], 200);
    } else {
      return response()->json(['msg' => 'E-mail não encontrado'], 200);
    }
  }

  public function setarNovaSenha(Request $request)
  {
    $token = $request->token;
    if (!empty($token)) {
      $user = User::where('pass_reset', $token)->get();
      if ($user->count() > 0) {
        $user = $user->first();
        $user->password = $request->nova_senha;
        $user->pass_reset = '';
        $user->save();
        return response()->json(['msg' => 'Senha redefinida com sucesso'], 200);
      } else {
        return response()->json(['msg' => 'Token inexistente ou já utilizado.'], 200);
      }
    }
  }

  public function getChatMessages(Request $request)
  {
    $contato = $request->contato;
    $chat_ativo = Chat::where(['contato' => $contato, 'status' => 1, 'id_cliente' => 8])->get();
    if ($chat_ativo->count() > 0) {
      $msgs = Msg::whereIn('id_chat', $chat_ativo)->get();
      $jsonCode = 200;
    }
    return response()->json($msgs ?? '', $jsonCode ?? 204);
  }

  public function consultarCodigo(Request $request)
  {
    $cod = $request->cod;
    $cod_seq = $request->seq;
    $vg = NGasValeGasFase2::where(['senha_aleatoria' => $cod, 'cod_seq' => $cod_seq])->where('data_validade', '>=', Carbon::now())->get();

    // if($vg->count()>0){
    //     $jsonCode = 200;
    // }
    return response()->json($vg ?? null, 200);
  }
  public function consultarSeq(Request $request)
  {
    $cod = $request->cod;
    $id = (int)substr($cod, -8);
    $vg = NGasValeGasFase2::where(['id' => $id])->get();
    if ($vg->count() > 0) {
      $jsonCode = 200;
    }
    return response()->json($vg ?? null, $jsonCode ?? 204);
  }

  public function consultarCnpj(Request $request)
  {
    $cnpj = $request->cnpj;
    $forns = NGasFornecedores::where(['cpf_cnpj' => $cnpj])->get();
    if ($forns->count() > 0) {
      $forn = $forns->first();
      $jsonCode = 200;
    }
    return response()->json($forn ?? null, $jsonCode ?? 204);
  }

  public function consumirCodigo(Request $request)
  {
    $cod = $request->cod;
    $cod_seq = $request->seq;
    $cnpj = $request->cnpj;
    $ebs = $request->ebs;
    $vg = NGasValeGasFase2::where(['senha_aleatoria' => $cod, 'cod_seq' => $cod_seq, 'is_disponivel' => 1])->where('data_validade', '>=', Carbon::now())->get();
    $forn = NGasFornecedores::where(['cpf_cnpj' => $cnpj, 'id_ebs' => $ebs])->get();
    if ($vg->count() > 0 && $forn->count() > 0) {
      $vg = $vg->first();
      $forn = $forn->first();
      $vg->is_disponivel = 0;
      $vg->data_consumo = Carbon::now()->format('Y-m-d H:i:s');
      $vg->id_fornecedor_consumo = $forn->id;

      $vg->save();

      $log = new NGasLogs();
      $log->id_valegas = $vg->id;
      $log->id_fornecedor = $forn->id;
      $log->save();
      $vg->log = $log->id;
      $retJson = 200;
    }
    return response()->json($vg ?? null, $retJson ?? 204);
  }
  public function consumirSeq(Request $request)
  {
    $cod = $request->cod;
    $id = (int)substr($cod, -8);
    $cnpj = $request->cnpj;
    $ebs = $request->ebs;
    $vg = NGasValeGasFase2::where(['id' => $id, 'is_disponivel' => 1])->get();
    $forn = NGasFornecedores::where(['cpf_cnpj' => $cnpj, 'id_ebs' => $ebs])->get();
    if ($vg->count() > 0 && $forn->count() > 0) {
      $vg = $vg->first();
      $forn = $forn->first();
      $vg->is_disponivel = 0;
      $vg->data_consumo = Carbon::now()->format('Y-m-d H:i:s');
      $vg->id_fornecedor_consumo = $forn->id;
      $vg->save();

      $log = new NGasLogs();
      $log->id_valegas = $vg->id;
      $log->id_fornecedor = $forn->id;
      $log->save();
      $vg->log = $log->id;
      $retJson = 200;
    }
    return response()->json($vg ?? null, $retJson ?? 204);
  }

  public function msgNGas(Request $request)
  {
    $obj = [
      'mensagem' => $request->mensagem,
      'contato' => $request->contato
    ];
    $msg = $obj['mensagem'];
    $contato = $obj['contato'];
    $data_msg = Carbon::now();
    $nome_perfil = ""; #$obj->message->from->first_name .  " "  . ($obj->message->from->last_name ?? '');
    $plataforma = 2;
    $int_req = new \Illuminate\Http\Request();
    $int_req->replace(
      [
        'msg' => $msg,
        'contato' => $contato,
        'data_msg' => $data_msg,
        'nome_perfil' => $nome_perfil,
        'plataforma' => $plataforma,
        'operacao' => 8,
        'isChatSite' => 1
      ]
    );
    $msgCtr = new MsgController;
    $ret_fim = $msgCtr->rcivMsg($int_req);
    return response()->json($ret_fim);
  }
  public function atualizarNotaFiscal($id, Request $request)
  {
    try {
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

    $tipo = $request->tipo;

    $log = new LogsRecibo();

    switch ($tipo) {
      case 'funcionario':
        $notaFiscal = ReciboFornecedorFuncionario::whereId($id)->first();
        if(auth()->user()->perfil->descricao != 'ADMIN') {
          throw new AuthorizationException();
        }
        $log->recibo_fornecedor_funcionarios_id = $notaFiscal->id;
        break;
      case 'social':
        $notaFiscal = ReciboFornecedorSocial::whereId($id)->first();
        $log->recibo_fornecedor_social_id = $notaFiscal->id;
        break;
      case 'coligado':
        $notaFiscal = ReciboFornecedor::whereId($id)->first();
        $log->recibo_fornecedor_valegas_id = $notaFiscal->id;
        break;
    }

    if (!$notaFiscal)
      return response()->json(['error' => 'Nota Fiscal não encontrada'], 404);

    $log->coluna = 'nf';
    $log->antigo = $notaFiscal->nf;
    $log->novo = $request->nf;
    $log->ip = request()->ip();
    $log->user_id = auth()->id();

    $notaFiscal->update($request->all());

    $log->save();

    return response()->json($notaFiscal);
    } catch (AuthorizationException $authEx) {
      return response()->json([
        'success' => false,
        'message' => 'Você não tem permissão para executar esta ação.'
      ], 403);
    } catch (\Throwable $e) {

      return response()->json([
        'success' => false,
        'message' => 'Erro ao editar recibo',
        'error'   => $e->getMessage()
      ], 500);
    }
  }



  public function preValidacaoValeGas(Request $request){
    $senha_aleatoria = $request->senha_aleatoria;
    $id_tipo_vale = $request->tipo_vale;

    $vales = $this->getValesPorSenhaTipoVale($senha_aleatoria, $id_tipo_vale);

    if($vales->count()==0)
      return response()->json(['msg'=>"Vale nao encontrado ou vencido"],400);

    if($vales->count()>1){
      $vales = $this->conferirTitulosEVales($senha_aleatoria, $id_tipo_vale,$vales);
      return response()->json(['msg'=>"Mais de um vale encontrado, selecione o desejado",'vales'=>$vales], 200);
    }
     $vales = $vales->where('id_recibo_credito_pagamento',null);
     if($vales->count()==0)
      return response()->json(['msg'=>"Vale ja utilizado"],400);
    return response()->json(['msg'=>"Vale encontrado",'vale'=>$vales->first()],200);
  }

  private function conferirTitulosEVales($senha_aleatoria, $id_tipo_vale,$valesEntrada=null){
    switch($id_tipo_vale){
      case 2: //Social
        $titulos = TituloSocial::where('senha_aleatoria',$senha_aleatoria)
                  ->get();
        $vales   = NGasValeGasFase2::where('senha_aleatoria',$senha_aleatoria)
                  ->whereNotNull('id_recibo_credito_pagamento')
                  ->whereHas('lote',function($q){
                    $q->where('id_tipo_vale',2);
                  })
                  ->get();

        foreach ($titulos as $titulo) {
            $valeCorreto = $vales->where('senha_aleatoria', $titulo->senha_aleatoria)->where('id_recibo_credito_pagamento', $titulo->id_recibo_fornecedor);
            if($valeCorreto->count()>0){
                $valeCorreto = $valeCorreto->first();
                if( $titulo->id_valegas != $valeCorreto->id)
                {
                    Log::warning("Título {$titulo->id} estava com id_valegas incorreto ({$titulo->id_valegas}), ajustado para {$valeCorreto->id}");
                    $titulo->id_valegas = $valeCorreto->id;
                    $titulo->id_lote = $valeCorreto->id_lote;
                    $titulo->save();
                }
            }

        }

        $valesNaoAssociados = $vales->filter(function($vale) use ($titulos) {
          return !$titulos->contains('id_valegas', $vale->id);
        });
        if($valesNaoAssociados->count()>0){
          foreach($valesNaoAssociados as $vale){
            $vale->id_recibo_credito_pagamento = null;
            $vale->id_fornecedor_recibo = null;
            $vale->data_fornecedor_recibo = null;
            $vale->save();
            Log::info("Vale {$vale->senha_aleatoria} desvinculado do recibo {$vale->id_recibo_credito_pagamento}" );

          }
          $valesEntrada = $this->getValesPorSenhaTipoVale($senha_aleatoria, $id_tipo_vale);

        }
        return $valesEntrada;
      case 4: //Funcionario
        // $titulo = TituloFuncionario::where('senha_aleatoria',$senha_aleatoria)
        //           ->whereNull('id_recibo_fornecedor')
        //           ->get();
        // $vales   = NGasValeGasFase2::where('senha_aleatoria',$senha_aleatoria)
        //           ->whereNull('id_recibo_credito_pagamento')
        //           ->whereHas('lote',function($q){
        //             $q->where('id_tipo_vale',4);
        //           })
        //           ->get();
          return $valesEntrada;

      default:
        return $valesEntrada;

    }
  }

  private function getValesPorSenhaTipoVale($senha_aleatoria, $id_tipo_vale){
    return NGasValeGasFase2::where('senha_aleatoria',$senha_aleatoria)
                  ->whereHas('lote',function($q) use ($id_tipo_vale) {
                    $q->where('id_tipo_vale',$id_tipo_vale);
                    $q->where('vencimento_validacao_revenda','>=',Carbon::now());
                  })
                  ->select('id','senha_aleatoria','cod_seq','id_lote','id_recibo_credito_pagamento','id_fornecedor_recibo','data_fornecedor_recibo')
                  ->get();
  }


  public function getById($id, Request $request)
  {
    $tipo = $request->tipo;
    switch ($tipo) {
      case 'funcionario':
        $notaFiscal = ReciboFornecedorFuncionario::whereId($id)->first();
        break;
      case 'social':
        $notaFiscal = ReciboFornecedorSocial::whereId($id)->first();
        break;
      case 'coligado':
        $notaFiscal = ReciboFornecedor::whereId($id)->first();
        break;
    }

    return response()->json($notaFiscal);
  }


  public function excluirReciboFuncionario(Request $request)
  {
      $request->validate([
          'id' => 'required|integer|exists:recibo_fornecedor_funcionarios,id',
      ]);
      $recibo = ReciboFornecedorFuncionario::find($request->id);
      if (!empty($recibo->id_nota_debito_funcionario)) {
          return response()->json([
              'error' => 'Recibo vinculado a nota de débito, não pode ser excluído. Entre em contato com o suporte.'
          ], 400);
      }
      DB::beginTransaction();
      try
        {
          $idPerfil = Auth::user()->id_perfil;
          if($idPerfil == null ||$idPerfil != 1)
            throw new \Exception("Usuário sem permissão para esta ação");

          LogsRecibo::create([
              'recibo_fornecedor_funcionarios_id'        => $recibo->id,
              'antigo' => $recibo->toJson(),
              'coluna'           => 'obj',
              'user_id'          => Auth::id() ?? 0,
              'ip_address'       => $request->ip(),
          ]);
          $titulos = TituloFuncionario::where('id_recibo_fornecedor', $recibo->id)->get();
          if ($titulos->count() > 0) {
              $valesIds = $titulos->pluck('id_valegas')->toArray();

              NGasValeGasFase2::whereIn('id', $valesIds)->update([
                  'id_recibo_credito_pagamento' => null,
                  'data_fornecedor_recibo' => null,
                  'id_fornecedor_recibo' => null,
              ]);

              TituloFuncionario::where('id_recibo_fornecedor', $recibo->id)->delete();
          }
          $recibo->delete();
          DB::commit();
          return response()->json([
              'success' => true,
              'message' => 'Recibo excluído com sucesso.'
          ]);
      } catch (\Exception $e) {
          DB::rollBack();
          return response()->json([
              'error' => 'Erro ao excluir recibo: ' . $e->getMessage()
          ], 500);
      }
  }
  public function excluirReciboSocial(Request $request)
  {
      $request->validate([
          'id' => 'required|integer|exists:recibo_fornecedor_social,id',
      ]);

      DB::beginTransaction();
      try
        {
          $idPerfil = Auth::user()->id_perfil;
          if($idPerfil == null ||$idPerfil != 1)
            throw new \Exception("Usuário sem permissão para esta ação");
          $recibo = ReciboFornecedorSocial::find($request->id);
            LogsRecibo::create([
                'recibo_fornecedor_social_id'        => $recibo->id,
                'antigo' => $recibo->toJson(),
                'coluna'           => 'obj',
                'user_id'          => Auth::id() ?? 0,
                'ip_address'       => $request->ip(),
            ]);
            $titulos = TituloSocial::where('id_recibo_fornecedor', $recibo->id)->get();
            if ($titulos->count() > 0) {
                $valesIds = $titulos->pluck('id_valegas')->toArray();

                NGasValeGasFase2::whereIn('id', $valesIds)->update([
                    'id_recibo_credito_pagamento' => null,
                    'data_fornecedor_recibo' => null,
                    'id_fornecedor_recibo' => null,
                ]);

                TituloSocial::where('id_recibo_fornecedor', $recibo->id)->delete();
            }
            $recibo->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Recibo excluído com sucesso.'
            ]);
        } catch (\Exception $e) {
          DB::rollBack();
          return response()->json([
              'error' => 'Erro ao excluir recibo: ' . $e->getMessage()
          ], 500);
        }
  }
  public function validacaoCargaImportacao()
  {
    $mesAnoAtual = date('Y-m-') . '01';

    $importacao = DB::table('importacao_cargas')
      ->where('mes_ano', $mesAnoAtual)
      ->where('status', 1)
      ->exists();

    if (!$importacao) {
      return response()->json(false);
    }

    return response()->json(true);
  }
}
