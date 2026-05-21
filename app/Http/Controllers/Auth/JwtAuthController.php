<?php

namespace App\Http\Controllers\Auth;

use App\DTO\Auth\LoginDto;
use App\DTO\Auth\RefreshTokenDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\LogoutRequest;
use App\Http\Requests\Auth\LogoutSessionRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Resources\Auth\TokenResource;
use App\Http\Resources\Auth\UserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cookie;

class JwtAuthController extends Controller
{
    public function __construct(protected AuthService $authService)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $tokens = $this->authService->login(
            LoginDto::fromRequest($request),
            $request->ip(),
            $request->userAgent(),
        );

        return $this->buildCookieResponse($tokens, 201);
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $refreshToken = RefreshTokenDto::fromRequest($request);

        $tokens = $this->authService->refresh(
            $refreshToken->refreshToken,
            $request->ip(),
            $request->userAgent(),
        );

        return $this->buildCookieResponse($tokens);
    }

    public function logout(LogoutRequest $request): JsonResponse
    {
        $refreshToken = $request->cookie(config('jwt.refresh_cookie'));

        if ($refreshToken) {
            $this->authService->logout($refreshToken);
        } else {
            $session = $request->attributes->get('jwt_session');

            if ($session) {
                $this->authService->logoutCurrentSession($session->id);
            }
        }

        $response = response()->json([
            'message' => 'Logged out successfully.',
        ]);

        return $this->clearAuthCookies($response);
    }

    public function logoutAll(): JsonResponse
    {
        $user = auth()->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $this->authService->logoutAllDevices($user->id);

        $response = response()->json(['message' => 'All devices logged out successfully.']);

        return $this->clearAuthCookies($response);
    }

    public function logoutSession(LogoutSessionRequest $request): JsonResponse
    {
        $user = auth()->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $sessionId = $request->input('session_id');
        $this->authService->logoutSessionById($sessionId, $user->id);

        $response = response()->json(['message' => 'Session logged out successfully.']);

        if ($request->attributes->get('jwt_session')?->id === $sessionId) {
            return $this->clearAuthCookies($response);
        }

        return $response;
    }

    public function me(): UserResource
    {
        return new UserResource(auth()->user());
    }

    protected function buildCookieResponse(array $tokens, int $status = 200): JsonResponse
    {
        $response = (new TokenResource($tokens))->response()->setStatusCode($status);

        $accessCookie = cookie(
            config('jwt.access_cookie'),
            $tokens['access_token'], 
            intval(config('jwt.ttl', 15)),
            config('jwt.cookie_path', '/'),
            config('jwt.cookie_domain', null),
            boolval(config('jwt.cookie_secure', true)),
            boolval(config('jwt.cookie_http_only', true)),
            false,
            config('jwt.cookie_same_site', 'Strict')
        );

        $refreshCookie = cookie(
            config('jwt.refresh_cookie'),
            $tokens['refresh_token'],
            intval(config('jwt.refresh_ttl', 1440)),
            config('jwt.cookie_path', '/'),
            config('jwt.cookie_domain', null),
            boolval(config('jwt.cookie_secure', true)),
            boolval(config('jwt.cookie_http_only', true)),
            false,
            config('jwt.cookie_same_site', 'Strict')
        );

        return $response->cookie($accessCookie)->cookie($refreshCookie);
    }

    protected function clearAuthCookies(JsonResponse $response): JsonResponse
    {
        $response->withCookie(Cookie::forget(config('jwt.access_cookie')));
        $response->withCookie(Cookie::forget(config('jwt.refresh_cookie')));

        return $response;
    }
}
