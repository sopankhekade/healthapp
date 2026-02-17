<?php

namespace App\Modules\Auth\Actions;

use App\Modules\Auth\Models\PhoneOtp;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class VerifyOtpAndLogin
{
    public function execute(string $phone, string $otp): array
    {
        $record = PhoneOtp::query()
            ->where('phone', $phone)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (! $record) {
            return ['success' => false, 'message' => 'Invalid or expired OTP.'];
        }

        if ($record->isExpired()) {
            return ['success' => false, 'message' => 'OTP has expired.'];
        }

        $maxAttempts = config('otp.max_attempts', 5);
        if ($record->attempts >= $maxAttempts) {
            return ['success' => false, 'message' => 'Too many attempts. Request a new OTP.'];
        }

        $record->increment('attempts');

        if (! Hash::check($otp, $record->otp_hash)) {
            return ['success' => false, 'message' => 'Invalid OTP.'];
        }

        $record->markVerified();

        $user = User::query()->where('phone', $phone)->first();
        if (! $user) {
            $user = User::query()->create([
                'name' => 'User ' . substr($phone, -4),
                'email' => $phone . '@phone.healthapp.local',
                'phone' => $phone,
                'password' => Hash::make(encrypt(now()->timestamp . $phone)),
            ]);
        }

        $user->tokens()->delete();

        $accessExpiry = now()->addMinutes(config('tokens.access_expiry_minutes', 60));
        $refreshExpiry = now()->addDays(config('tokens.refresh_expiry_days', 14));

        $accessToken = $user->createToken(
            config('tokens.access_token_name', 'access'),
            ['*'],
            $accessExpiry
        );
        $refreshToken = $user->createToken(
            config('tokens.refresh_token_name', 'refresh'),
            ['refresh'],
            $refreshExpiry
        );

        return [
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'access_token' => $accessToken->plainTextToken,
            'refresh_token' => $refreshToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_in' => config('tokens.access_expiry_minutes', 60) * 60,
        ];
    }
}
