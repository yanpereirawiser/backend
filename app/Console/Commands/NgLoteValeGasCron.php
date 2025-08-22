<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\NGas\NGasLotes;
use App\GlobalHelper;
use App\NGas\NGasValeGasFase2;
use Illuminate\Support\Facades\Storage;

class NgLoteValeGasCron extends Command
{
  /**
   * The name and signature of the console command.
   *
   * @var string
   */
  protected $signature = 'valeGas:cron';

  /**
   * The console command description.
   *
   * @var string
   */
  protected $description = 'Importação de vales de gás';

  /**
   * Create a new command instance.
   *
   * @return void
   */
  public function __construct()
  {
    parent::__construct();
  }

  /**
   * Execute the console command.
   *
   * @return mixed
   */
  public function handle()
  {
    try {
      $this->info('/Start ');
      $this->info('Pesquisando lotes.. ');
      $lotes = NGasLotes::where(['id_status_lote' => 1, 'importacao_ativa' => 0])->get();
      if ($lotes->count() > 0) {
        $this->info('Lotes encontrados.. Iniciando..');
        foreach ($lotes as $lote) {
          $lote->importacao_ativa = 1;
          $lote->save();
          if (empty($lote->arquivo)) {
            $this->info('Criando Lote por quantidade.. Aguarde enquanto geramos os códigos aleatórios');
            $this->info($lote->id);
            for ($i = 1; $i <= $lote->total_registros; $i++) {
              $this->info($i);
              $vales = NGasValeGasFase2::where(['cod_seq' => $i, 'id_lote' => $lote->id])->get();
              if ($vales->count() > 0) {
                continue;
              }
              $senha = GlobalHelper::geraSenhaNgas();
              $pass = false;
              while ($pass == false) {
                if (NGasValeGasFase2::where('senha_aleatoria', $senha)->count() > 0) {
                  $senha = GlobalHelper::geraSenhaNgas();
                } else {
                  $pass = true;
                }
              }
              $this->info($i . " - " . $senha);
              NGasValeGasFase2::create([
                'cod_seq' => $i,
                'senha_aleatoria' => $senha,
                'data_validade' => $lote->data_vencimento,
                'id_lote' => $lote->id,
                'is_disponivel' => 1
              ]);
              if ($i % 6 == 0) {
                $lote->perc_importacao = round($i / $lote->total_registros, 2) * 100;
                $lote->total_importados = $i;
                $lote->save();
              }
            }
            $lote->perc_importacao = round(--$i / $lote->total_registros, 2) * 100;
            $lote->total_importados = $i;
            $lote->id_status_lote = 2;
            $lote->importacao_ativa = 0;
            $lote->save();
            $this->info('Encerrando..');
          } else {
            //importacao de arquivo
            $this->info('Procurando arquivo para inicio de importacao..');
            //processo de importação
            $file = Storage::get('uploads/' . $lote->arquivo);
            // $this->info($file);
            $linhas = explode("\r\n", $file);
            $qtdRegistros = 0;
            $linhas_ignoradas = [];
            foreach ($linhas as $ctr => $q) {
              $q = str_replace('"', "", $q);
              if ($q == "senha_aleatoria"  || $q == "numerovale" || $q == "" || empty($q)) {
                $linhas_ignoradas[$ctr] = $q;
                continue;
              } else {
                try {
                  NGasValeGasFase2::create([
                    'cod_seq' => $ctr,
                    'senha_aleatoria' => $q,
                    'data_validade' => $lote->data_vencimento,
                    'id_lote' => $lote->id,
                    'is_disponivel' => 1
                  ]);
                } catch (\Exception $e) {
                  $senha = GlobalHelper::geraSenhaNgas();
                  $pass = false;
                  while ($pass == false) {
                    if (NGasValeGasFase2::where('senha_aleatoria', $senha)->count() > 0) {
                      $senha = GlobalHelper::geraSenhaNgas();
                    } else {
                      $pass = true;
                    }
                  }
                  NGasValeGasFase2::create([
                    'cod_seq' => $ctr,
                    'senha_aleatoria' => $senha,
                    'data_validade' => $lote->data_vencimento,
                    'id_lote' => $lote->id,
                    'is_disponivel' => 1
                  ]);
                  $linhas_ignoradas[$ctr] = $q;
                }
                $qtdRegistros++;
                if ($qtdRegistros % 6 == 0) {
                  $lote->perc_importacao = round($qtdRegistros / $lote->total_registros, 2) * 100;
                  $lote->total_importados = $qtdRegistros;
                  $lote->save();
                }
              }
            }
            $lote->perc_importacao = round($qtdRegistros / $lote->total_registros, 2) * 100;
            $lote->total_importados = $qtdRegistros;
            $lote->id_status_lote = 2;
            $lote->importacao_ativa = 0;
            $lote->save();
            $this->info('Encerrando..');
          }
        }
      } else {
        $this->info('sem lotes para iniciar/importar');
      }
    } catch (\Exception $e) {
      $this->info('Algo deu errado.. ' . $e);
    }

    $this->info('Processo concluido..');
  }
}
