<?php

namespace App\Modules\Auth\Actions;

use App\Modules\Auth\Models\PhoneOtp;
use Illuminate\Support\Facades\Hash;

final readonly class SendOtp
{
    public function execute(string $phone): array
    {
        $length = config('otp.length', 6);
        $expiryMinutes = config('otp.expiry_minutes', 10);

        $otp = (string) random_int(
            (int) str_pad('1', $length, '0'),
            (int) str_pad('9', $length, '9')
        );

        $hash = Hash::make($otp);

        PhoneOtp::query()->where('phone', $phone)->delete();

        PhoneOtp::query()->create([
            'phone' => $phone,
            'otp_hash' => $hash,
            'expires_at' => now()->addMinutes($expiryMinutes),
        ]);

        $this->sendToPhone($phone, $otp);

        return [
            'expires_in_seconds' => $expiryMinutes * 60,
            'message' => 'OTP sent.',
        ];
    }

    private function sendToPhone(string $phone, string $otp): void
    {
        if (app()->environment('local', 'testing')) {
            logger()->info('OTP for ' . $phone . ': ' . $otp);
            return;
        }
        // TODO: Integrate SMS gateway (e.g. Twilio, MSG91)
    }
}
