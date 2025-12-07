<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LocationMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Get location ID from header or request input
        $locationId = $request->header('X-Location-ID') ?: $request->input('location_id');
        
        if (!$locationId) {
            // For super admin and regional manager, location might not be required
            if ($user->hasRole(['super_admin', 'regional_manager'])) {
                return $next($request);
            }
            
            return response()->json([
                'message' => 'Location ID is required.',
                'header' => 'X-Location-ID',
                'parameter' => 'location_id',
            ], 422);
        }

        // Check if user has access to the location
        if (!$user->hasLocationAccess($locationId)) {
            return response()->json([
                'message' => 'You do not have access to this location.',
                'location_id' => $locationId,
            ], 403);
        }

        // Add location to request for later use
        $request->merge(['current_location_id' => $locationId]);

        return $next($request);
    }
}