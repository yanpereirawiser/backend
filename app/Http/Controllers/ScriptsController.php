<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Criptografia;
use App\CadCli;

class ScriptsController extends Controller
{
    //
    public function getBioMedScript()
    {
        $crip = new Criptografia();
        $script = "<inject>" . \Storage::disk('local')->get('scripts_whatsapp_biomed.js')   . "<inject>";
        $strCrip = $crip->Encode($script);
        return $strCrip;
    }

    public function getScript(Request $request)
    {
        
        $key = $request->key;
        $cliente = CadCli::where('key',$key)->first();
        $crip = new Criptografia();
        $script = "<inject>" . \Storage::disk('local')->get($cliente->script)   . "<inject>";
        $strCrip = $crip->Encode($script,$key);
        return $strCrip;
    }
}
