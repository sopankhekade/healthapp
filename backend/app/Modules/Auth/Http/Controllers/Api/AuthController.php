<?php

namespace App\Modules\Auth\Http\Controllers\Api;

use App\Modules\Auth\Actions\Login;
use App\Modules\Auth\Actions\RefreshTokens;
use App\Modules\Auth\Actions\RegisterUser;
use App\Modules\Auth\Actions\SendOtp;
use App\Modules\Auth\Actions\VerifyOtpAndLogin;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RefreshTokenRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Requests\SendOtpRequest;
use App\Modules\Auth\Http\Requests\VerifyOtpRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUser $action): JsonResponse
    {
        $user = $action->execute(
            $request->validated('name'),
            $request->validated('email'),
            $request->validated('password')
        );

        $token = $user->createToken('auth')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    public function login(LoginRequest $request, Login $action): JsonResponse
    {
        $user = $action->attempt(
            $request->validated('email'),
            $request->validated('password')
        );

        if (! $user) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user->tokens()->where('name', 'auth')->delete();
        $token = $user->createToken('auth')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function sendOtp(SendOtpRequest $request, SendOtp $action): JsonResponse
    {
        $phone = $request->validated('phone');
        $key = 'otp:' . $phone;
        $maxAttempts = config('otp.rate_limit_per_minute', 3);
        $decayMinutes = config('otp.throttle_decay_minutes', 15);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return response()->json([
                'message' => 'Too many OTP requests. Try again later.',
                'retry_after' => RateLimiter::availableIn($key),
            ], 429);
        }

        RateLimiter::hit($key, $decayMinutes * 60);

        $result = $action->execute($phone);

        return response()->json($result);
    }

    public function verifyOtp(VerifyOtpRequest $request, VerifyOtpAndLogin $action): JsonResponse
    {
        $result = $action->execute(
            $request->validated('phone'),
            $request->validated('otp')
        );

        if (! ($result['success'] ?? false)) {
            return response()->json(['message' => $result['message'] ?? 'Invalid OTP'], 401);
        }

        unset($result['success']);
        return response()->json($result);
    }

    public function refresh(RefreshTokenRequest $request, RefreshTokens $action): JsonResponse
    {
        $result = $action->execute($request->validated('refresh_token'));

        if (! $result) {
            return response()->json(['message' => 'Invalid or expired refresh token'], 401);
        }

        return response()->json($result);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out']);
    }
}
