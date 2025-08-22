<?php

namespace App\Imports;

use App\ImportacaoValores;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithProgressBar;
use Maatwebsite\Excel\Concerns\RemembersRowNumber;
use Maatwebsite\Excel\Events\AfterImport;
use App\Jobs;
use App\AcompanhamentoImportacao;
use App\ImportacaoCarga;
use App\NGas\NGasFiliais;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Row;
Use PhpOffice\PhpSpreadsheet\Shared\Date;

class CargaImport implements ToModel, WithHeadingRow, WithEvents, WithChunkReading, ShouldQueue
{
    use Importable;
    use RemembersRowNumber;
    public $idCarga = '';
    public $acomp = '';
    public $totRows = 0;
    public $id = '';
    public function __construct($idCarga, $acomp,$idAcomp){
        $this->idCarga = $idCarga;
        // $this->acomp = $acomp;
        $this->acomp = AcompanhamentoImportacao::find($idAcomp);
        // $this->id = session('import');
        if(!empty($this->acomp)){
            $this->acomp->total_linhas = $this->totRows;
            $this->acomp->save();
        }

    }
    /**
     * @param array $row
     *
     * @return ImportacaoValores|null
     */
    public function calculaPercentual($totRows,$numAtual){
        $perc = ($numAtual / $totRows)*100;
        return $perc;
    }
    public function model(array $row)
    {

        if(sizeOf($row)<2){
            $this->acomp->status = 0;
            $this->acomp->save();
            $carga = ImportacaoCarga::find($this->idCarga);
            $carga->status= 0;
            $carga->save();
            throw new \Exception('Erro ao importar arquivo, verifique se o arquivo está no formato correto');
        }

        $linhaAtual = $this->getRowNumber();

        if((int)$linhaAtual%6==0 || $this->totRows == $linhaAtual){
            $calculaPerc = $this->calculaPercentual($this->totRows,$linhaAtual);
            $this->acomp->percentual = $calculaPerc;
            $this->acomp->save();
            Log::debug($linhaAtual." - ".$calculaPerc."%");
        }
        if($linhaAtual == 10){
            $this->acomp->total_linhas = $this->totRows;
            $this->acomp->save();
        }
        // Log::debug($row);
        if(!empty($row['filial'])){
            $ar = explode('_',$row['codigo_filial']);
            $codFilial = $ar[1]." ".$ar[2];

            $filial  = NGasFiliais::where('razao_social','like','%'.$codFilial.'%')->get();
            $idFilial = 0;
            if($filial->count()>0){
                $filial = $filial->first();
                $idFilial = $filial->id;
            }
            $obj =  [
                'mes_ano' => !empty($row['mes_de_vigencia']) ? Date::excelToDateTimeObject(intval($row['mes_de_vigencia']))->format('Y-m-d') : '',
                'data_inicial'=>!empty($row['data_inicial']) ? Date::excelToDateTimeObject(intval($row['data_inicial']))->format('Y-m-d') : '',
                'empresa'=>$row['empresa'],
                'filial'=>$row['filial'],
                'uf'=>$row['uf'],
                'municipio'=>$row['municipio'],
                'cnpj_cliente'=>$row['cnpj_cliente'],
                'revendedor'=>$row['revendedor'],
                'endereco'=>$row['endereco'],
                'id_carga'=>$this->idCarga,
                'preco_venda'=>$row['preco_de_venda'],
                'custo'=>$row['custo'],
                'taxa_entrega'=>$row['taxa_de_entrega'],
                'codigo_ebs' => $row['codigo_ebs'],
                'id_filial' => $idFilial,
                'codigo_filial'=>$row['codigo_filial'],
            ];



            return new ImportacaoValores($obj);
        }

    }
    public function headingRow(): int
    {
        return 4;
    }
    public function chunkSize(): int
    {
        return 1000;
    }
    public function registerEvents(): array
    {
        return [
            BeforeImport::class => function (BeforeImport $event) {
                $totalRows = $event->getReader()->getTotalRows();
                $this->totRows = array_values($totalRows)[0];

                // $this->acomp->start = Carbon::now();

            },
            AfterImport::class => function (AfterImport $event) {
                $this->acomp->end = Carbon::now();
                $this->acomp->status = 0;
                $this->acomp->save();
            },
        ];
    }

}
