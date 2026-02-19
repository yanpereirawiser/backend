<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginLog extends Model
{
  protected $table = 'login_logs';

  protected $fillable = [
    'user_id',
    'email',
    'ip',
    'user_agent',
    'status',
  ];

  public $timestamps = false;

  public static function createLogAutheticantion($status, User $user)
  {
    if (!$user) {
      return;
    }

    self::create([
      'user_id'    => $user->id,
      'email'      => $user->email,
      'ip'         => request()->ip(),
      'user_agent' => request()->userAgent(),
      'status'     => $status,
    ]);

  }
}
