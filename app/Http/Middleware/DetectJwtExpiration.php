<?php

namespace App\Http\Middleware;

use App\LoginLog;
use App\Support\JwtDecoder;
use App\User;
use Closure;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class DetectJwtExpiration
{
  public function handle($request, Closure $next)
  {
    try {
      JWTAuth::parseToken()->authenticate();
    } catch (TokenExpiredException $e) {
      $decoder = new JwtDecoder();
      $payload = $decoder->decodeFromRequest();

      $user = User::find($payload['sub']);

      if($this->isBrowserRequest($request)) {
          $this->createLogExpiration($user);
      }

      return response()->json([
        'message' => 'Sessão expirada por inatividade'
      ], 401);
    }

    return $next($request);
  }

  private function createLogExpiration(User $user)
  {
    if (!$user) {
      return response()->json([
        'message' => 'Sessão expirada por inatividade'
      ], 401);
    }

    LoginLog::createLogAutheticantion('logout_inactivity', $user);
  }

  private function isBrowserRequest($request): bool
  {
    $userAgent = $request->header('User-Agent');
    $origin    = $request->header('Origin');
    $referer  = $request->header('Referer');

    if (!$userAgent) {
      return false;
    }

    return str_contains($userAgent, 'Mozilla')
      && ($origin || $referer);
  }
}
