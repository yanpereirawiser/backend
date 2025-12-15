<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportacaoCarga extends Model
{
  protected $table = 'importacao_cargas';
  /**
   * The attributes that are mass assignable.
   *
   * @var array
   */
  protected $fillable = [
    'mes_ano',
    'status'
  ];

  public function valores()
  {
    return $this->hasMany('App\ImportacaoValores', 'id_carga', 'id');
  }

  public static function atualizaStatusCargaMes($mesReferente)
  {
    ImportacaoCarga::where('mes_ano', $mesReferente)->update(['status' => 0]);
  }

  public static function novaCargaMes($mesReferente)
  {
    return ImportacaoCarga::create([
      'mes_ano' => $mesReferente,
      'status' => 1,
    ]);
  }

  public function getUFsBrasil()
  {
    return [
      'AC',
      'AL',
      'AP',
      'AM',
      'BA',
      'CE',
      'DF',
      'ES',
      'GO',
      'MA',
      'MT',
      'MS',
      'MG',
      'PA',
      'PB',
      'PR',
      'PE',
      'PI',
      'RJ',
      'RN',
      'RS',
      'RO',
      'RR',
      'SC',
      'SP',
      'SE',
      'TO'
    ];
  }

  public function colunasCabecalho()
  {
    return [
      0 => "Mês Vigência",
      1 => "Data Inicial",
      2 => "Empresa",
      3 => "Filial",
      4 => "UF",
      5 => "Município",
      6 => "CNPJ",
      7 => "Revendedor",
      8 => "Endereço",
      9 => "Preço Venda",
      10 => "Custo",
      11 => "Taxa Entrega",
      12 => "Código Filial",
      13 => "Código ERP",
      14 => ""
    ];
  }

  public function validacaoCarga(UploadedFile $file)
  {
    $dados = Excel::toArray(null, $file);
    $linhasQueDevemSerVazias = [0, 1, 2];
    $linhaCabecalho = 3;
    $estructure = [];

    $planilha = $dados[0] ?? [];

    foreach ($planilha as $key => $linha) {
      $numeroLinha = $key + 1;

      if (in_array($key, $linhasQueDevemSerVazias)) {
        $erros = $this->verificaLinhasQueDevemSerVazias($linha, $numeroLinha);
        if (!empty($erros)) {
          $estructure[$numeroLinha] = $erros;
        }
        continue;
      }

      // Valida cabeçalho
      if ($key === $linhaCabecalho) {
        $erros = $this->validaCabecalho($linha, $numeroLinha);
        if (!empty($erros)) {
          $estructure[$numeroLinha] = $erros;
        }
        continue;
      }

      $estructure[$numeroLinha] = $this->validacaoDados($linha, $numeroLinha);
    }
    return $estructure;
  }

  public function verificaLinhasQueDevemSerVazias($linha, $numeroLinha)
  {
    $estructure = [];
    $cabecalho = $this->colunasCabecalho();

    foreach ($linha as $i => $dado) {
      if (!is_null($dado) && $dado !== '') {
        $estructure[] = [
          'error' => true,
          'type' => 'error',
          'mensagem' => 'Esta coluna deve estar vazia, revise o documento.',
          'coluna' => $cabecalho[$i] ?? "Coluna $i"
        ];
      }
    }
    return $estructure;
  }

  public function validaCabecalho($linha, $numeroLinha)
  {
    $estructure = [];
    $cabecalho = $this->colunasCabecalho();

    foreach ($linha as $i => $dado) {
      $valorEsperado = $cabecalho[$i] ?? null;

      if ($valorEsperado && $dado != $valorEsperado) {
        $estructure[] = [
          'error' => true,
          'type' => 'error',
          'mensagem' => "O nome do cabeçalho da coluna deve ser '$valorEsperado', mas encontrado '$dado'",
          'coluna' => $valorEsperado
        ];
      } else {
        $estructure[] = [
          'error' => false,
          'type' => 'success',
          'mensagem' => "",
          'coluna' => $valorEsperado
        ];
      }
    }
    return $estructure;
  }

  public function validacaoDados($linha, $numeroLinha)
  {
    $estruture = [];
    $cabecalho = $this->colunasCabecalho();
    foreach ($linha as $i => $dado) {
      switch ($i) {
        case 0:
          $estruture[] = $this->validaMesVigencia($dado, $cabecalho[$i], $linha[1]);
          break;
        case 1:
          $estruture[] = $this->validaDataInicial($dado, $cabecalho[$i]);
          break;
        case 2:
          $estruture[] = $this->validaEmpresa($dado, $cabecalho[$i]);
          break;
        case 3:
          $estruture[] = $this->validaFilial($dado, $cabecalho[$i]);
          break;
        case 4:
          $estruture[] = $this->validaUF($dado, $cabecalho[$i]);
          break;
        case 5:
          $estruture[] = $this->validaMunicipio($dado, $cabecalho[$i]);
          break;
        case 6:
          $estruture[] = $this->validaCnpj($dado, $cabecalho[$i]);
          break;
        case 7:
          $estruture[] = $this->validaRevendedor($dado, $cabecalho[$i]);
          break;
        case 8:
          $estruture[] = $this->validaEndereco($dado, $cabecalho[$i]);
          break;
        case 9:
          $estruture[] = $this->validaPrecoDeVenda($dado, $cabecalho[$i]);
          break;
        case 10:
          $estruture[] = $this->validaCusto($dado, $cabecalho[$i]);
          break;
        case 11:
          $estruture[] = $this->validaTaxaEntrega($dado, $cabecalho[$i]);
          break;
        case 12:
          $estruture[] = $this->validaCodigoFilial($dado, $cabecalho[$i]);
          break;
        case 13:
          $estruture[] = $this->validaCodigoEBS($dado, $cabecalho[$i]);
          break;
      }
    }
    return $estruture;
  }

  public function validaMesVigencia($dado, $coluna, $data_inicial)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    if (!$this->validaDataExcel($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "A data é inválida",
        'coluna' => $coluna
      ];
    }
    $dado = Carbon::instance(ExcelDate::excelToDateTimeObject($dado));
    $data_inicial = Carbon::instance(ExcelDate::excelToDateTimeObject($data_inicial));
    $dadoCarbon = Carbon::parse($dado)->startOfMonth();
    $dataInicialCarbon = Carbon::parse($data_inicial)->startOfMonth();
    if ($dadoCarbon->greaterThanOrEqualTo($dataInicialCarbon)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O mês de vigência precisa ser menor que o campo 'Data Inicial'",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaDataInicial($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    if (!$this->validaDataExcel($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "A data é inválida",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaEmpresa($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    if (strlen($dado) != 9) {
      return [
        'error' => true,
        'type' => 'warning',
        'mensagem' => "O código da empresa parece inválido (esperado 9 caracteres)",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaFilial($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaUF($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    if (strlen($dado) != 2) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "A UF deve ter exatamente 2 caracteres",
        'coluna' => $coluna
      ];
    }

    $ufs = $this->getUFsBrasil();

    if(!in_array($dado, $ufs)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "A UF informada é inválida.",
        'coluna' => $coluna
      ];
    }


    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaMunicipio($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaCnpj($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    if (strlen($dado) != 14) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O CNPJ deve ter exatamente 14 caracteres",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaRevendedor($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaEndereco($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaPrecoDeVenda($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    if (!preg_match('/^\d+(\.\d{1,2})?$/', $dado)) {
      return [
        'error' => true,
        'type' => 'warning',
        'mensagem' => "O formato do preço pode estar incorreto (use: 0.00)",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaCusto($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    if (!preg_match('/^\d+(\.\d{1,2})?$/', $dado)) {
      return [
        'error' => true,
        'type' => 'warning',
        'mensagem' => "O formato do custo pode estar incorreto (use: 0.00)",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaTaxaEntrega($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaCodigoFilial($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaCodigoEBS($dado, $coluna)
  {
    if (is_null($dado) || empty($dado)) {
      return [
        'error' => true,
        'type' => 'error',
        'mensagem' => "O campo é obrigatório",
        'coluna' => $coluna
      ];
    }

    return [
      'error' => false,
      'type' => 'success',
      'mensagem' => "",
      'coluna' => $coluna
    ];
  }

  public function validaDataExcel($date)
  {
    if (is_numeric($date) && ExcelDate::isDateTimeFormatCode($date) === false) {
      try {
        $date = Carbon::instance(ExcelDate::excelToDateTimeObject($date));
        return true;
      } catch (\Exception $e) {
        return false;
      }
    }
  }
}
