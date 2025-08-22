<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ChatCliParams extends Model
{
    protected $table = 'chat_cli_parms';
    protected $fillable = [
        'id_chat',
        'id_chat',
        'status',
        'nome_param',
        'val_param'
    ];
    public function chat()
    {
        return $this->hasOne('App\Chat', 'id', 'id_chat');
    }

    protected static function boot()
    {
        parent::boot();
        static::saving(function ($model) {
            if (!empty($model->chat->fase_bot)) {
                $model->id_fase = $model->chat->fase_bot;
            }
        });
        static::creating(function ($model) {
            if (!empty($model->chat->fase_bot)) {
                $model->id_fase = $model->chat->fase_bot;
            }
        });
    }
}
