<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ChartController extends Controller
{
    public function chartIzzi(Request $request){
        $data = new \stdClass();
        $x = new \stdClass();
        $y = new \stdClass();
        $row1 = new \StdClass();
        $row2 = new \StdClass();
        $row3 = new \StdClass();

        $x->type = "x";
        $x->field = "status_name";
        $x->name = "Status";

        $y->type = "y";
        $y->field = "qtd";
        $y->name = "Quantidade";

        $row1->status_name = "Pendente";
        $row1->qtd = "19";

        $row2->status_name = "Sucesso";
        $row2->qtd = "12";

        $row3->status_name = "Erro";
        $row3->qtd = "2";

        $data->data = new \stdClass();
        $data->data->columns = [$x,$y];
        $data->data->rows = [$row1,$row2,$row3];


        // $data = [
        //     "chartType" => 
        //     "columns"=> [
        //         $x,$y

        //     ],
        //     "rows"=> [
        //         $row1,
        //         $row2,
        //         $row3,
        //     ],
        //     "error_code"=> 0,
        //     "error_msg"=> ""
        // ];
        return response()->json($data,200);

    }
    public function dashboard(Request $request){

        $slice = new \StdClass;
        $slices = new \StdClass;
        $slice->sliceId = 1;
        $slice->x = 0;
        $slice->y = 14;
        $slice->w = 12;
        $slice->h = 80;
        $slice->width = 360;
        $slice->height = 290;
        $slice->i = "chart4";
        $slice->chartType = "x-pie";
        $slice->title = "LUCIANAG";
        $slices->slices = $slice;
        $data = [
            "error_code"=> 0,
            "error_msg"=> "",
            "data"=> $slices
        ];

        return response()->json($data,200);
    
    }
}
