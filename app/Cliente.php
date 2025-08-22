<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Cliente extends Model
{

    /**
     * The connection name for the model.
     *
     * @var string
     */
    // protected $connection = 'argon';
    
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'clientes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nome_cliente',
        'cpf_cnpj',
        'diaCobranca',
        'dataPrimeiraCobranca'
    ];

    public function servicos(){
        return $this->hasMany('App\Servicos','id_user','id');
    }

    public function calendario(){
        return $this->hasMany('App\CalendarioUser','id_user','id');
        //dd($calendario->all());
    }
    public function horariosDisponiveis(Carbon $data){
        //Considerar
        //Considerar Exceções de calendário
        //Considerar atendimentos já agendados
    }

    public function consultaDataHoraMarcacao(Carbon $data){
        $data_f =  $data->format('Y-m-d H:i:s');
        
        $sql = "SELECT IF(COUNT(1) > 0, 'true', 'false') AS data_ocupada  
        FROM calendario_excecoes_user ceu
        WHERE 
        (
            WEEKDAY(ceu.data_nao_atendimento) = WEEKDAY('$data_f') 
            AND date('$data_f') = date(ceu.data_nao_atendimento) 
            and TIME('$data_f') > ceu.hora_inicio AND TIME('$data_f') < ceu.hora_fim 
        )
        OR
        (
            WEEKDAY(ceu.data_nao_atendimento) = WEEKDAY('$data_f')  
            AND date('$data_f') <> date(ceu.data_nao_atendimento) 
            and TIME('$data_f') > ceu.hora_inicio AND TIME('$data_f') < ceu.hora_fim 
            AND ceu.is_data_recorrente_mes = 1
        )
        OR
        (
            '$data_f' < now()
        )";
        $q = DB::connection('argon')->select($sql);
        // dd($q);
        return $q[0]->data_ocupada;
    }

    public function consultaDataMarcacao(Carbon $data){
        $data_f =  $data->format('Y-m-d H:i:s');
        
        $sql = "SELECT IF(COUNT(1) > 0, 'true', 'false') AS data_ocupada  
        FROM calendario_excecoes_user ceu
        WHERE 
        (
            WEEKDAY(ceu.data_nao_atendimento) = WEEKDAY('$data_f') 
            AND date('$data_f') = date(ceu.data_nao_atendimento) 
            and TIME('$data_f') > ceu.hora_inicio AND TIME('$data_f') < ceu.hora_fim 
        )
        OR
        (
            WEEKDAY(ceu.data_nao_atendimento) = WEEKDAY('$data_f')  
            AND date('$data_f') <> date(ceu.data_nao_atendimento) 
            and TIME('$data_f') > ceu.hora_inicio AND TIME('$data_f') < ceu.hora_fim 
            AND ceu.is_data_recorrente_mes = 1
        )
        OR
        (
            WEEKDAY(ceu.data_nao_atendimento) = WEEKDAY('$data_f')  
            AND date('$data_f') <> date(ceu.data_nao_atendimento) 
            and date('$data_f') = date(ceu.hora_inicio)
        )
        OR
        (
            date('$data_f') < date(now())
        )
        limit 1";
        
        $q = DB::connection('argon')->select($sql);
        // dd($q);
        return $q[0]->data_ocupada;
    }


    public function getHorarioAtendimento($data){
        $sql = "SELECT * from calendario_user
            WHERE data_atendimento = '$data'
            or
            (weekday(data_atendimento) = weekday('$data') and is_data_recorrente_mes = 1)";
        //Capturar Exceções da mesma forma  
        $q = DB::connection('argon')->select($sql);
        
        $horario = "de ".$q[0]->hora_inicio." às ".$q[0]->hora_fim;
        // dd($horario);
        return $horario;
    }
}
