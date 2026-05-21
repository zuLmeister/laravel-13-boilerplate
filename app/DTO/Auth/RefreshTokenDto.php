<?php

namespace App\DTO\Auth;

use Illuminate\Http\Request;

final class RefreshTokenDto
{
    public function __construct(public string $refreshToken)
    {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            (string) $request->cookie(config('jwt.refresh_cookie'))
        );
    }
}
