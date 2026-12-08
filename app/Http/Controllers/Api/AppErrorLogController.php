<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppErrorLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppErrorLogController extends Controller
{
    // POST /api/app-errors
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'app_name' => 'nullable|string|max:40',
            'role' => 'nullable|string|max:40',
            'platform' => 'nullable|string|max:30',
            'app_version' => 'nullable|string|max:40',
            'screen' => 'nullable|string|max:150',
            'error_type' => 'nullable|string|max:40',
            'error_message' => 'required|string|max:5000',
            'stack_trace' => 'nullable|string|max:20000',
            'context' => 'nullable|array',
        ]);

        // Resolve authenticated user if a Sanctum bearer token was sent on this public route.
        $user = Auth::guard('sanctum')->user();

        $log = AppErrorLog::create([
            'user_id' => $user?->id,
            'app_name' => $data['app_name'] ?? 'gp_app',
            'role' => $data['role'] ?? $user?->role,
            'platform' => $data['platform'] ?? null,
            'app_version' => $data['app_version'] ?? null,
            'screen' => $data['screen'] ?? null,
            'error_type' => $data['error_type'] ?? 'non_fatal',
            'error_message' => $data['error_message'],
            'stack_trace' => $data['stack_trace'] ?? null,
            'context' => $data['context'] ?? null,
        ]);

        return response()->json([
            'message' => 'Error logged',
            'id' => $log->id,
        ], 201);
    }
}
