<?php

namespace App\Http\Controllers;

use App\Atenas;
use Illuminate\Http\Request;

class WitController extends Controller
{
    public function gIBT(Request $request){
        $texto = $request->texto;
        $atena = new Atenas;
        return $atena->wit->getIntentByText($texto);
    }
}
