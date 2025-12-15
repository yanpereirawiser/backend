<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AcompanhamentoImportacao extends Model
{
        /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'acompanhamento_importacoes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
      'arquivo',
      'status',
      'total_linhas',
      'percentual',
      'start',
      'end'
    ];

    public static function criaAcompanhamentoImportacao(Request $request, $carga)
    {
      $file = $request->file('file');
      $fileTmp = $request->file('file')->store('temp');

      if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $path = storage_path('app') . '\\' . str_replace("/", "\\", $fileTmp);
      } else {
        $path = storage_path('app') . '/' . str_replace("\\", "/", $fileTmp);
      }

      $acomp = self::create(
        [
          'id_carga' => $carga->id,
          'status' => 1,
          'arquivo' => $path . '/' . $file->path(),
          'status' => 1,
          'start' => Carbon::now(),
          'id_carga' => $carga->id
        ]
      );

      return [$acomp, $path];
    }
}
