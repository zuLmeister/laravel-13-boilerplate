<?php

namespace App\DTO\Auth;

use Illuminate\Http\Request;

final class LoginDto
{
    public function __construct(
        public string $email,
        public string $password,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            (string) $request->input('email'),
            (string) $request->input('password'),
        );
    }
}
