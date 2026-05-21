<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Resources\Json\JsonResource;

class TokenResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'message' => 'Authenticated successfully.',
            'expires_in' => $this['expires_in'],
        ];
    }
}
