<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Servicos extends Model
{
    /**
     * The connection name for the model.
     *
     * @var string
     */
    protected $connection = 'argon';
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'servicos';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'titulo',
        'descricao',
        'id_user',
        'serv_ord',
        'valor'
    ];

    public function user(){
        return $this->hasOne('App\user','id','id_user');
    }
}
