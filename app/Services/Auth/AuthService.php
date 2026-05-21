<?php

namespace App\Services\Auth;

use App\DTO\Auth\LoginDto;
use App\Models\Session;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuthService
{
    public function __construct(protected JwtService $jwtService)
    {
    }

    public function login(LoginDto $dto, string $ipAddress, string $userAgent): array
    {
        $user = User::where('email', $dto->email)->first();

        if (! $user || ! Hash::check($dto->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('The provided credentials are incorrect.'),
            ]);
        }

        $this->revokeAllUserSessions($user->id);

        return $this->issueTokens($user, $ipAddress, $userAgent);
    }

    public function refresh(string $refreshToken, string $ipAddress, string $userAgent): array
    {
        return DB::transaction(function () use ($refreshToken, $ipAddress, $userAgent) {
            $session = Session::where('refresh_token_hash', hash('sha256', $refreshToken))
                ->lockForUpdate()
                ->first();

            if (! $session || $session->isExpired() || $session->isRevoked()) {
                throw ValidationException::withMessages([
                    'refresh_token' => __('The refresh token is invalid or has expired.'),
                ]);
            }

            if ($session->ip_address !== $ipAddress) {
                throw ValidationException::withMessages([
                    'refresh_token' => __('The refresh token was issued from a different IP address.'),
                ]);
            }

            $user = $session->user;

            if (! $user) {
                throw new AuthenticationException(__('Unable to resolve the authenticated user.'));
            }

            $session->update([
                'revoked_at' => now(),
            ]);

            return $this->issueTokens($user, $ipAddress, $userAgent);
        });
    }

    public function logout(string $refreshToken): void
    {
        $session = $this->findSessionByRefreshToken($refreshToken);

        if ($session) {
            $session->revoked_at = now();
            $session->save();
        }
    }

    public function logoutCurrentSession(string $sessionId): void
    {
        Session::where('id', $sessionId)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
            ]);
    }

    public function logoutAllDevices(int $userId): void
    {
        Session::where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function logoutSessionById(string $sessionId, int $userId): void
    {
        $session = Session::where('id', $sessionId)
            ->where('user_id', $userId)
            ->first();

        if ($session) {
            $session->revoked_at = now();
            $session->save();
        }
    }

    protected function findSessionByRefreshToken(string $refreshToken): ?Session
    {
        if ($refreshToken === '') {
            return null;
        }

        return Session::where('refresh_token_hash', hash('sha256', $refreshToken))->first();
    }

    protected function revokeAllUserSessions(int $userId): void
    {
        Session::where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    protected function issueTokens(User $user, string $ipAddress, string $userAgent): array
    {
        $refreshTokenId = $this->jwtService->createRefreshTokenId();
        $refreshToken = Str::random(128);
        $refreshTtlSeconds = $this->jwtService->refreshTtl() * 60;
        $expiry = now()->addSeconds($refreshTtlSeconds)->getTimestamp();

        Session::create([
            'id' => $refreshTokenId,
            'user_id' => $user->id,
            'ip_address' => $ipAddress,
            'user_agent' => substr($userAgent, 0, 500),
            'payload' => [
                'type' => 'refresh',
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'user_agent' => substr($userAgent, 0, 500),
            ],
            'refresh_token_hash' => hash('sha256', $refreshToken),
            'last_activity' => $expiry,
        ]);

        return [
            'access_token' => $this->jwtService->createAccessToken($user, $refreshTokenId, $ipAddress, $userAgent),
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $this->jwtService->accessTokenExpiresIn(),
        ];
    }
}
