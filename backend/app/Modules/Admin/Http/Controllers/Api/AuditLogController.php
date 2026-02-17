<?php

namespace App\Modules\Admin\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('audit_logs');
        if ($request->has('actor_type')) {
            $query->where('actor_type', $request->input('actor_type'));
        }
        if ($request->has('actor_id')) {
            $query->where('actor_id', $request->input('actor_id'));
        }
        if ($request->has('auditable_type')) {
            $query->where('auditable_type', $request->input('auditable_type'));
        }
        if ($request->has('auditable_id')) {
            $query->where('auditable_id', $request->input('auditable_id'));
        }
        if ($request->has('action')) {
            $query->where('action', 'like', '%' . $request->input('action') . '%');
        }
        if ($request->has('from')) {
            $query->where('created_at', '>=', $request->input('from'));
        }
        if ($request->has('to')) {
            $query->where('created_at', '<=', $request->input('to'));
        }
        $perPage = min($request->input('per_page', 20), 100);
        $logs = $query->orderByDesc('created_at')->paginate($perPage);
        return response()->json([
            'data' => $logs->items(),
            'meta' => ['total' => $logs->total(), 'current_page' => $logs->currentPage(), 'per_page' => $logs->perPage()],
        ]);
    }
}
