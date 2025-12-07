<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Exceptions\UnauthorizedException;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission): mixed
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Check if user has the required permission
        if (!$user->hasPermissionTo($permission)) {
            return response()->json([
                'message' => 'You do not have permission to access this resource.',
                'required_permission' => $permission,
            ], 403);
        }

        // Check location-based permission if location_id is provided
        $locationId = $request->header('X-Location-ID') ?: $request->input('location_id');
        if ($locationId && !$user->hasPermissionForLocation($permission, $locationId)) {
            return response()->json([
                'message' => 'You do not have permission to access this resource in the specified location.',
                'required_permission' => $permission,
                'location_id' => $locationId,
            ], 403);
        }

        return $next($request);
    }
}