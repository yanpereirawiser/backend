<?php

namespace App\Http\Controllers;

set_time_limit(0);
ini_set('memory_limit', '8064M');

use App\Exports\RelatorioLoteSinteticoExport;
use App\GlobalHelper;
use App\NGas\NGasEmpresas;
use App\NGas\NGasFornecedores;
use App\NGas\NGasLotes;
use App\NGas\NGasValeGasFase2;
use App\NotaDeDebito;
use App\ReciboFornecedor;
use App\ReciboFornecedorSocial;
use App\TituloSocial;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// use Maatwebsite\Excel\Excel as ExcelExcel;
// use Maatwebsite\Excel\Facades\Excel;

class NGasRelatorioController extends Controller
{


  public function contabilidadeEmitidosFuncionarios(Request $request)
  {
    $this->corrigeTitulosFuncionarios();
    if ($request->data_inicio != '') {
      $dt_ini = Carbon::createFromFormat("Y-m-d", $request->data_inicio)->format('Y-m-d 00:00:00');
    }
    if ($request->data_fim != '') {
      $dt_fim = Carbon::createFromFormat("Y-m-d", $request->data_fim)->format('Y-m-d 23:59:59');
    }

    $sql = "SELECT c.id AS 'id_coligada',c.nome,l.id AS 'id_lote',l.total_registros,r.id AS 'id_recibo',r.qtd_validados,r.created_at AS 'DataRecibo',d.id AS 'id_nota_debito',d.created_at FROM
    nota_debito_funcionarios d
    left JOIN recibo_fornecedor_funcionarios r ON r.id_nota_debito_funcionario = d.id
    INNER JOIN titulos_funcionarios t ON r.id = t.id_recibo_fornecedor
    inner JOIN ngas_lotes l ON l.id = t.id_lote
    LEFT JOIN ngas_empresas c ON c.id = d.id_coligada
    WHERE r.created_at BETWEEN  '$dt_ini' AND '$dt_fim'
    GROUP BY c.id,d.id,r.id,l.id";
    $header = [
      'IdEmpresa',
      'Empresa',
      'Lote',
      'TotalRegistros',
      'NºRecibo',
      'QtdeValesValidados',
      'DataRecibo',
      'NºNotaDébito',
      'DataNotaDébito',
    ];
    $r = DB::select($sql);
    $arr_saida[] = $header;
    foreach ($r as $row) {
      array_push($arr_saida, (array)$row);
    }
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'contabilidade_emitidos_funcionarios_' . Carbon::now()->format('d_m_y') . '.xlsx');
  }
  public function contabilidadeRecebidosFuncionarios(Request $request)
  {
    $this->corrigeTitulosFuncionarios();
    if ($request->data_inicio != '') {
      $dt_ini = Carbon::createFromFormat("Y-m-d", $request->data_inicio)->format('Y-m-d 00:00:00');
    }
    if ($request->data_fim != '') {
      $dt_fim = Carbon::createFromFormat("Y-m-d", $request->data_fim)->format('Y-m-d 23:59:59');
    }

    $sql = "SELECT
    e.razao_social AS 'Empresa',
    t.senha_aleatoria AS 'Código Vale Gás',
    f.nome AS 'Revendedor',
    t.created_at AS  'Data da troca do Vale Gás',
    r.id AS 'Número do Recibo',
    nd.id AS 'Número da Nota de Débito',
    nd.created_at AS 'Data da Nota de Débito',
    iv.preco_venda AS 'Valor da Venda do Revendedor',
    iv.taxa_entrega AS 'Taxa de entrega',
    iv.custo AS 'Custo Médio',
    ROUND((iv.preco_venda-iv.custo),2) AS 'Desconto',
    ROUND( ((iv.preco_venda+iv.taxa_entrega)-(iv.preco_venda-iv.custo)),2) AS 'Contas a Receber com Coligada'
  FROM titulos_funcionarios t
  LEFT JOIN recibo_fornecedor_funcionarios r ON r.id = t.id_recibo_fornecedor
  LEFT JOIN ngas_lotes l ON t.id_lote = l.id
  LEFT JOIN ngas_empresas e ON e.id = l.id_empresa
  INNER JOIN ngas_fornecedores f ON r.id_fornecedor = f.id
  LEFT JOIN nota_debito_funcionarios nd ON r.id_nota_debito_funcionario = nd.id AND nd.num_nota_mes != 5
  LEFT JOIN importacao_valores iv ON r.id_importacao_valores = iv.id
  WHERE t.created_at BETWEEN  '$dt_ini' AND '$dt_fim'
   GROUP BY e.razao_social, t.senha_aleatoria, f.nome, t.created_at, nd.id, nd.created_at, t.valor, iv.taxa_entrega, iv.custo;";
    $header = [
      'Empresa',
      'Código Vale Gás',
      'Revendedor',
      'Data da troca do Vale Gás',
      'Número do Recibo',
      'Número da Nota de Débito',
      'Data da Nota de Débito',
      'Valor da Venda do Revendedor',
      'Taxa de entrega',
      'Custo Médio',
      'Desconto',
      'Contas a Receber com Coligada'
    ];
    $r = DB::select($sql);
    $arr_saida[] = $header;
    foreach ($r as $row) {
      array_push($arr_saida, (array)$row);
    }
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'contabilidade_recebidos_funcionarios_' . Carbon::now()->format('d_m_y') . '.xlsx');
  }
  // public function contabilidadeEmitidosFuncionarios(Request $request)
  // {
  //   // $dt_ini  = Carbon::createFromFormat("Y-m-d", "2022-01-01");
  //   // $dt_fim  = Carbon::now();
  //   // dd($request->all());
  //   if ($request->data_inicio != '') {
  //     $dt_ini = Carbon::createFromFormat("Y-m-d", $request->data_inicio);
  //   }
  //   if ($request->data_fim != '') {
  //     $dt_fim = Carbon::createFromFormat("Y-m-d", $request->data_fim);
  //   }
  //   if ($request->empresa != '') {
  //     $empresa_rel= Carbon::createFromFormat("Y-m-d", $request->empresa_id);
  //   }

  //   $sql = "SELECT
  //   e.razao_social AS 'Empresa',
  //   l.total_importados AS ' Quantidade Vale Gás Emitidos',
  //   r.qtd_validados AS ' Quantidade de Vale Gás Recebidos',
  //   r.created_at AS 'Data da troca do Vale Gás',
  //   nd.id AS 'Número da Nota de Débito',
  //   nd.created_at AS 'Data da Nota de Débito'

  // FROM titulos_funcionarios t
  // LEFT JOIN recibo_fornecedor_funcionarios r ON r.id = t.id_recibo_fornecedor
  // LEFT JOIN ngas_lotes l ON t.id_lote = l.id
  // LEFT JOIN ngas_empresas e ON e.id = l.id_empresa
  // -- INNER JOIN ngas_fornecedores f ON r.id_fornecedor = f.id
  // LEFT JOIN nota_debito_funcionarios nd ON r.id_nota_debito_funcionario = nd.id AND nd.num_nota_mes != 5
  // -- LEFT JOIN importacao_valores iv ON iv.mes_ano = DATE_FORMAT( DATE_SUB(r.created_at, INTERVAL 1 MONTH), '%Y-%m-01') AND iv.cnpj_cliente = f.cpf_cnpj
  // WHERE nd.created_at BETWEEN  '$dt_ini' AND '$dt_fim'";
  //   $header = [
  //     'Empresa',
  //     'Quantidade Vale Gás Emitidos',
  //     'Quantidade de Vale Gás Recebidos',
  //     'Data da troca do Vale Gás',
  //     'Número da Nota de Débito',
  //     'Data da Nota de Débito',


  //   ];
  //   $r = DB::select($sql);
  //   $arr_saida[] = $header;
  //   foreach ($r as $row) {
  //     array_push($arr_saida, (array)$row);
  //   }
  //   $export = new RelatorioLoteSinteticoExport($arr_saida);
  //   return \Excel::download($export, 'contabilidade_emitidos_funcionarios_' . Carbon::now()->format('d_m_y') . '.xlsx');
  // }
  public function cobrancaFinanceiroFuncionarios(Request $request)
  {
    $this->corrigeTitulosFuncionarios();
    // $dt_ini  = Carbon::createFromFormat("Y-m-d","2022-01-01");
    // $dt_fim  = Carbon::now();
    // dd($request->all());
    if ($request->data_inicio != '') {
      $dt_ini = Carbon::createFromFormat("Y-m-d", $request->data_inicio)->format('Y-m-d 00:00:00');
    }
    if ($request->data_fim != '') {
      $dt_fim = Carbon::createFromFormat("Y-m-d", $request->data_fim)->format('Y-m-d 23:59:59');
    }


    $sql = "SELECT
    l.id AS 'id_lote',
    r.id AS 'numero_do_recibo',
    r.created_at AS 'data_emissao_recibo',
    r.updated_at AS 'data_atualizacao_recibo',
    e.razao_social AS 'razao_social_emitente',
    e.cpf_cnpj AS 'cnpj_emitente',
    forn.id AS 'id_destinatario',
    f.razao_social AS 'unidade_operacional',
    forn.nome AS 'revendedor',
    forn.cpf_cnpj AS 'cnpj_revendedor',
    e.inscricao_estadual AS 'ie_emitente',
    '' AS 'ie_destinatario',           -- Essa informação não está mapeada na tabela de fornecedores
    'VENDA VALE GÁS FUNCIONÁRIOS' AS 'natureza_operacao',
    COUNT(*) AS 'quantidade_recibo',
    round(SUM(ts.valor),2) AS 'total_produtos',
    round(SUM(ts.valor),2) AS 'valor_recibo',
    r.nf AS 'nf_a_aplicar',
    e.tipo_baixa  as 'tipo_de_baixa',
    CASE wHEN r.ebs_valido = 0 THEN 'Não' ELSE 'Sim' end AS 'credito_consumido'
  FROM recibo_fornecedor_funcionarios r
  LEFT JOIN titulos_funcionarios ts ON r.id = ts.id_recibo_fornecedor
  inner JOIN ngas_valegas_fase2 vg ON vg.id = ts.id_valegas
  LEFT JOIN ngas_lotes l ON vg.id_lote = l.id
  LEFT JOIN filiais f ON r.id_filial = f.id
  LEFT JOIN ngas_fornecedores forn ON forn.id = r.id_fornecedor
  LEFT JOIN ngas_empresas e ON l.id_empresa = e.id
    WHERE r.created_at BETWEEN '$dt_ini' and '$dt_fim'
    GROUP BY r.id -- l.id, Remoção para normalizar valores de recibos que possuiam vales de lotes distintos!!!!
    order by r.id DESC";
    $header = [
      'ID LOTE',
      'NUMERO DO RECIBO',
      'DATA EMISSAO RECIBO',
      'DATA ATUALIZAÇÃO RECIBO',
      'RAZAO SOCIAL EMITENTE (COLIGADA)',
      'CNPJ EMITENTE',
      'ID DESTINATARIO',
      'UNIDADE OPERACIONAL',
      'RAZAO SOCIAL DESTINATARIO (REVENDA)',
      'CNPJ CLIENTE',
      'IE EMITENTE',
      'IE DESTINATARIO',
      'NATUREZA OPERACAO',
      'QUANTIDADE RECIBO',
      'TOTAL PRODUTOS',
      'VALOR RECIBO',
      'NF A APLICAR',
      'TIPO DE BAIXA',
      'CREDITO CONSUMIDO'
    ];
    $r = DB::select($sql);
    $arr_saida[] = $header;
    foreach ($r as $row) {
      array_push($arr_saida, (array)$row);
    }
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'cobranca_financeiro_funcionarios_' . Carbon::now()->format('d_m_y') . '.xlsx');
  }
  public function cobrancaFinanceiroSintetico(Request $request)
  {
    if (!empty($request->id_empresa)) {
      $nome_empresa = NGasEmpresas::find($request->id_empresa)->nome;
    }

    $notas = NotaDeDebito::whereNotNull('created_at');
    if (!empty($request->data_inicio)) {
      $notas->where('created_at', '>', $request->data_inicio . " 00:00:00");
    }
    if (!empty($request->data_fim)) {
      $notas->where('created_at', '<', $request->data_fim . " 23:59:59");
    }
    if (!empty($request->numeroDaNota)) {
      $notas->where('id', $request->numeroDaNota);
    }
    if (!empty($nome_empresa)) {
      $notas->where('centro_nome', $nome_empresa);
    }
    $notas = $notas->get();
    if ($notas->count() == 0) {
      return response()->json('O filtro aplicado não trouxe resultados');
    }
    $header = [
      'FILIAL',
      'DATA EMISSAO',
      'CNPJ DESTINATARIO',
      'UF DESTINATARIO',
      'DESCRICAO ITEM',
      'QTDE VALES',
      'QTDE NOTAS',
      'MEDIA VLR UNITARIO',
      'TOTAL PRODUTOS'
    ];
    $arr_saida[] = $header;
    $sumNotas = 0;
    $sumVales = 0;
    $sumqtdVales = 0;

    $total_empresa = array();
    foreach ($notas as $nota) {
      $lote = $nota->lote;
      $sumNotas++;
      $sumqtdVales += $nota->quantidade;
      $sumVales += (float)$nota->valor_total;
      empty($total_empresa[$lote->id]) ? $total_empresa[$lote->id] = $nota->valor_total : $total_empresa[$lote->id] += $nota->valor_total;
    }

    foreach ($total_empresa as $loteId => $tot) {
      $lote = NGasLotes::find($loteId);
      // dd($tot);

    }
    $md = round($sumVales / $sumqtdVales, 2);
    $ar = [
      $lote->empresa->nome,
      Carbon::parse($lote->created_at)->format('d/m/Y H:i:s'),
      $lote->empresa->cpf_cnpj,
      $lote->empresa->uf,
      "GLP EM BOTIJÃO DE 13 KG",
      $sumqtdVales,
      $sumNotas,
      GlobalHelper::formataValorReal($md),
      GlobalHelper::formataValorReal($sumVales)
    ];
    array_push($arr_saida, $ar);


    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'financeiro_sintetico_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }
  public function cobrancaFinanceiroAnalitico(Request $request)
  {
    //filtros empresa, data_inicio,data_fim,numeroDaNota, numeroDoLote
    $arr_saida = [];


    $notas = ReciboFornecedor::where('qtd_validados', '>', '0');
    if (!empty($request->data_inicio)) {
      $notas->where('created_at', '>', $request->data_inicio . " 00:00:00");
    }
    if (!empty($request->data_fim)) {
      $notas->where('created_at', '<', $request->data_fim . " 23:59:59");
    }
    if (!empty($request->numeroDaNota)) {
      $notas->where('id', $request->numeroDaNota);
    }
    if (!empty($request->id_fornecedor)) {
      $notas->where('id_fornecedor', $request->id_fornecedor);
    }
    $notas = $notas //->groupBy(['id','id_fornecedor','is_pago'])
      // ->selectRaw('id,id_fornecedor,is_pago, sum(valor_gerado) as sum_valor_gerado, sum(qtd_validados) as sum_qtd_validados')
      ->orderBy('id', 'asc')
      ->get();
    // dd($notas);
    if ($notas->count() == 0) {
      return response()->json('O filtro aplicado não trouxe resultados');
    }
    $header = [
      'NUMERO DO RECIBO',
      'DATA EMISSAO RECIBO',
      'RAZAO SOCIAL EMITENTE', //Fixo
      'CNPJ EMITENTE', // Fixo
      'ID DESTINATARIO',
      'RAZAO SOCIAL DESTINATARIO',
      'CNPJ CLIENTE',
      'IE EMITENTE', //fixo
      'IE DESTINATARIO',
      'NATUREZA OPERACAO', //fixo
      'QUANTIDADE RECIBO',
      'TOTAL PRODUTOS',
      'VALOR RECIBO',
      'LANÇADO EBS',
      'CREDITO CONSUMIDO'
    ];
    array_push($arr_saida, $header);
    $lotes_e = 0;
    foreach ($notas as $recib) {
      $ar = [
        // $nota->id,
        // $lote->id,
        $recib->id ?? '',
        $recib->created_at ?? '',
        'NACIONAL GAS BUTANO DISTRIBUIDORA LTDA',
        '06.980.064/0002-63',
        $recib->fornecedor->id,
        $recib->fornecedor->nome,
        $recib->fornecedor->cpf_cnpj,
        '68022565',
        '',
        'VENDA VALE GÁS COLIGADA',
        // sizeOf()/sizeOf($saldoDisponivel['desc_recibos']),
        $recib->qtd_validados,
        // $nota->valor_unitario,
        $recib->valor_gerado,
        $recib->valor_gerado,
        $recib->ebs_valido == 1 ? "SIM" : "NÃO",
        $recib->is_pago == 1 ? "SIM" : "NÃO",
      ];
      array_push($arr_saida, $ar);
    }

    // foreach($notas as $nota){
    //   $lote = $nota->lote;
    //   if(empty($lote)){
    //     $lotes_e++;
    //     continue;
    //   }
    //   $saldoDisponivel = $lote->valesDisponiveisContabilidade();
    //   if(empty($saldoDisponivel)){
    //     $lotes_e++;
    //     continue;
    //   }
    //   if(sizeOf($saldoDisponivel)>0){
    //     if(sizeOf($saldoDisponivel['desc_recibos'])>0){
    //       foreach($saldoDisponivel['desc_recibos'] as $vale=>$id_recibo){
    //         $recib = ReciboFornecedor::find($id_recibo);

    //       }
    //     }
    //   }
    //   // $saldoConsumido = $lote->valesPagosFornecedor();
    //   // dd($saldoConsumido);
    //   // if(sizeOf($saldoConsumido)>0){
    //   //   if(sizeOf($saldoDisponivel['desc_recibos'])>0){
    //   //     foreach($saldoDisponivel['desc_recibos'] as $vale=>$id_recibo){
    //   //       $recib = ReciboFornecedor::find($id_recibo);
    //   //       $ar = [
    //   //         $nota->id,
    //   //         $lote->id,
    //   //         $recib->id??'',
    //   //         $recib->created_at??'',
    //   //         'NACIONAL GAS BUTANO DISTRIBUIDORA LTDA',
    //   //         '06.980.064/0002-63',
    //   //         $recib->fornecedor->id,
    //   //         $recib->fornecedor->nome,
    //   //         $recib->fornecedor->cpf_cnpj,
    //   //         '68022565',
    //   //         $lote->empresa->inscricao_estadual,
    //   //         'VENDA VALE GÁS COLIGADA',
    //   //         $recib->qtd_validados,
    //   //         $nota->valor_unitario,
    //   //         $recib->valor_gerado,
    //   //         $recib->valor_gerado,
    //   //         $lote->ebs_valido == 1 ? "SIM" : "NÃO",
    //   //         $recib->is_pago == 1 ? "SIM" : "NÃO",
    //   //       ];
    //   //       array_push($arr_saida,$ar);
    //   //     }
    //   //   }
    //   // }
    // }
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'financeiro_analitico_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }
  public function contabilidadeSintetico(Request $request)
  {
    $id_empresa = $request->id_empresa;
    $data_inicio = $request->data_inicio;
    $data_fim = $request->data_fim;
    $lotes = new NGasLotes;
    if (!empty($id_empresa)) {
      $lotes = $lotes->where('id_empresa', $id_empresa);
    }
    if (!empty($data_inicio)) {
      $lotes = $lotes->where('created_at', '>', $data_inicio);
    }
    if (!empty($data_fim)) {
      $lotes = $lotes->where('created_at', '<', $data_fim);
    }
    $lotes = $lotes->where('id_tipo_vale', 1);

    $lotes = $lotes->get();
    $valor_total_lote = array();
    $valor_total_deb = 0;
    $arr_tot_credito = array();
    $arr_val_credito = array();
    $arr_tot_deb = array();
    $qtd_consumidos = 0;
    $qtd_cad_manual = 0;
    $forns_val = array();
    $recibosAr = [];

    foreach ($lotes as $lote) {
      if ($lote->titulosCredito->count() > 0) {
        foreach ($lote->titulosCredito as $titulo) {
          isset($recibosAr[$lote->id][$titulo->recibo->id]) ? $recibosAr[$lote->id][$titulo->recibo->id] += (float)$titulo->valor : $recibosAr[$lote->id][$titulo->recibo->id] = (float)$titulo->valor;

          $rec = $titulo->recibo;
          $arr_tot_credito[$lote->id][$titulo->id] = $titulo->id . ";" . (float)$titulo->valor . ";" . Carbon::parse($titulo->created_at)->format('d/m/Y');
          $arr_val_credito[$titulo->id] = (float)$titulo->valor;
          !empty($forns_val[$titulo->fornecedor->nome . "-" . $titulo->fornecedor->cpf_cnpj]) ? $forns_val[$titulo->fornecedor->nome . "-" . $titulo->fornecedor->cpf_cnpj] += (float)$titulo->valor : $forns_val[$titulo->fornecedor->nome . "-" . $titulo->fornecedor->cpf_cnpj] = (float)$titulo->valor;
          !empty($valor_total_lote[$lote->id]) ? $valor_total_lote[$lote->id] += (float)$titulo->valor : $valor_total_lote[$lote->id]  = (float)$titulo->valor;
          if ($titulo->senha_aleatoria != 'credito_manual') {
            $qtd_consumidos++;
          } else {
            $qtd_cad_manual++;
          }
        }
        if ($lote->valor_total_lote > 0) {
          // $arr_tot_deb[$lote->id] = $lote->valor_total_lote.";".$lote->valor_total_lote.";".Carbon::parse($lote->created_at)->format('d/m/Y');
          // $valor_total_deb += (float)$lote->valor_total_lote;
          $arr_tot_deb[$lote->id] = $lote->id . ";" . $lote->valor_total_lote . ";" . Carbon::parse($lote->created_at)->format('d/m/Y');
          $valor_total_deb += (float)$lote->valor_total_lote;
        }
      }
    }

    $counterArray = [];
    $mainTotCred = 0;
    $recibos = ReciboFornecedor::get();
    if ($recibos->count() > 0) {
      foreach ($recibos as $rec) {
        if ((float)$rec->valor_gerado > 0) {
          $mainTotCred += (float)$rec->valor_gerado;
          isset($counterArray[$rec->id_fornecedor]) ? $counterArray[$rec->id_fornecedor] += (float)$rec->valor_gerado : $counterArray[$rec->id_fornecedor] = (float)$rec->valor_gerado;
          // isset($recibosAr[][$rec->id]) ? $recibosAr[$rec->id] += (float)$rec->valor_gerado : $recibosAr[$rec->id] = (float)$rec->valor_gerado;
          // !empty($valor_total_loteNota[$lote->id][$id_recibo]) ? $valor_total_loteNota[$lote->id][$id_recibo] += (float)$valor : $valor_total_loteNota[$lote->id][$id_recibo]  = (float)$valor;
        }
      }
    }

    $valor_total_lote = array();
    $valor_total_loteNota = array();
    $valor_total_loteNotaPaga = array();
    $valor_total_deb = 0;
    $arr_tot_credito = array();
    $arr_tot_deb = array();
    $qtd_consumidos = 0;
    $qtd_cad_manual = 0;
    $totCredForn = [];
    $forns_val = array();
    $lote_val_pago = array();
    $pags = array();



    foreach ($lotes as $lote) {
      $ret = $lote->valesDisponiveisContabilidade();
      // dd($ret);
      if (!empty($ret['desc_valores_fornecedor_fix'])) {
        if (sizeOf($ret['desc_valores_fornecedor_fix']) > 0) {
          $pagDesc = $ret['lotePgDesc'];
          // if (!empty($pagDesc))
          // dd($pagDesc);
          // dd($ret['desc_valores_fornecedor_fix']);
          foreach ($ret['desc_valores_fornecedor_fix'] as $idLote => $arForn) {
            foreach ($arForn as $id_recibo => $valor) {
              // dd($arForn);
              $recibo = ReciboFornecedor::find($id_recibo);
              if (!empty($recibo)) {
                !isset($totCredForn[$recibo->fornecedor->id])  ? $totCredForn[$recibo->fornecedor->id] = (float)$valor : $totCredForn[$recibo->fornecedor->id] += (float)$valor;
                $arr_tot_credito[$lote->id] = $id_recibo . ";" . (float)$valor . ";" . Carbon::parse($recibo->created_at)->format('d/m/Y');
                !empty($forns_val[$recibo->fornecedor->nome . "-" . $recibo->fornecedor->cpf_cnpj]) ? $forns_val[$recibo->fornecedor->nome . "-" . $recibo->fornecedor->cpf_cnpj] += (float)$valor : $forns_val[$recibo->fornecedor->nome . "-" . $recibo->fornecedor->cpf_cnpj] = (float)$valor;
                !empty($valor_total_lote[$lote->id]) ? $valor_total_lote[$lote->id] += (float)$valor : $valor_total_lote[$lote->id]  = (float)$valor;
                !empty($valor_total_loteNota[$lote->id][$id_recibo]) ? $valor_total_loteNota[$lote->id][$id_recibo] += (float)$valor : $valor_total_loteNota[$lote->id][$id_recibo]  = (float)$valor;
                if ($recibo->is_pago == 1) {
                  !empty($lote_val_pago[$recibo->id]) ? $lote_val_pago[$recibo->id] += (float)$valor :  $lote_val_pago[$recibo->id] = (float)$valor;
                  !empty($valor_total_loteNotaPaga[$lote->id][$recibo->id]) ? $valor_total_loteNotaPaga[$lote->id][$recibo->id] += (float)$valor : $valor_total_loteNotaPaga[$lote->id][$recibo->id]  = (float)$valor;
                  $pags[$id_recibo] = $pagDesc[key($pagDesc)];
                }
                if ($recibo->id_pago == 'credito_manual') {
                  $qtd_consumidos++;
                } else {
                  $qtd_cad_manual++;
                }
              }
            }
          }
          // foreach($ret[''])
        }
        if ($lote->valor_total_lote > 0) {
          $arr_tot_deb[$lote->id] = $lote->id . ";" . $lote->valor_total_lote . ";" . Carbon::parse($lote->created_at)->format('d/m/Y');
          $valor_total_deb += (float)$lote->valor_total_lote;
        }
      } else {
      }
    }


    $header = [
      'id_lote',
      'nome_lote',
      'nome_empresa',
      'nome_revenda',
      'cnpj_revenda',
      'tipo',
      'numero_recibo_nota',
      'data_nota',
      'numero_nota',
      'valor_debito',
      'valor_credito',
      'qtd_vales',
      'valor_consumido_vale',
    ];
    $arr_saida[] = $header;
    $creds = array();
    $toGoD = 0;
    foreach ($arr_tot_deb as $id => $val) {
      $lote = NGasLotes::find($id);
      $ar = [
        $lote->id,
        $lote->nome_lote,
        $lote->empresa->nome ?? '',
        '',
        '',
        'Débito',
        explode(";", $val)[0],
        explode(";", $val)[2],
        $lote->observacao_ebs ?? '', # Alterar para NF
        GlobalHelper::formataValorReal((float)explode(";", $val)[1]),
        0,
        $lote->total_registros,
        ''
      ];
      $toGoD += (float)explode(";", $val)[1];
      array_push($arr_saida, $ar);
    }
    $total_creditos = 0;
    $total_consumidos = 0;
    $totCred = 0;

    $somaNota = 0;
    // dd($totCredForn);
    $saidaF = [];
    $tt = 0;
    foreach ($totCredForn as $forn => $val) {
      $f = NGasFornecedores::find($forn);
      $saidaF[$f->nome ?? ''] = $val;
      $tt += $val;
    }
    // dd($tt);

    foreach ($recibosAr as $id => $arRecs) {
      $lote = NGasLotes::find($id);
      $este = 0;
      foreach ($arRecs as $id_recibo => $valor) {
        $reci = ReciboFornecedor::find($id_recibo);
        if (!empty($valor_total_loteNotaPaga[$lote->id][$id_recibo])) {
          $este +=  $valor_total_loteNotaPaga[$lote->id][$id_recibo];
          // $somaNota += $valor_total_loteNotaPaga[$lote->id][$id_recibo];
          $totCred += $valor_total_loteNotaPaga[$lote->id][$id_recibo] ?? 0;
        }
        if ($reci->valor_gerado > 0) {
          $ar = [
            $lote->id,
            $lote->nome_lote,
            $lote->empresa->nome ?? $lote->filial->nome ?? '',
            $reci->fornecedor->nome  ?? '',
            $reci->fornecedor->cpf_cnpj ?? '',
            'Crédito',
            $reci->id,
            $reci->data_pagamento,
            $reci->nf ?? '',
            0,
            !empty($reci->nf) ?  $valor : '',
            $reci->qtd_validados ?? '',
            !empty($reci->nf) ?  $valor : '',
          ];

          if (!empty($reci->nf)) {
            $total_creditos += (float)$valor;
          }
          $total_consumidos += $valor_total_loteNotaPaga[$lote->id][$id_recibo] ?? 0;
          array_push($arr_saida, $ar);
        }
      }
    }
    // dd($total_creditos);
    $lastrow = [
      'total=',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '', //GlobalHelper::formataValorReal(),
      '', //GlobalHelper::formataValorReal(),
      '',
      (float)$total_creditos,
    ];
    $arr_saida[] = $lastrow;

    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      "DÉBITO",
      "CRÉDITO",
      '',
      '',
      ''
    ];
    $arr_saida[] = $lastrow;

    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      GlobalHelper::formataValorReal($toGoD),
      $total_creditos,
      '',
      ''
    ];
    $arr_saida[] = $lastrow;
    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      ''
    ];
    $arr_saida[] = $lastrow;
    $arr_saida[] = $lastrow;

    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      "TOTAL SALDO",
      GlobalHelper::formataValorReal(((float)$toGoD - (float)$total_creditos)),
      '',
      '',
      ''
    ];
    $arr_saida[] = $lastrow;

    $at = 0;
    $rr = [];
    // foreach($ret['arFornVal'] as $idForn=>$val){
    //   !empty($rr[$idForn]) ?  $rr[$idForn] += (float)$val : $rr[$idForn] = (float)$val;
    // }

    // if (!empty($forns_val)) {
    //   if (sizeOf($forns_val) > 0) {
    //     $lastrow = [
    //       '',
    //       '',
    //       '',
    //       '',
    //       '',
    //       'fornecedor',
    //       'credito_total',
    //       '',
    //       '',
    //       ''
    //     ];
    //     $arr_saida[] = $lastrow;

    //     foreach ($counterArray as $fornecedor => $to) {
    //       $lastrow = [
    //         '',
    //         '',
    //         '',
    //         '',
    //         '',
    //         NGasFornecedores::find($fornecedor)->nome??'',
    //         $to,//GlobalHelper::formataValorReal(),
    //         '',
    //         '',
    //         ''
    //       ];
    //       $arr_saida[] = $lastrow;
    //     }
    //   }
    // }


    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'contabilidade_sintetico_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }
  public function contabilidadeSocial(Request $request)
  {
    $data_inicio = $request->dt_criacao;
    $data_fim = $request->dt_criacao_fim;
    $lotes = new NGasLotes;
    if (empty($data_inicio)) {
      $data_inicio = Carbon::parse('2021-01-01')->format('Y-m-d');
    }
    if (empty($data_fim)) {
      $data_fim = Carbon::now()->format('Y-m-d');
    }
    $lotes = $lotes->where('id_tipo_vale', 2);

    $lotes = $lotes->get();
    $valor_total_lote = array();
    $valor_total_deb = 0;
    $valor_total_nfg = 0;
    $arr_tot_credito = array();
    $arr_val_credito = array();
    $arr_val_nfg = array();
    $arr_tot_deb = array();
    $qtd_consumidos = 0;
    $qtd_cad_manual = 0;
    $forns_val = array();
    foreach ($lotes as $lote) {
      if ($lote->titulosSociais->count() > 0) {
        $tits = TituloSocial::whereBetween('created_at', [$data_inicio, $data_fim])->where('id_lote', $lote->id)->get();
        foreach ($tits as $titulo) {
          $arr_tot_credito[$lote->id][$titulo->id_recibo_fornecedor] = $titulo->id . ";" . (float)$titulo->valor . ";" . Carbon::parse($titulo->created_at)->format('d/m/Y');
          empty($arr_val_credito[$titulo->id_recibo_fornecedor]) ? $arr_val_credito[$titulo->id_recibo_fornecedor] = (float)$titulo->valor : $arr_val_credito[$titulo->id_recibo_fornecedor] += (float)$titulo->valor;
          !empty($forns_val[$titulo->fornecedor->nome . "-" . $titulo->fornecedor->cpf_cnpj]) ? $forns_val[$titulo->fornecedor->nome . "-" . $titulo->fornecedor->cpf_cnpj] += (float)$titulo->valor : $forns_val[$titulo->fornecedor->nome . "-" . $titulo->fornecedor->cpf_cnpj] = (float)$titulo->valor;
          !empty($valor_total_lote[$lote->id]) ? $valor_total_lote[$lote->id] += (float)$titulo->valor : $valor_total_lote[$lote->id]  = (float)$titulo->valor;
          if ($titulo->senha_aleatoria != 'credito_manual') {
            $qtd_consumidos++;
          } else {
            $qtd_cad_manual++;
          }
        }
      }
      if ($lote->valor_total_lote > 0) {
        $arr_tot_deb[$lote->id] = $lote->id . ";" . $lote->valor_total_lote . ";" . Carbon::parse($lote->created_at)->format('d/m/Y');
        $valor_total_deb += (float)$lote->valor_total_lote;
        if (sizeOf($lote->nfsGov) > 0) {
          foreach ($lote->nfsGov as $nfG) {
            $arr_val_nfg[$nfG->lote->id][$nfG->id] = "$nfG->numero;$nfG->valor;" . Carbon::parse($nfG->data_emissao)->format('d/m/Y') . ";$nfG->id";
          }
        }
      }
    }
    dd($arr_val_nfg, $valor_total_deb, $arr_tot_deb, $valor_total_lote);

    $header = [
      'id_lote',
      'id_transacao',
      'nome_lote',
      'nome_filial',
      'tipo',
      'numero_recibo_revendedor',
      'revendedor',
      'cnpj_revendedor',
      'data_transacao',
      'nota_fiscal_governo',
      'data_nota_transacao_governo',
      'numero_recibo_social_governo',
      'valor_debito',
      'valor_credito',
      'valor_recibo_revendedor',
      'nota_fiscal_vinculado_credito',
      'qtd_vales'
    ];
    $arr_saida[] = $header;
    $creds = array();
    $totDeb = 0;
    $totCred = 0;
    // dd($arr_tot_deb);
    foreach ($arr_tot_deb as $id => $val) {
      $lote = NGasLotes::find($id);
      $totDeb += $lote->notaSocial->valor_total;
      $ar = [
        $lote->id,
        $lote->notaSocial->id, //id_transacao
        $lote->nome_lote,
        $lote->filial->cidade ?? '',
        'Débito', //tipo
        '-', //numero recibo fornecedor
        '-',
        '-',
        $lote->created_at ?? '',
        '',
        $lote->notaSocial->created_at ?? '',
        $lote->notaSocial->id ?? '',
        // explode(";",$val)[1],
        $lote->notaSocial->valor_total,
        '-',
        '-',
        '-',
        $lote->total_registros
      ];
      array_push($arr_saida, $ar);
    }
    foreach ($arr_val_nfg as $idLote => $arNf) {
      $lote = NGasLotes::find($id);
      $strNumNotas =  "";
      $strids =  "";
      $strdts =  "";
      $sumNotas = 0;
      foreach ($arNf as $idNf => $vals) {
        $v = explode(";", $vals);
        $totDeb += (float)$v[1];
        $sumNotas += (float)$v[1];
        $strNumNotas .=  $v[0] . ";";
        $strids .=  $v[3] . ";";
        $strdts .=  $v[2] . ";";
      }
      $lt = NGasLotes::find($idLote);
      $ar = [
        $idLote,
        $idNf, //id_transacao
        $lt->nome_lote,
        $lt->filial->cidade ?? '',
        'Débito', //tipo
        '-', //numero recibo fornecedor
        '-',
        $strNumNotas,
        $lt->created_at ?? '',
        '',
        $strdts,
        $strids,
        $sumNotas,
        '-',
        '-',
        '-',
        $lt->total_registros
      ];
      array_push($arr_saida, $ar);
    }
    // dd($arr_saida);

    $total_creditos = 0;
    foreach ($arr_tot_credito as $id_lote => $creds) {
      foreach ($creds as $id_recibo => $val) {
        $lote = NGasLotes::find($id_lote);
        $rec = ReciboFornecedorSocial::find($id_recibo);
        $totCred += $rec->valor_gerado;
        $ar = [
          $lote->id,
          $rec->id, //id_transacao
          $lote->nome_lote,
          $rec->filial->cidade ?? '',
          'Crédito', //tipo
          $rec->id, //numero recibo fornecedor
          $rec->fornecedor->nome, //numero recibo fornecedor
          $rec->fornecedor->cpf_cnpj, //numero recibo fornecedor
          $rec->created_at,
          '-',
          $rec->created_at ?? '',
          $lote->notaSocial->id ?? '',
          '-',
          $arr_val_credito[$id_recibo],
          $arr_val_credito[$id_recibo],
          $rec->nf,
          $rec->qtd_validados
        ];

        $total_creditos += (float)$arr_val_credito[$id_recibo];
        array_push($arr_saida, $ar);
      }
    }

    $lastrow = [
      'total=',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      GlobalHelper::formataValorReal($totDeb ?? 0),
      GlobalHelper::formataValorReal($totCred ?? 0),
      ''
    ];
    $arr_saida[] = $lastrow;
    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      'Saldo = ',
      ($totDeb - $totCred),
      '',
      ''
    ];
    $arr_saida[] = $lastrow;
    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      ''
    ];
    $arr_saida[] = $lastrow;
    $arr_saida[] = $lastrow;
    $arr_saida[] = $lastrow;

    if (!empty($forns_val)) {
      if (sizeOf($forns_val) > 0) {
        $lastrow = [
          '',
          '',
          '',
          '',
          'fornecedor',
          'credito_total',
          '',
          '',
          ''
        ];
        $arr_saida[] = $lastrow;
        //  dd($forns_val);
        foreach ($forns_val as $fornecedor => $to) {
          $lastrow = [
            '',
            '',
            '',
            '',
            $fornecedor,
            GlobalHelper::formataValorReal($to),
            '',
            '',
            ''
          ];
          $arr_saida[] = $lastrow;
        }
      }
    }


    // dd($arr_saida);
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'contabilidade_social_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }

  public function contabilidadeSocialV2(Request $request)
  {
    $d1 = $request->dt_criacao;
    $d2 = $request->dt_criacao_fim;
    if (empty($d1)) {
      $d1 = Carbon::parse('2021-01-01')->format('Y-m-d');
    }
    if (empty($d2)) {
      $d2 = Carbon::now()->format('Y-m-d');
    }
    $query = "(SELECT
            l.id AS 'id_lote',
            s.id AS 'id_transacao',
            l.nome_lote AS 'nome_lote',
            f.cidade AS 'nome_filial',
            'Débito' AS  'tipo',
            '-' AS 'numero_recibo_revendedor',
            '-' AS 'revendedor',
            '-' AS 'cnpj_revendedor',
            l.created_at AS 'data_transacao',
            '-' AS 'nota_fiscal_governo',
            s.created_at AS 'data_nota_transacao_governo',
            s.id AS 'numero_recibo_social_governo',
            round(s.valor_total,2) AS 'valor_debito',
            '-' AS 'valor_credito',
            '-' AS 'valor_recibo_revendedor',
            '-' AS 'nota_fiscal_vinculado_credito',
            l.total_registros AS 'qtd_vales'
          FROM ngas_lotes l
          inner JOIN notas_sociais s ON s.id_lote = l.id
          LEFT JOIN filiais f ON l.id_filial = f.id
      )UNION(
          SELECT
            l.id AS 'id_lote',
            nf.id AS 'id_transacao',
            l.nome_lote AS 'nome_lote',
            f.cidade AS 'nome_filial',
            'Débito' AS  'tipo',
            '-' AS 'numero_recibo_revendedor',
            '-' AS 'revendedor',
            '-' AS 'cnpj_revendedor',
            l.created_at AS 'data_transacao',
            nf.numero AS 'nota_fiscal_governo',
            nf.created_at AS 'data_nota_transacao_governo',
            nf.id AS 'numero_recibo_social_governo',
            round(nf.valor,2) AS 'valor_debito',
            '-' AS 'valor_credito',
            '-' AS 'valor_recibo_revendedor',
            '-' AS 'nota_fiscal_vinculado_credito',
            l.total_registros AS 'qtd_vales'
          FROM ngas_lotes l
          inner JOIN notas_sociais s ON s.id_lote = l.id
          inner JOIN notas_fiscais_governo_vale_social nf ON s.id = nf.id_nota_social
      LEFT JOIN filiais f ON l.id_filial = f.id)
      UNION(
          SELECT
            l.id AS 'id_lote',
            r.id AS 'id_transacao',
            l.nome_lote AS 'nome_lote',
            f.cidade AS 'nome_filial',
            'Crédito' AS  'tipo',
            r.id AS 'numero_recibo_revendedor',
            forn.nome AS 'revendedor',
            forn.cpf_cnpj AS 'cnpj_revendedor',
            r.created_at AS 'data_transacao',
            '-' AS 'nota_fiscal_governo',
            '-' AS 'data_nota_transacao_governo',
            s.id AS 'numero_recibo_social_governo',
            '-' AS 'valor_debito',
            round(SUM(ts.valor),2) AS 'valor_credito',
            round(r.valor_gerado,2) AS 'valor_recibo_revendedor',
            r.nf AS 'nota_fiscal_vinculado_credito',
            COUNT(*) AS 'qtd_vales'
          FROM recibo_fornecedor_social r
          INNER JOIN titulos_sociais ts ON r.id = ts.id_recibo_fornecedor
          LEFT JOIN ngas_lotes l ON ts.id_lote = l.id
          LEFT JOIN notas_sociais s ON s.id_lote = l.id
          LEFT JOIN filiais f ON l.id_filial = f.id
          LEFT JOIN ngas_fornecedores forn ON forn.id = r.id_fornecedor
          WHERE r.created_at BETWEEN '$d1' and '$d2'
          GROUP BY l.id,r.id
          order by r.id desc
        )";
    $r = DB::select($query);
    $header = [
      'id_lote',
      'id_transacao',
      'nome_lote',
      'nome_filial',
      'tipo',
      'numero_recibo_revendedor',
      'revendedor',
      'cnpj_revendedor',
      'data_transacao',
      'nota_fiscal_governo',
      'data_nota_transacao_governo',
      'numero_recibo_social_governo',
      'valor_debito',
      'valor_credito',
      'valor_recibo_revendedor',
      'nota_fiscal_vinculado_credito',
      'qtd_vales'
    ];
    $tot_deb = 0;
    $tot_cred = 0;
    $arr_saida[] = $header;
    foreach ($r as $row) {
      $t1 = (array)$row;
      if ($t1['tipo'] == 'Débito') {
        $t1['valor_debito'] = (float)$t1['valor_debito'];
        $tot_deb += $t1['valor_debito'];
      } else {
        $t1['valor_credito'] = (float)$t1['valor_credito'];
        $tot_cred += $t1['valor_credito'];
        $t1['valor_recibo_revendedor'] = (float)$t1['valor_recibo_revendedor'];
      }
      $arr_saida[] = $t1;
    }

    $queryListagem = "SELECT r.id_fornecedor,f.nome,SUM(ROUND(t.valor,2)) AS valor_gerado_total_fornecedor, COUNT(*) AS qtdTits
                          FROM titulos_sociais t
                          INNER JOIN recibo_fornecedor_social r ON r.id = t.id_recibo_fornecedor
                          LEFT JOIN ngas_fornecedores f ON r.id_fornecedor = f.id
                          WHERE r.created_at BETWEEN '$d1' and '$d2'
                          GROUP BY r.id_fornecedor
                          ORDER BY valor_gerado_total_fornecedor DESC";
    $r = DB::select($queryListagem);
    $lastrow = [
      'total=',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      GlobalHelper::formataValorReal($tot_deb ?? 0),
      GlobalHelper::formataValorReal($tot_cred ?? 0),
      ''
    ];
    $arr_saida[] = $lastrow;
    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      'Saldo = ',
      ($tot_deb - $tot_cred),
      '',
      ''
    ];
    $arr_saida[] = $lastrow;
    $lastrow = [
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      ''
    ];
    $arr_saida[] = $lastrow;
    $arr_saida[] = $lastrow;
    $arr_saida[] = $lastrow;

    if (!empty($r)) {
      if (sizeOf($r) > 0) {
        $lastrow = [
          '',
          '',
          '',
          '',
          'fornecedor',
          'credito_total',
          '',
          '',
          ''
        ];
        $arr_saida[] = $lastrow;
        //  dd($forns_val);
        foreach ($r as $row) {
          $lastrow = [
            '',
            '',
            '',
            '',
            $row->nome,
            GlobalHelper::formataValorReal((float)$row->valor_gerado_total_fornecedor),
            '',
            '',
            ''
          ];
          $arr_saida[] = $lastrow;
        }
      }
    }

    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'contabilidade_social_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }

  public function loteGasSintetico(Request $request)
  {
    //trazer os lotes e suas quantidades
    $dt_criacao = $request->dt_criacao;
    $dt_criacao_fim = $request->dt_criacao_fim;
    $id_coligada = $request->id_coligada;
    $status = $request->status;
    $lotes = new NGasLotes;
    $lotes = $lotes->where('id_tipo_vale', 1);

    if (!empty($id_coligada)) {
      $lotes = $lotes->where('id_empresa', $id_coligada);
    }
    if (!empty($dt_criacao)) {
      $lotes = $lotes->where('created_at', '>', $dt_criacao);
    }
    if (!empty($dt_criacao_fim)) {
      $lotes = $lotes->where('created_at', '<', $dt_criacao_fim);
    }
    if (!empty($status)) {
      $lotes = $lotes->where('id_status_lote', $status);
    }
    $lotes = $lotes->get();
    $header = [
      'id_lote',
      'nome_lote',
      'nome_empresa',
      'dt_criacao',
      'dt_vencimento_consumo',
      'dt_vencimento_validade',
      'status_descricao',
      'tipo',
      'valor_do_vale',
      'valor_total',
      'qtd_vales',
      'qtd_vales_consumidos',
      'qtd_vales_pendentes',
    ];
    $arr_saida[] = $header;
    foreach ($lotes as $lote) {
      $ar = [
        $lote->id,
        $lote->nome_lote,
        $lote->empresa->nome,
        $lote->created_at->format('d/m/Y H:i:s'),
        Carbon::parse($lote->data_vencimento)->format('d/m/Y'),
        $lote->vencimento_validacao_revenda,
        $lote->status->descricao ?? '',
        $lote->valor_un > 0 ? 'VALOR' : 'UNIT',
        number_format($lote->valor_un, 2, ',', ''),
        number_format($lote->valor_total_lote, 2, ',', ''),
        $lote->vales->count(),
        $lote->qtdValesUtilizados(),
        $lote->qtdValesPendentes()
      ];
      array_push($arr_saida, $ar);
    }
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'lotes_sintetico_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }
  public function loteGasAnalitico(Request $request)
  {
    //trazer os vales do lote
    $dt_criacao = $request->dt_criacao;
    $id_coligada = $request->id_coligada;
    $dt_criacao_fim = $request->dt_criacao_fim;

    $status = $request->status;
    $header = [
      'codigo_vale',
      'numero_vale',
      'id_lote',
      'nome_empresa',
      'data_criacao_vale',
      'vencimento_lote',
      'vencimento_validade_ebs',
      'tipo',
      'valor_un',
      'status_vale',
      'revendedor'
    ];
    $lotes = new NGasLotes;
    if (!empty($id_coligada)) {
      $lotes = $lotes->where('id_empresa', $id_coligada);
    }
    if (!empty($dt_criacao)) {
      $lotes = $lotes->where('created_at', '>=', $dt_criacao);
    }
    if (!empty($dt_criacao_fim)) {
      $lotes = $lotes->where('created_at', '<=', $dt_criacao_fim);
    }
    if (!empty($status)) {
      $lotes = $lotes->where('id_status_lote', $status);
    }
    // $lotes = $lotes->where('id',7);
    $lotes = $lotes->get();
    $arr_saida[] = $header;
    foreach ($lotes as $lote) {
      $vales = $lote->vales;
      for ($i = 0; $i <= 99999999; $i++) {
        if (empty($vales[$i])) {
          break;
        }
        $vale = $vales[$i];
        $ar = [
          $vale->id,
          $vale->senha_aleatoria,
          $lote->id,
          $lote->empresa->nome ?? '',
          $vale->created_at,
          Carbon::parse($lote->data_vencimento)->format('d/m/Y'),
          Carbon::parse($lote->data_validacao_ebs)->format('d/m/Y'),
          $lote->valor_un > 0 ? 'VALOR' : 'UNIT',
          number_format($lote->valor_un, 2, ',', ''),
          $lote->status->titulo,
          $vale->fornecedor->nome ?? ''
        ];
        array_push($arr_saida, $ar);
      }
    }
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'lotes_analitico_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }

  public function cobrancaSocial(Request $request)
  {
    $lotes = new NGasLotes;
    // $id_filial = $request->id_filial;
    $dt_criacao = $request->dt_criacao;
    $dt_criacao_fim = $request->dt_criacao_fim;
    // $status = $request->status;
    // if(!empty($id_filial)){
    //   $lotes = $lotes->where('id_filial' ,$id_filial);
    // }

    if (empty($dt_criacao)) {
      $dt_criacao = Carbon::parse('2021-01-01')->format('Y-m-d');
    }
    if (empty($dt_criacao_fim)) {
      $dt_criacao_fim = Carbon::now()->format('Y-m-d');
    }
    // if(!empty($status)){
    //   $lotes = $lotes->where('id_status_lote',$status);
    // }
    $lotes = $lotes->where('id_tipo_vale', 2);

    $lotes = $lotes->get();
    if ($lotes->count() == 0) {
      return response()->json('Sem dados');
    }

    $arSaida = [];
    $header = [
      'NUMERO DO RECIBO', // OK Recibo social - nota social
      'DATA EMISSAO RECIBO', //  OK Recibo social - nota social
      'RAZAO SOCIAL EMITENTE', // OK Recibo social - nota social
      'CNPJ EMITENTE', // OK Recibo social - nota social
      'ID DESTINATARIO', // OK Recibo social - nota social
      'RAZAO SOCIAL DESTINATARIO', // OK Recibo social - nota social
      'CNPJ CLIENTE', // OK Recibo social - nota social
      'NATUREZA OPERACAO', //   VENDA VALE GÁS SOCIAL
      'QUANTIDADE RECIBO', //  RECIBO FORNECEDOR
      'VALOR RECIBO', //   RECIBO FORNECEDOR
      'Nº NOTA FISCAL RESSARCIMENTO', // NF RECIBO FORNECEDOR
      'DATA DA NOTA FISCAL RESSARCIMENTO', //NF RECIBO FORNECEDOR
      'NF RESSARCIMENTO BAIXADA' //NF RECIBO FORNECEDOR
    ];
    $arSaida[] = $header;
    // dd($lotes);
    // $arr_tot_credito = [];
    // $arr_val_credito = [];
    $valsCredRec = [];
    foreach ($lotes as $lote) {
      if ($lote->titulosSociais->count() > 0) {
        $tits = TituloSocial::whereBetween('created_at', [$dt_criacao, $dt_criacao_fim])->where('id_lote', $lote->id)->get();
        foreach ($tits as $titulo) {
          // $arr_tot_credito[$lote->id][$titulo->id_recibo_fornecedor] = $titulo->id . ";" . (float)$titulo->valor . ";" . Carbon::parse($titulo->created_at)->format('d/m/Y');
          $valsCredRec[$titulo->id_recibo_fornecedor] = (float)$titulo->valor;
          // empty($arr_val_credito[$titulo->id_recibo_fornecedor]) ? $arr_val_credito[$titulo->id_recibo_fornecedor] = (float)$titulo->valor : $arr_val_credito[$titulo->id_recibo_fornecedor] += (float)$titulo->valor;
        }
      }
    }
    foreach ($valsCredRec as $idRec => $valC) {
      $rec = ReciboFornecedorSocial::find($idRec);
      if (empty($rec->valor_gerado)) {
        continue;
      }
      $qtd = (int)$rec->qtd_validados;
      $arSaida[] = [
        $rec->id, // OK Recibo social - nota social
        $rec->created_at->format('Y-m-d H:i:s'), //  OK Recibo social - nota social
        'NACIONAL GAS BUTANO DISTRIBUIDORA LTDA', // OK Recibo social - nota social
        $rec->filial->cnpj,
        $rec->id_fornecedor_recibo, // OK Recibo social - nota social
        $rec->fornecedor->nome, // OK Recibo social - nota social
        $rec->fornecedor->cpf_cnpj, // OK Recibo social - nota social
        'VENDA VALE GÁS SOCIAL',
        $qtd,
        $rec->valor_gerado, //   RECIBO FORNECEDOR
        $rec->nf, // NF RECIBO FORNECEDOR
        $rec->data_pagamento, //NF RECIBO FORNECEDOR
        $rec->is_pago == 1 ? 'SIM' : 'NÃO'
      ];
    }
    $export = new RelatorioLoteSinteticoExport($arSaida);
    // dd($arSaida);
    return \Excel::download($export, 'rel_cobranca_social_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }

  public function contabilidadeDetalhesSaldo(Request $request)
  {
    $notas = NotaDeDebito::query();
    if (!empty($request->id_coligada)) {
      $lotes = NGasLotes::query();
      $lotes->where('id_empresa', $request->id_coligada);
      $lotes = $lotes->where('id_tipo_vale', 1);
      $lotes = $lotes->get();
    }
    if (!empty($request->id_nota)) {
      $notas->where('id', $request->id_nota);
    }
    if (!empty($request->data_inicio)) {
      $notas->where('id', '>', $request->data_inicio);
    }
    if (!empty($request->data_fim)) {
      $notas->where('id', '<', $request->data_fim);
    }
    $notas = $notas->get();

    $header = [
      'num_vale',
      'lote',
      'cnpj',
      'razao_social',
      'nota_debito',
      'recibo',
      'vencimento_vale',
      'vencimento_consumo',
      'valor total credito',
    ];
    $arr_saida[] = $header;

    foreach ($notas as $nt) {
      $lote = $nt->lote;
      $saldoDisponivel = $lote->valesDisponiveisContabilidade();
      // dd($saldoDisponivel);


      if (!empty($saldoDisponivel["vales_fornecedor"])) {
        foreach ($saldoDisponivel["vales_fornecedor"] as $senha_aleatoria => $vale) {
          $rec = ReciboFornecedor::find($vale['id_fornecedor_recibo']);
          $ar = [
            $senha_aleatoria,
            $vale['id_lote'],
            $rec->fornecedor->cpf_cnpj ?? '',
            $rec->fornecedor->nome ?? '',
            $nt->id,
            $vale['id_recibo'],
            $vale['vencimento'],
            $vale['vencimento_consumo'],
            $vale['valor_total_credito']
          ];
          // dd($ar);
          array_push($arr_saida, $ar);
        }
      }
    }
    $export = new RelatorioLoteSinteticoExport($arr_saida);
    return \Excel::download($export, 'contabilidadeDetalhesSaldo_' . Carbon::now()->format('d.m.y') . '.xlsx');
  }
  public function contabilidadeSaldo(Request $request)
  {
    try {
      $id_empresa = $request->id_empresa;
      $data_inicio = $request->data_inicio;
      $data_fim = $request->data_fim;
      $nota_debito = $request->nota_debito;
      $lotes = new NGasLotes;

      if (!empty($id_empresa)) {
        $lotes = $lotes->where('id_empresa', $id_empresa);
      }
      if (!empty($data_inicio)) {
        $lotes = $lotes->where('created_at', '>', $data_inicio);
      }
      if (!empty($data_fim)) {
        $lotes = $lotes->where('created_at', '<', $data_fim);
      }
      if (!empty($nota_debito)) {
        $nd = NotaDeDebito::find($nota_debito);
        if (!empty($nd)) {
          $lotes->where('id', $nd->id_lote);
        }
      }
      $lotes = $lotes->where('id_tipo_vale', 1);

      $lotes = $lotes->get();
      $valor_total_lote = array();
      $valor_total_loteNota = array();
      $valor_total_loteNotaPaga = array();
      $valor_total_deb = 0;
      $arr_tot_credito = array();
      $arr_tot_deb = array();
      $qtd_consumidos = 0;
      $qtd_cad_manual = 0;
      $forns_val = array();
      $lote_val_pago = array();
      $pags = array();
      $recibosAr = [];




      foreach ($lotes as $lote) {
        $ret = $lote->valesDisponiveisContabilidade();
        if (!empty($ret['desc_valores_fornecedor_fix'])) {
          if (sizeOf($ret['desc_valores_fornecedor_fix']) > 0) {
            $pagDesc = $ret['lotePgDesc'];
            // if (!empty($pagDesc))
            // dd($pagDesc);
            foreach ($ret['desc_valores_fornecedor_fix'] as $idNota => $arForn) {
              foreach ($arForn as $id_recibo => $valor) {
                $recibo = ReciboFornecedor::find($id_recibo);
                if (!empty($recibo)) {
                  $arr_tot_credito[$lote->id] = $id_recibo . ";" . (float)$valor . ";" . Carbon::parse($recibo->created_at)->format('d/m/Y');
                  !empty($forns_val[$recibo->fornecedor->nome . "-" . $recibo->fornecedor->cpf_cnpj]) ? $forns_val[$recibo->fornecedor->nome . "-" . $recibo->fornecedor->cpf_cnpj] += (float)$valor : $forns_val[$recibo->fornecedor->nome . "-" . $recibo->fornecedor->cpf_cnpj] = (float)$valor;
                  !empty($valor_total_lote[$lote->id]) ? $valor_total_lote[$lote->id] += (float)$valor : $valor_total_lote[$lote->id]  = (float)$valor;
                  !empty($valor_total_loteNota[$lote->id][$id_recibo]) ? $valor_total_loteNota[$lote->id][$id_recibo] += (float)$valor : $valor_total_loteNota[$lote->id][$id_recibo]  = (float)$valor;
                  if ($recibo->is_pago == 1) {
                    !empty($lote_val_pago[$recibo->id]) ? $lote_val_pago[$recibo->id] += (float)$valor :  $lote_val_pago[$recibo->id] = (float)$valor;
                    !empty($valor_total_loteNotaPaga[$lote->id][$recibo->id]) ? $valor_total_loteNotaPaga[$lote->id][$recibo->id] += (float)$valor : $valor_total_loteNotaPaga[$lote->id][$recibo->id]  = (float)$valor;
                    $pags[$id_recibo] = $pagDesc[key($pagDesc)];
                  }
                  if ($recibo->id_pago == 'credito_manual') {
                    $qtd_consumidos++;
                  } else {
                    $qtd_cad_manual++;
                  }
                }
              }
            }
          }
          if ($lote->valor_total_lote > 0) {
            $arr_tot_deb[$lote->id] = $lote->id . ";" . $lote->valor_total_lote . ";" . Carbon::parse($lote->created_at)->format('d/m/Y');
            $valor_total_deb += (float)$lote->valor_total_lote;
          }
        } else {
        }
        if ($lote->titulosCredito->count() > 0) {
          foreach ($lote->titulosCredito as $titulo) {
            isset($recibosAr[$titulo->lote->id][$titulo->recibo->id]) ? $recibosAr[$titulo->lote->id][$titulo->recibo->id] += (float)$titulo->valor : $recibosAr[$titulo->lote->id][$titulo->recibo->id] = (float)$titulo->valor;
          }
        }
      }

      $header = [
        'id_lote',
        'nome_lote',
        'nome_empresa',
        'nome_fornecedor',
        'cnpj_fornecedor',
        'tipo',
        'numero_recibo',
        'nota_debito_associada',
        'data_nota',
        'numero_nota',
        'valor_debito',
        'valor_credito',
        'qtd_vales',
        'valor_un',
        'valor_consumido_vale',

      ];
      $arr_saida[] = $header;
      $total_creditos = 0;
      $ttooD = 0;
      foreach ($arr_tot_deb as $id => $val) {
        $lote = NGasLotes::find($id);
        $ar = [
          $lote->id,
          $lote->nome_lote,
          $lote->empresa->nome,
          '',
          '',
          'Débito',
          '',
          $lote->notaDebito->id ?? '',
          $lote->notaDebito->created_at ?? '',
          $lote->observacao_ebs,
          GlobalHelper::formataValorReal((float)explode(";", $val)[1]),
          '',
          $lote->total_registros,
          $lote->valor_un,
          ''
        ];
        $ttooD += (float)explode(";", $val)[1];
        array_push($arr_saida, $ar);
      }
      $total_consumidos = 0;
      $tttO = 0;
      $totCred = 0;
      $mainTot = 0;
      // dd($valor_total_loteNota);
      foreach ($recibosAr as $id => $arRecs) {
        $lote = NGasLotes::find($id);
        $este = 0;
        foreach ($arRecs as $id_recibo => $valor) {
          $reci = ReciboFornecedor::find($id_recibo);
          $somaNota = 0;
          if (!empty($valor_total_loteNotaPaga[$lote->id][$id_recibo])) {
            // dd($valor_total_loteNotaPaga);
            $este +=  $valor_total_loteNotaPaga[$lote->id][$id_recibo];
            $somaNota += $valor_total_loteNotaPaga[$lote->id][$id_recibo];
            $totCred += $valor_total_loteNotaPaga[$lote->id][$id_recibo] ?? 0;
            $tttO += $valor_total_loteNotaPaga[$lote->id][$id_recibo] ?? 0;
          }

          $ar = [
            $lote->id,
            $lote->nome_lote,
            '',
            $reci->fornecedor->nome,
            $reci->fornecedor->cpf_cnpj,
            'Crédito',
            $id_recibo,
            $lote->notaDebito->id ?? '',
            $reci->created_at->format('Y-m-d H:i:s') ?? '',
            $reci->nf ?? '',
            '',
            $valor,
            ($valor / $lote->valor_un),
            $lote->valor_un,
            $valor_total_loteNotaPaga[$lote->id][$id_recibo] ?? 0,
          ];
          $mainTot += (float)$valor ?? 0;
          if (!empty($reci->nf)) {
            $total_consumidos += (float)$valor ?? 0;
          }
          array_push($arr_saida, $ar);
        }
        $total_creditos += (float)$valor;
      }
      $lastrow = [
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        ''
      ];
      $arr_saida[] = $lastrow;
      $arr_saida[] = $lastrow;
      $arr_saida[] = $lastrow;

      $lastrow = [
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        "DÉBITO",
        "CRÉDITO",
        '',
        '',
        ''
      ];
      $arr_saida[] = $lastrow;

      $lastrow = [
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        GlobalHelper::formataValorReal($valor_total_deb),
        $mainTot,
        '',
        '',
        $total_consumidos
      ];
      $arr_saida[] = $lastrow;
      $lastrow = [
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        ''
      ];
      $arr_saida[] = $lastrow;
      $arr_saida[] = $lastrow;

      $lastrow = [
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        "TOTAL SALDO",
        GlobalHelper::formataValorReal(((float)$valor_total_deb - (float)$mainTot)),
        '',
        '',
        ''
      ];
      $arr_saida[] = $lastrow;
      $export = new RelatorioLoteSinteticoExport($arr_saida);
      // dd($arr_saida);
      return \Excel::download($export, 'contabilidade_saldo_' . Carbon::now()->format('d.m.y') . '.xlsx');
    } catch (\Exception $e) {
      dd($e);
      return response()->json($e->getMessage());
    }
  }
  private function corrigeTitulosFuncionarios(){

    try{
        $dataCorte = Carbon::today()->subMonths(2)->toDateString();
        $sqlBatimentoTitulosFuncionarios = "
            INSERT INTO titulos_funcionarios (
                id_recibo_fornecedor, senha_aleatoria, id_lote, id_valegas, valor, id_user, id_fornecedor
            )
            SELECT
                v.id_recibo_credito_pagamento,
                v.senha_aleatoria,
                v.id_lote,
                v.id,
                ROUND((r.valor_gerado / r.qtd_validados), 2) AS valor_un,
                210,
                r.id_fornecedor
            FROM ngas_valegas_fase2 v
            LEFT JOIN titulos_funcionarios t ON t.id_valegas = v.id
            INNER JOIN recibo_fornecedor_funcionarios r ON r.id = v.id_recibo_credito_pagamento
            INNER JOIN ngas_lotes l ON v.id_lote = l.id
            WHERE t.id IS NULL
              AND l.id_tipo_vale = 4
              AND r.created_at >= ?
        ";

        DB::statement($sqlBatimentoTitulosFuncionarios, [$dataCorte]);

    }catch(\Exception $e){
        Log::error("Erro ao corrigir titulos funcionarios: " . $e->getMessage());
    }



  }
}
