<?php

namespace App\Http\Middleware;

use App\Models\Session;
use App\Services\Auth\JwtService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthenticateJwt
{
    public function __construct(protected JwtService $jwtService)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $token = (string) $request->cookie(config('jwt.access_cookie'));

        if (trim($token) === '') {
            throw new AuthenticationException('Missing access token.');
        }

        try {
            $payload = $this->jwtService->decodeAccessToken($token);
        } catch (\Throwable $exception) {
            throw new AuthenticationException('The access token is invalid.');
        }

        if (! isset($payload->sub, $payload->jti, $payload->ip)) {
            throw new AuthenticationException('The access token does not contain required claims.');
        }

        if ($payload->ip !== $request->ip()) {
            throw new AuthenticationException('The access token was issued for a different IP address.');
        }

        $session = Session::find($payload->jti);
        if (! $session || $session->isExpired() || $session->isRevoked() || $session->user_id !== $payload->sub || $session->ip_address !== $request->ip()) {
            throw new AuthenticationException('Access token session is invalid or expired.');
        }

        $user = $session->user;
        if (! $user) {
            throw new AuthenticationException('Authenticated user not found.');
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('jwt_session', $session);

        return $next($request);
    }
}
