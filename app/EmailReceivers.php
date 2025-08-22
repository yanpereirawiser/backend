<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class EmailReceivers extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['email','id_receiver','ativo','host','username','password','port','protocol','smtpAuth'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_receivers';

    public function receiver(){
        return $this->hasOne('App\WSR\Receiver','id', 'id_receiver');
    }
}
