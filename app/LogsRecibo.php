<?php


namespace App;


use Illuminate\Database\Eloquent\Model;


class LogsRecibo extends Model

{
  protected $fillable = [
    'user_id',
    'recibo_fornecedor_funcionarios_id',
    'recibo_fornecedor_social_id',
    'recibo_fornecedor_valegas_id',
    'ip',
    'coluna',
    'antigo',
    'novo',
    'data_criacao'
  ];

  protected $table = 'log_recibos';

  private static $camposLogaveis = [
    'nf',
    'id_fornecedor',
    'id_filial',
  ];

  public static function getCamposLogaveis()
  {
    return self::$camposLogaveis;
  }

  public static function criarLog(
    $tipo,
    $id,
    $coluna,
    $valorAntigo,
    $valorNovo
  ) {

    $valoresIdsRecibo = [
      'recibo_fornecedor_funcionarios_id' => $tipo == 'funcionarios' ? $id : null,
      'recibo_fornecedor_social_id' => $tipo == 'social' ? $id : null,
      'recibo_fornecedor_valegas_id' => $tipo == 'coligado' ? $id : null
    ];

    $log = new LogsRecibo();
    $log->fill($valoresIdsRecibo);
    $log->coluna = $coluna;
    $log->antigo = $valorAntigo;
    $log->novo = $valorNovo;
    $log->ip = request()->ip();
    $log->user_id = auth()->id();

    $log->save();

    return $log;
  }
}
