<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\Resource;
class ValeGasCsvGraficaResource extends Resource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'id_perfil' => $this->id_perfil,
            'cpf' => $this->cpf,
            'matricula' => $this->matricula,
        ];
    }
}

