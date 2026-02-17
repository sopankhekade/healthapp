<?php

namespace App\Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $staff = DB::table('staff_users')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $staff) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->attributes->set('staff_user_id', $staff->id);
        $request->attributes->set('staff_pharmacy_id', $staff->pharmacy_id);
        $request->attributes->set('staff_lab_id', $staff->lab_id);

        return $next($request);
    }
}
