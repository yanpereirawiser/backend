<?php

namespace App\Policies;

use App\User;
use App\ReciboFornecedorSocial;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReciboSocialPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the recibo fornecedor social.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorSocial  $reciboFornecedorSocial
     * @return mixed
     */
    public function view(User $user, ReciboFornecedorSocial $reciboFornecedorSocial)
    {
        //
    }

    /**
     * Determine whether the user can create recibo fornecedor socials.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        //
    }

    /**
     * Determine whether the user can update the recibo fornecedor social.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorSocial  $reciboFornecedorSocial
     * @return mixed
     */
    public function update(User $user, ReciboFornecedorSocial $reciboFornecedorSocial)
    {
        return strtoupper($user->perfil->descricao) == 'ADMIN';
    }

    /**
     * Determine whether the user can delete the recibo fornecedor social.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorSocial  $reciboFornecedorSocial
     * @return mixed
     */
    public function delete(User $user, ReciboFornecedorSocial $reciboFornecedorSocial)
    {
        return strtoupper($user->perfil->descricao) == 'ADMIN';
    }

    /**
     * Determine whether the user can restore the recibo fornecedor social.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorSocial  $reciboFornecedorSocial
     * @return mixed
     */
    public function restore(User $user, ReciboFornecedorSocial $reciboFornecedorSocial)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the recibo fornecedor social.
     *
     * @param  \App\User  $user
     * @param  \App\ReciboFornecedorSocial  $reciboFornecedorSocial
     * @return mixed
     */
    public function forceDelete(User $user, ReciboFornecedorSocial $reciboFornecedorSocial)
    {
        //
    }
}
