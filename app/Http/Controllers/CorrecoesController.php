<?php

namespace App\Http\Controllers;

use App\NGas\NGasValeGasFase2;
use App\Operador;
use App\WSR\Chat;
use App\Operacoes;
use App\ReciboFornecedorFuncionario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery\Undefined;
use SebastianBergmann\Environment\Console;

class CorrecoesController extends Controller
{
    public function fixTitulosCreditoFuncionariosNaoEncontrado(Request $req){

        //Buscar por recibos duplicados
        $sql = "SELECT validados FROM recibo_fornecedor_funcionarios 
        GROUP BY validados
        HAVING COUNT(validados) > 1
        ORDER BY  COUNT(validados) DESC ";
        
        $vars = DB::select($sql);
        if(sizeOf($vars)>0){
            foreach($vars as $rec){
                //Verificar qual recibo possui titulos
                $recibosRepetidos = ReciboFornecedorFuncionario::where('validados', $rec->validados)->get();
                Log::info("Validando recibos que possuem as hash: $rec->validados .. \n");
                foreach($recibosRepetidos as $rpt){
                    if($rpt->titulos->count() == 0 ){
                        Log::info("$rpt->id Recibo não possui titulos. ebs válido?  ".$rpt->ebs_valido. "\n");
                        if($rpt->ebs_valido == 0){
                            Log::info("$rpt->id Valor zerado - Não está em nota de débito, será excluído. \n");
                            ReciboFornecedorFuncionario::destroy($rpt->id);
                        }else{
                            Log::info("$rpt->id Valor zerado - Está em nota de débito!!!!!!! passando para proximo registro \n");
                        }
                        
                    }else{
                        Log::info("$rpt->id possui titulos! \n");
                        //Consultar no titulo qual é o valegas, recuperar o numero correto do recibo.
                        $tit = $rpt->titulos->first();
                        $id_recibo_correto = $tit->vale->id_recibo_credito_pagamento;
                        Log::info($tit->vale->id_recibo_credito_pagamento ." é o número recibo correto! Comparando agora: $rpt->id \n");

                        //Atualizar titulos para o numero correto do recibo (Definido no valegas)
                        if($rpt->id == $id_recibo_correto){
                            $reciboPivot = $rpt->id;
                            Log::info("$rpt->id é o recibo correto! Atualizando titulos.. \n");
                            foreach($rpt->titulos as $titulo){
                                $titulo->id_recibo_fornecedor = $id_recibo_correto;
                                $titulo->save();
                            }
                            Log::info("$rpt->id titulos vinculados ao recibo correto! \n");
                        }else{
                            Log::info("$rpt->id está duplicado e não possui titulos. \n");
                            if($rpt->ebs_valido == 0){
                                Log::info("$rpt->id Não está em nota de débito, será excluído!! \n");
                                ReciboFornecedorFuncionario::destroy($rpt->id);
                            }else{
                                Log::info("$rpt->id Não será excluído pq está em uma nota de débito.  \n");
                            }
                        }
                    }
                }
                Log::info(str_repeat('=',30) . "\n");
            }
        }else{
            Log::info("Não existem recibos duplicados com as mesmas hashs no sistema.. Encerrando processo");
        }
    }
    
}
