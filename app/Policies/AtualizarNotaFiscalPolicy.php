<?php

namespace App\Policies;

use App\User;
use App\ReciboFornecedorFuncionario;
use Illuminate\Auth\Access\HandlesAuthorization;

class AtualizarNotaFiscalPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the recibo fornecedor funcionario.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorFuncionario  $reciboFornecedorFuncionario
     * @return mixed
     */
    public function view(User $user, ReciboFornecedorFuncionario $reciboFornecedorFuncionario)
    {
        //
    }

    /**
     * Determine whether the user can create recibo fornecedor funcionarios.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        //
    }

    /**
     * Determine whether the user can update the recibo fornecedor funcionario.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorFuncionario  $reciboFornecedorFuncionario
     * @return mixed
     */
    public function update(User $user, ReciboFornecedorFuncionario $reciboFornecedorFuncionario)
    {

        return strtoupper($user->perfil->descricao) == 'ADMIN';
    }

    /**
     * Determine whether the user can delete the recibo fornecedor funcionario.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorFuncionario  $reciboFornecedorFuncionario
     * @return mixed
     */
    public function delete(User $user, ReciboFornecedorFuncionario $reciboFornecedorFuncionario)
    {
        return strtoupper($user->perfil->descricao) == 'ADMIN';
    }

    /**
     * Determine whether the user can restore the recibo fornecedor funcionario.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorFuncionario  $reciboFornecedorFuncionario
     * @return mixed
     */
    public function restore(User $user, ReciboFornecedorFuncionario $reciboFornecedorFuncionario)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the recibo fornecedor funcionario.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorFuncionario  $reciboFornecedorFuncionario
     * @return mixed
     */
    public function forceDelete(User $user, ReciboFornecedorFuncionario $reciboFornecedorFuncionario)
    {
        //
    }
}
