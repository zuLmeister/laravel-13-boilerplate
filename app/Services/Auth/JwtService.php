<?php

namespace App\Services\Auth;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use RuntimeException;

class JwtService
{
    protected string $secret;
    protected string $algorithm;
    protected int $ttl;

    public function __construct()
    {
        $this->secret = (string) Config::get('jwt.secret');
        $this->algorithm = (string) Config::get('jwt.algorithm', 'HS256');
        $this->ttl = intval(Config::get('jwt.ttl', 15));

        if ($this->secret === '') {
            throw new RuntimeException('JWT secret is not configured. Set JWT_SECRET in your .env file.');
        }

        if ($this->algorithm !== 'HS256') {
            throw new RuntimeException('Only HS256 is supported for JWT signing in this implementation.');
        }

        if (strlen($this->secret) < 32) {
            throw new RuntimeException('JWT secret must be at least 32 characters long for HS256.');
        }
    }

    public function createAccessToken(User $user, string $refreshTokenId, string $ipAddress, string $userAgent): string
    {
        $now = now();

        $payload = [
            'iss' => config('app.url'),
            'aud' => config('app.url'),
            'iat' => $now->getTimestamp(),
            'nbf' => $now->getTimestamp(),
            'exp' => $now->addMinutes($this->ttl)->getTimestamp(),
            'sub' => $user->id,
            'jti' => $refreshTokenId,
            'ip' => $ipAddress,
            'user_agent' => substr($userAgent, 0, 500),
        ];

        return JWT::encode($payload, $this->secret, $this->algorithm);
    }

    public function decodeAccessToken(string $token): object
    {
        return JWT::decode($token, new Key($this->secret, $this->algorithm));
    }

    public function accessTokenExpiresIn(): int
    {
        return $this->ttl * 60;
    }

    public function refreshTtl(): int
    {
        return intval(Config::get('jwt.refresh_ttl', 1440));
    }

    public function createRefreshTokenId(): string
    {
        return (string) Str::uuid();
    }
}
