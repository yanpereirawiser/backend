<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
// use Maatwebsite\Excel\Concerns\FromCollection;

class RelatorioLoteSinteticoExport implements FromArray
{
  // protected $data_vencimento;
  // protected $id_empresa;
  // protected $status;
    protected $arr;

    public function __construct(array $arr)
    {
        $this->arr = $arr;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function array(): array
    {
        return $this->arr;
    }
}
