<?php

namespace App\Observers;

use App\NGas\LoteLog;
use App\NGas\NGasLotes;

class NGasLotesObserver
{
    /**
     * Handle the n gas lotes "created" event.
     *
     * @param  \App\NGasLotes  $nGasLotes
     * @return void
     */
    public function created(NGasLotes $nGasLotes)
    {
    LoteLog::create([
          'id_lote' => $nGasLotes->id,
          'id_user' => auth()->user()->id??-1,
          'novo_status' => $nGasLotes->id_status_lote
        ]);
    }

    /**
     * Handle the n gas lotes "updated" event.
     *
     * @param  \App\NGasLotes  $nGasLotes
     * @return void
     */
    public function updated(NGasLotes $nGasLotes)
    {
    //   dd([
    //   'id_lote' => $nGasLotes->id,
    //   'id_user' => auth()->user()->id,
    //   'novo_status' => $nGasLotes->id_status_lote
    // ]);
      LoteLog::create([
        'id_lote' => $nGasLotes->id,
        'id_user' => auth()->user()->id??-1,
        'novo_status' => $nGasLotes->id_status_lote
      ]);
    }

    /**
     * Handle the n gas lotes "deleted" event.
     *
     * @param  \App\NGasLotes  $nGasLotes
     * @return void
     */
    public function deleted(NGasLotes $nGasLotes)
    {
    LoteLog::create([
        'id_lote' => $nGasLotes->id,
        'id_user' => auth()->user()->id??-1,
        'novo_status' => $nGasLotes->id_status_lote
      ]);
    }

    /**
     * Handle the n gas lotes "restored" event.
     *
     * @param  \App\NGasLotes  $nGasLotes
     * @return void
     */
    public function restored(NGasLotes $nGasLotes)
    {
        //
    }

    /**
     * Handle the n gas lotes "force deleted" event.
     *
     * @param  \App\NGasLotes  $nGasLotes
     * @return void
     */
    public function forceDeleted(NGasLotes $nGasLotes)
    {
        //
    }
}
