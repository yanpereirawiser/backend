<?php

namespace App\Jobs;

use App\Imports\CargaImport;
use App\Imports\PlanilhaImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Maatwebsite\Excel\Facades\Excel;
// use Illuminate\Bus\Batchable;

class CargaImportacaoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    protected $file;
    protected $acomp;
    protected $idCarga;
    protected $idAcomp;
    
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($file,$acomp,$idCarga,$idAcomp)
    {
        $this->file      = $file;
        $this->acomp     = $acomp;
        $this->idCarga     = $idCarga;
        $this->idAcomp     = $idAcomp;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Excel::import(
            new CargaImport(
                $this->idCarga,
                $this->acomp,
                $this->idAcomp
            ),
            $this->file
        );
    }
}
