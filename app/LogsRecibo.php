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
}
