<?php

namespace App\NGas;

use App\NotaDeCredito;
use App\ReciboFornecedor;
use App\ReciboFornecedorSocial;
use App\TituloDeCredito;
use App\TituloSocial;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class NGasLotes extends Model
{
  /**
   * The table associated with the model.
   *
   * @var string
   */
  protected $table = 'ngas_lotes';

  /**
   * The attributes that are mass assignab
   */
  protected $fillable = [
    'id',
    'nome_lote',
    'id_status_lote',
    'id_empresa',
    'id_user',
    'data_criacao',
    'data_vencimento',
    'perc_importacao',
    'id_filial',
    'id_tipo_vale',
    'vencimento_validacao_revenda',
    'nome_antigo_arquivo',
    'total_registros',
    'total_importados',
    'valor_un',
    'valor_total_lote',
    'arquivo',
    'observacao_ebs',
    'data_validacao_ebs',
    'ebs_valido',
    'importacao_ativa',
    'nota_fiscal_sap',
    'documento_faturamento_sap',
  ];

  public function exportarCsvGrafica()
  {
    // dd($this->id);
    return NGasValeGasFase2::select(['id', 'cod_seq', 'senha_aleatoria'])->where('id_lote', $this->id)->orderByRaw('CONVERT(cod_seq, SIGNED) asc')->get()->toArray();

    // dd($vales);
  }
  public function tipoVale()
  {
    return $this->hasOne('App\NGas\NGasTiposVale', 'id', 'id_tipo_vale');
  }
  public function status()
  {
    return $this->hasOne('App\NGas\LoteStatus', 'id', 'id_status_lote');
  }
  public function historicoStatus()
  {
    return $this->hasMany('App\NGas\LoteLog', 'id_lote', 'id');
  }
  public function empresa()
  {
    return $this->hasOne('App\NGas\NGasEmpresas', 'id', 'id_empresa');
  }
  public function filial()
  {
    return $this->hasOne('App\NGas\NGasFiliais', 'id', 'id_filial');
  }
  public function vales()
  {
    return $this->hasMany('App\NGas\NGasValeGasFase2', 'id_lote', 'id');
  }

  public function notaDebito()
  {
    return $this->hasOne('App\NotaDeDebito', 'id_lote', 'id');
  }
  public function notaSocial()
  {
    return $this->hasOne('App\NGas\NGasNotasSociais', 'id_lote', 'id');
  }

  public function nfsGov()
  {
    if ($this->id_tipo_vale == 1) {
      return [];
    }
    return $this->hasMany('App\NGasNFGov', 'id_nota_social', 'id');
  }


  public function recibos()
  {
    return $this->hasMany('App\ReciboFornecedor', 'id', 'id_lote');
  }
  public function recibosSociais()
  {
    return $this->hasMany('App\ReciboFornecedorSocial', 'id', 'id_lote');
  }

  public function valesDisponiveisContabilidade()
  {
    try {
      $n = TituloDeCredito::where('id_lote', $this->id)->get();
      $arDesc = [];
      $arDescFix = [];
      $arValesForn = [];
      $arrVales = [];
      $recibos = [];
      $vales_fornecedor = [];
      $data = [];
      $lotePago = [];
      $arFornVal = [];
      $arFornValDesc = [];
      $lotePg = [];
      if ($n->count() > 0) {
        $valor_credito = 0;
        foreach ($n as $ng) {
          $rec = $ng->recibo;
          empty($arFornVal[$ng->id_recibo_fornecedor]) ? $arFornVal[$ng->id_recibo_fornecedor] = (float)$this->valor_un : $arFornVal[$ng->id_recibo_fornecedor] += (float)$this->valor_un;
          // empty($arFornValDes[$ng->id_recibo_fornecedor]) ? $arFornVal[$ng->id_recibo_fornecedor] = (float)$this->valor_un : $arFornVal[$ng->id_recibo_fornecedor] += (float)$this->valor_un;

          if (!empty($rec)) {
            empty($recibos[$rec->id]) ? $recibos[$rec->id] = $this->valor_un : $recibos[$rec->id] += $this->valor_un;
            $valor_credito += $rec->valor_gerado > 0 ? $rec->valor_gerado : 0;
            $vencimento_consumo = Carbon::parse($rec->created_at)->format("Y-m-d H:i:s");
            $id_recibo  =  $rec->id;
            empty($arDescFix[$this->id][$id_recibo]) ? $arDescFix[$this->id][$id_recibo] = (float)$this->valor_un : $arDescFix[$this->id][$id_recibo] += (float)$this->valor_un;
          }
          if (!empty($rec->id)) {
            empty($lotePago[$ng->id_fornecedor]) ? $lotePago[$ng->id_fornecedor] = (float)$this->valor_un  : $lotePago[$ng->id_fornecedor] += (float)$this->valor_un;
            empty($lotePg[$rec->id]) ? $lotePg[$rec->id] = (float)$this->valor_un  : $lotePg[$rec->id] += (float)$this->valor_un;
          }
          $vales_fornecedor[$ng->senha_aleatoria] = [
            'id_fornecedor_recibo' => $ng->id_fornecedor,
            'id_recibo' => $rec->id ?? '',
            'id_lote' => $this->id,
            'valor' => $this->valor_un,
            'vencimento' => $this->data_vencimento,
            'vencimento_consumo' => $vencimento_consumo ?? '',
            'valor_total_credito' => $valor_credito ?? 0,
          ];
          empty($arDesc[$ng->id_fornecedor]) ? $arDesc[$ng->id_fornecedor] = (float)$this->valor_un : $arDesc[$ng->id_fornecedor] += (float)$this->valor_un;
          empty($arValesForn[$ng->id_fornecedor]) ? $arValesForn[$ng->id_fornecedor] = (string)$ng->senha_aleatoria : $arValesForn[$ng->id_fornecedor] .= "," . (string)$ng->senha_aleatoria;
          array_push($arrVales, $ng->senha_aleatoria);
        }

        $ss = 0;
        foreach ($arFornVal as $i => $j) {
          $ss += $j;
        }
        $data = [
          'count' => $n->count(),
          'tipo' => 'credito',
          'valor_un_lote' => $this->valor_un,
          'valor_tot_lote' => $this->valor_total_lote,
          'lote_id' => $this->id,
          'valor_total_contabilidade' => array_sum($arDesc),
          'desc_valores_fornecedor' => $arDesc,
          'desc_valores_fornecedor_fix' => $arDescFix,
          'desc_recibos' => $recibos,
          'vales_fornecedor' => $vales_fornecedor,
          'desc_vales_fornecedor' => $arValesForn,
          'lotePagoDesc' => $lotePago ?? [],
          'arFornVal' => $arFornVal ?? [],
          'arFornValDesc' => $arFornValDesc ?? [],
          'lotePgDesc' => $lotePg ?? [],
          'implode_validados' => implode(',', $arrVales)
        ];
      }


      return $data;
    } catch (\Exception $e) {
      dd($e, $this);
    }
  }
  public function valesDisponiveisContabilidadeSocial()
  {
    try {
      // $n = TituloSocial::where('id_lote', $this->id)->get();
      // $arDesc = [];
      // $arDescFix = [];
      // $arValesForn = [];
      // $arrVales = [];
      // $recibos = [];
      // $vales_fornecedor = [];
      // $data = [];
      // $lotePago = [];
      // $lotePg = [];
      // if ($n->count() > 0) {
      //   foreach ($n as $ng) {
      //     // $rec = ReciboFornecedorSocial::where('validados','like',"%$ng->senha_aleatoria%")->get();
      //     $rec = $ng->recibo;
      //     if (!empty($rec)) {
      //       empty($recibos[$rec->id]) ? $recibos[$rec->id] = $ng->lote->valor_un : $recibos[$rec->id] += $ng->lote->valor_un;
      //       $valor_credito = $rec->is_pago == 1 ? $ng->lote->valor_un : 0;
      //       $vencimento_consumo = Carbon::parse($rec->created_at)->format("Y-m-d H:i:s");
      //       $id_recibo  =  $rec->id;
      //       $vales_fornecedor[$ng->senha_aleatoria] = [
      //         'id_fornecedor_recibo' => $ng->id_fornecedor,
      //         'id_recibo' => $id_recibo ?? '',
      //         'is_pago' => $rec->is_pago == 1 ? 'SIM' : 'NÃO',
      //         'nf' => $rec->nf,
      //         'data_pagamento' => $rec->data_pagamento,
      //         'id_lote' => $this->id,
      //         'valor' => $ng->lote->valor_un,
      //         'vencimento' => $ng->lote->data_vencimento,
      //         'vencimento_consumo' => $vencimento_consumo ?? '',
      //         'valor_total_credito' => $valor_credito ?? 0,
      //       ];
      //     }

      //     array_push($arrVales, $ng->senha_aleatoria);
      //   }
      //   $data = [
      //     'count' => $n->count(),
      //     'tipo' => 'credito',
      //     'valor_un_lote' => $this->valor_un,
      //     'valor_tot_lote' => $this->valor_total_lote,
      //     'lote_id' => $this->id,
      //     'valor_total_contabilidade' => array_sum($arDesc),
      //     'desc_valores_fornecedor' => $arDesc,
      //     'desc_valores_fornecedor_fix' => $arDescFix,
      //     'desc_recibos' => $recibos,
      //     'vales_fornecedor' => $vales_fornecedor,
      //     'desc_vales_fornecedor' => $arValesForn,
      //     'lotePagoDesc' => $lotePago ?? [],
      //     'lotePgDesc' => $lotePg ?? [],
      //     'implode_validados' => implode(',', $arrVales)
      //   ];
      // }
      //Contabilidade Via Query - Correção de Performance - Amarildo 27/07/2022
      $sql = "SELECT a.id_lote,
              'credito' AS tipo,
              l.valor_un AS valor_un_lote,
              l.valor_total_lote AS 'valor_tot_lote',
              a.id_fornecedor,
              r.nf,
              r.is_pago,
              f.nome,
              f.cpf_cnpj,
              a.id_recibo_fornecedor,
              COUNT(*) AS qtdVales,
              SUM(a.valor) AS 'valor_total_contabilidade'

              FROM titulos_sociais a
              INNER JOIN ngas_lotes l ON a.id_lote = l.id
              left JOIN recibo_fornecedor_social r ON a.id_recibo_fornecedor = r.id
              LEFT JOIN ngas_fornecedores f ON f.id = r.id_fornecedor
              WHERE a.id_lote = $this->id
              -- AND r.nf IS not null
              GROUP BY a.id_lote,a.id_fornecedor,a.id_recibo_fornecedor";
      $q = DB::select($sql);
      $tot_regs = 0;
      if(sizeOf($q)>0){
        foreach($q as $reg){
          empty($recibos[$reg->id_recibo_fornecedor]) ? $recibos[$reg->id_recibo_fornecedor] = $reg->valor_total_contabilidade : $recibos[$reg->id_recibo_forneceor] += $reg->valor_total_contabilidade;

          $tot_regs += $reg->qtdVales;
          if (!empty($reg->nf)) {
            empty($lotePago[$reg->id_fornecedor]) ? $lotePago[$reg->id_fornecedor] = (float)$reg->valor_un_lote  : $lotePago[$reg->id_fornecedor] += (float)$reg->valor_un_lote;
            empty($lotePg[$reg->id_recibo_fornecedor]) ? $lotePg[$reg->id_recibo_fornecedor] = (float)$reg->valor_un_lote  : $lotePg[$reg->id_recibo_fornecedor] += $reg->valor_un_lote ;
          }
          empty($arDescFix[$reg->id_lote][$reg->id_recibo_fornecedor]) ? $arDescFix[$reg->id_lote][$reg->id_recibo_fornecedor] = (float)$reg->valor_un_lote : $arDescFix[$reg->id_lote][$reg->id_recibo_fornecedor] += (float)$reg->valor_un_lote;
          empty($arDesc[$reg->id_fornecedor]) ? $arDesc[$reg->id_fornecedor] = (float)$reg->valor_un_lote : $arDesc[$reg->id_fornecedor] += (float)$reg->valor_un_lote;
          // empty($arValesForn[$reg->id_fornecedor]) ? $arValesForn[$reg->id_fornecedor] = (string)$reg->senha_aleatoria : $arValesForn[$rec->id_fornecedor] .= "," . (string)$ng->senha_aleatoria;
        }
      }
    $data = [
      'count' => $tot_regs,
      'tipo' => 'credito',
      'valor_un_lote' => $this->valor_un,
      'valor_tot_lote' => $this->valor_total_lote,
      'lote_id' => $this->id,
      'valor_total_contabilidade' => !empty($arDesc) ? array_sum($arDesc) : 0,
      'desc_valores_fornecedor' => !empty($arDesc) ? $arDesc : [],
      'desc_valores_fornecedor_fix' => !empty($arDescFix) ? $arDescFix : [],
      'desc_recibos' => $recibos ?? [],
      // 'vales_fornecedor' => $vales_fornecedor,
      // 'desc_vales_fornecedor' => $arValesForn,
      'lotePagoDesc' => $lotePago ?? [],
      'lotePgDesc' => $lotePg ?? [],
      // 'implode_validados' => implode(',', $arrVales)
    ];
      // dd($data);
      return $data;
    } catch (\Exception $e) {
      dd($e, $this);
    }
  }

  public function valesDisponiveisContabilidadePorFornecedor()
  {
    try {
      // $idsLotes = NGasLotes::where('id_tipo_vale',1)->select('id')->get();
      $n = NGasValeGasFase2::where('id_lote', $this->id)
        // ->whereIn('id_lote',$idsLotes)
        // ->whereNull('id_recibo_credito_pagamento')
        ->whereNotNull('id_fornecedor_recibo')
        ->get();
      $arDesc = [];
      $arValesForn = [];
      $arrVales = [];
      $recibos = [];
      $data = [];
      if ($n->count() > 0) {
        foreach ($n as $ng) {
          $rec = ReciboFornecedor::where('validados', 'like', "%$ng->senha_aleatoria%")->get();
          if ($rec->count() > 0) {
            $rec = $rec->first();
            $recibos[$ng->senha_aleatoria] = $rec->id;
          }
          empty($arDesc[$ng->id_fornecedor_recibo]) ? $arDesc[$ng->id_fornecedor_recibo] = (float)$ng->lote->valor_un : $arDesc[$ng->id_fornecedor_recibo] += (float)$ng->lote->valor_un;
          empty($arValesForn[$ng->id_fornecedor_recibo]) ? $arValesForn[$ng->id_fornecedor_recibo] = (string)$ng->senha_aleatoria : $arValesForn[$ng->id_fornecedor_recibo] .= "," . (string)$ng->senha_aleatoria;
          array_push($arrVales, $ng->senha_aleatoria);
        }
        $data = [
          'count' => $n->count(),
          'tipo' => 'credito',
          'valor_un_lote' => $n->first()->lote->valor_un,
          'valor_tot_lote' => $n->first()->lote->valor_total_lote,
          'lote_id' => $n->first()->lote->id,
          'valor_total_contabilidade' => $rec->qtd_validos * ($n->first()->lote->valor_un),
          'desc_valores_fornecedor' => $arDesc,
          'desc_recibos' => $recibos,
          'desc_vales_fornecedor' => $arValesForn,
          'implode_validados' => implode(',', $arrVales)
        ];
        // dd($data);
      }


      return $data;
    } catch (\Exception $e) {
      // dd($e,$this);
    }
  }
  public function valesDisponiveisContabilidadeSocialPorFornecedor()
  {
    try {
      $idsLotes = NGasLotes::where('id_tipo_vale', 2)->select('id')->get();

      $n = NGasValeGasFase2::where('id_lote', $this->id)
        // ->whereIn('id_lote',$idsLotes)
        // ->whereNull('id_recibo_credito_pagamento')
        ->whereNotNull('id_fornecedor_recibo')
        ->get();
      $arDesc = [];
      $arValesForn = [];
      $arrVales = [];
      $recibos = [];
      $data = [];
      if ($n->count() > 0) {
        foreach ($n as $ng) {
          $rec = ReciboFornecedorSocial::where('validados', 'like', "%$ng->senha_aleatoria%")->get();
          if ($rec->count() > 0) {
            $rec = $rec->first();
            $recibos[$ng->senha_aleatoria] = $rec->id;
          }
          empty($arDesc[$ng->id_fornecedor_recibo]) ? $arDesc[$ng->id_fornecedor_recibo] = (float)$ng->lote->valor_un : $arDesc[$ng->id_fornecedor_recibo] += (float)$ng->lote->valor_un;
          empty($arValesForn[$ng->id_fornecedor_recibo]) ? $arValesForn[$ng->id_fornecedor_recibo] = (string)$ng->senha_aleatoria : $arValesForn[$ng->id_fornecedor_recibo] .= "," . (string)$ng->senha_aleatoria;
          array_push($arrVales, $ng->senha_aleatoria);
        }
        $data = [
          'count' => $n->count(),
          'tipo' => 'credito',
          'valor_un_lote' => $n->first()->lote->valor_un,
          'valor_tot_lote' => $n->first()->lote->valor_total_lote,
          'lote_id' => $n->first()->lote->id,
          'valor_total_contabilidade' => $rec->qtd_validos * ($n->first()->lote->valor_un),
          'desc_valores_fornecedor' => $arDesc,
          'desc_recibos' => $recibos,
          'desc_vales_fornecedor' => $arValesForn,
          'implode_validados' => implode(',', $arrVales)
        ];
      }
      return $data;
    } catch (\Exception $e) {
      // dd($e,$this);
    }
  }

  public function valesPagosFornecedor()
  {
    try {
      $n = NGasValeGasFase2::where('id_lote', $this->id)
        // ->whereNotNull('id_recibo_credito_pagamento')
        ->whereNotNull('id_fornecedor_recibo')
        ->get();
      $arDesc = [];
      $arValesForn = [];
      $arrVales = [];
      $recibos = [];
      $data = [];
      if ($n->count() > 0) {
        foreach ($n as $ng) {
          $rec = ReciboFornecedor::where('validados', 'like', "%$ng->senha_aleatoria%")->get();
          if ($rec->count() > 0) {
            $rec = $rec->first();
            $recibos[$ng->senha_aleatoria] = $rec->id;
          }
          empty($arDesc[$ng->id_fornecedor_recibo]) ? $arDesc[$ng->id_fornecedor_recibo] = (float)$ng->lote->valor_un : $arDesc[$ng->id_fornecedor_recibo] += (float)$ng->lote->valor_un;
          empty($arValesForn[$ng->id_fornecedor_recibo]) ? $arValesForn[$ng->id_fornecedor_recibo] = (string)$ng->senha_aleatoria : $arValesForn[$ng->id_fornecedor_recibo] .= "," . (string)$ng->senha_aleatoria;
          array_push($arrVales, $ng->senha_aleatoria);
        }
        $data = [
          'count' => $n->count(),
          'tipo' => 'credito',
          'valor_un_lote' => $n->first()->lote->valor_un,
          'valor_tot_lote' => $n->first()->lote->valor_total_lote,
          'lote_id' => $n->first()->lote->id,
          'valor_total_contabilidade' => $n->count() * ($n->first()->lote->valor_un),
          'desc_valores_fornecedor' => $arDesc,
          'desc_recibos' => $recibos,
          'desc_vales_fornecedor' => $arValesForn,
          'implode_validados' => implode(',', $arrVales)
        ];
      }


      return $data;
    } catch (\Exception $e) {
      // dd($e,$this);
    }
  }

  public function creditoDisponivel()
  {
    $tits = TituloDeCredito::where(['id_lote' => $this->id])
      ->select(DB::raw('sum( valor ) as valor_total'))
      ->whereNotNull('id_valegas')
      ->get();
    return $tits->first()->valor_total ?? 0;
  }
  public function creditoDisponivelSocial()
  {
    $tits = TituloSocial::where(['id_lote' => $this->id])
      ->select(DB::raw('sum( valor ) as valor_total'))
      ->whereNotNull('id_valegas')
      ->get();
    return $tits->first()->valor_total ?? 0;
  }
  public function creditoConsumidoDetalhado()
  {
    $tits = NotaDeCredito::where(['id_lote' => $this->id])
      ->select(DB::raw('sum( valor_gerado ) as valor_total,id_fornecedor'))
      ->where('is_pago', 1)
      ->groupBy('id_fornecedor')
      ->get();
    // dd($tits);
    $arr = array();
    if ($tits->count() > 0) {
      foreach ($tits as $tit) {
        $arr[$tit->id_fornecedor . "-" . NGasFornecedores::find($tit->id_fornecedor)->nome] = $tit->valor_total;
      }
      return $arr;
    }
    return [];
  }
  public function creditoConsumido()
  {
    $tits = NotaDeCredito::where(['id_lote' => $this->id])
      ->select(DB::raw('sum( valor_gerado ) as valor_total,id_fornecedor'))
      ->where('is_pago', 1)
      ->groupBy('id_fornecedor')
      ->get();
    // dd($tits);
    $tot = 0;
    if ($tits->count() > 0) {
      foreach ($tits as $tit) {
        $tot += $tit->valor_total;
      }
    }
    return $tot;
  }

  public function titulosCredito()
  {
    return $this->hasMany('App\TituloDeCredito', 'id_lote', 'id');
  }
  public function titulosSociais()
  {
    return $this->hasMany('App\TituloSocial', 'id_lote', 'id');
  }

  public function qtdValesPendentes()
  {
    return NGasValeGasFase2::where(['id_lote' => $this->id, 'is_disponivel' => 1])->get()->count();

    // return $this->hasMany('App\NGas\NGasValeGasFase2','id_lote','id');
  }
  public function qtdValesUtilizados()
  {

    return NGasValeGasFase2::where(['id_lote' => $this->id, 'is_disponivel' => 0])->get()->count();
    // return $this->hasMany('App\NGas\NGasValeGasFase2','id_lote','id');
  }
}
