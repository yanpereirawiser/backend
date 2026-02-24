<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\NotaDebitoFuncionarios as Mod;
use App\ReciboFornecedorFuncionario;
use Illuminate\Support\Facades\DB;

class NotaDeDebitoFuncionarioController extends Controller
{
    use TraitController;

    protected $model;
    protected $relationships = [
        'empresa'
    ];

    public function __construct(Mod $model)
    {
        $this->model = $model;
    }

    /**
     * Destroy com transação segura
     */
    public function destroy($id, Request $request)
    {
        try {
            if (!$id || !$request->mes_ref) {
                return response()->json([
                    'status' => 400,
                    'message' => 'ID da nota e mês referência são obrigatórios',
                    'error' => 'Missing parameters'
                ], 400);
            }

            $notaDebito = $this->model->find($id);
            if (!$notaDebito) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Nota de Débito não encontrada',
                    'error' => 'Not found'
                ], 404);
            }

            DB::beginTransaction();

            ReciboFornecedorFuncionario::where('id_nota_debito_funcionario', $id)
                ->where('mes_ref_nota_debito', $request->mes_ref)
                ->update([
                    'id_nota_debito_funcionario' => NULL,
                    'mes_ref_nota_debito' => NULL,
                    'data_vinculo_nota_debito' => NULL
                ]);

            $notaDebito->delete();

            DB::commit();

            return response()->json([
                'status' => 200,
                'message' => 'Nota de Débito excluída com sucesso!',
                'data' => $notaDebito
            ], 200);

        } catch (\Exception $ex) {
            DB::rollBack();

            return response()->json([
                'status' => 400,
                'message' => 'Erro ao excluir nota de débito',
                'error' => $ex->getMessage()
            ], 400);
        }
    }
}
