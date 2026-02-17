<?php

namespace App\Modules\Realtime\Http\Controllers\Api;

use App\Modules\Realtime\Models\UserPushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PushTokenController extends Controller
{
    /**
     * Register FCM device token for push notifications.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string|max:500',
            'platform' => 'nullable|string|in:ios,android,web',
        ]);
        $user = $request->user();
        UserPushToken::query()->updateOrCreate(
            ['user_id' => $user->id, 'token' => $request->input('token')],
            ['platform' => $request->input('platform')]
        );
        return response()->json(['message' => 'Token registered.'], 201);
    }

    /**
     * Remove FCM token (e.g. on logout).
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['token' => 'required|string']);
        $user = $request->user();
        UserPushToken::query()->where('user_id', $user->id)->where('token', $request->input('token'))->delete();
        return response()->json(['message' => 'Token removed.']);
    }
}
