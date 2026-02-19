<?php

namespace App\Support;

use Tymon\JWTAuth\Facades\JWTAuth;

class JwtDecoder
{
    public function decodeFromRequest(): ?array
    {
        $token = JWTAuth::getToken();

        if (!$token) {
            return null;
        }

        return $this->decodeRaw((string) $token);
    }

    public function decodeRaw(string $token): array
    {
        return JWTAuth::manager()
            ->getJWTProvider()
            ->decode($token);
    }
}
