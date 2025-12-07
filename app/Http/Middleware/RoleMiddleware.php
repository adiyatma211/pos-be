<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $role): mixed
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Check if user has the required role
        if (!$user->hasRole($role)) {
            return response()->json([
                'message' => 'You do not have the required role to access this resource.',
                'required_role' => $role,
            ], 403);
        }

        return $next($request);
    }
}