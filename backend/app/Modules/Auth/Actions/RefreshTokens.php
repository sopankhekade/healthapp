<?php

namespace App\Modules\Auth\Actions;

use App\Modules\Auth\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class RefreshTokens
{
    public function execute(string $refreshTokenPlain): array|null
    {
        $token = PersonalAccessToken::findToken($refreshTokenPlain);

        if (! $token || $token->name !== config('tokens.refresh_token_name', 'refresh')) {
            return null;
        }

        if ($token->expires_at && $token->expires_at->isPast()) {
            $token->delete();
            return null;
        }

        $user = $token->tokenable;
        if (! $user instanceof User) {
            return null;
        }

        $token->delete();

        $user->tokens()->where('name', config('tokens.access_token_name', 'access'))->delete();

        $accessExpiry = now()->addMinutes(config('tokens.access_expiry_minutes', 60));
        $refreshExpiry = now()->addDays(config('tokens.refresh_expiry_days', 14));

        $accessToken = $user->createToken(
            config('tokens.access_token_name', 'access'),
            ['*'],
            $accessExpiry
        );
        $newRefreshToken = $user->createToken(
            config('tokens.refresh_token_name', 'refresh'),
            ['refresh'],
            $refreshExpiry
        );

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'access_token' => $accessToken->plainTextToken,
            'refresh_token' => $newRefreshToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_in' => config('tokens.access_expiry_minutes', 60) * 60,
        ];
    }
}
