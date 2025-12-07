<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login user and create token.
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            'location_id' => 'nullable|integer|exists:locations,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $credentials = $request->only('email', 'password');
        
        // Find user by email
        $user = User::where('email', $request->email)->first();
        
        if (!$user || !Hash::check($request->password, $user->password)) {
            if ($user) {
                $user->incrementFailedLoginAttempts();
            }
            
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Check if account is active
        if (!$user->isAccountActive()) {
            if ($user->isLocked()) {
                return response()->json([
                    'message' => 'Account is locked. Please try again later.',
                    'locked_until' => $user->locked_until,
                ], 423);
            }
            
            return response()->json([
                'message' => 'Account is not active.',
            ], 403);
        }

        // Check location access if location_id is provided
        $locationId = $request->location_id;
        if ($locationId && !$user->hasLocationAccess($locationId)) {
            return response()->json([
                'message' => 'You do not have access to this location.',
            ], 403);
        }

        // Use primary location if no location provided
        if (!$locationId) {
            $locationId = $user->getPrimaryLocationId();
            if (!$locationId && $user->locations()->count() === 1) {
                $locationId = $user->locations()->first()->id;
            }
            
            if (!$locationId) {
                return response()->json([
                    'message' => 'Please select a location.',
                    'locations' => $user->locations->map(function ($location) {
                        return [
                            'id' => $location->id,
                            'name' => $location->name,
                            'code' => $location->code,
                            'is_primary' => $location->pivot->is_primary,
                        ];
                    }),
                ], 422);
            }
        }

        // Reset failed login attempts and update last login
        $user->resetFailedLoginAttempts();

        // Create token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user->getProfileWithPermissions(),
            'token' => $token,
            'token_type' => 'Bearer',
            'location_id' => $locationId,
        ]);
    }

    /**
     * Logout user and revoke token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout successful',
        ]);
    }

    /**
     * Get user profile with permissions and locations.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        
        return response()->json([
            'user' => $user->getProfileWithPermissions(),
        ]);
    }

    /**
     * Refresh authentication token.
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Revoke current token
        $request->user()->currentAccessToken()->delete();
        
        // Create new token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Token refreshed successfully',
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Switch user location.
     */
    public function switchLocation(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'location_id' => 'required|integer|exists:locations,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $locationId = $request->location_id;

        // Check if user has access to the location
        if (!$user->hasLocationAccess($locationId)) {
            return response()->json([
                'message' => 'You do not have access to this location.',
            ], 403);
        }

        // Get location details
        $location = Location::find($locationId);

        return response()->json([
            'message' => 'Location switched successfully',
            'location' => [
                'id' => $location->id,
                'name' => $location->name,
                'code' => $location->code,
                'timezone' => $location->timezone,
                'currency' => $location->currency,
                'tax_rate' => $location->tax_rate,
            ],
        ]);
    }

    /**
     * Get available locations for the user.
     */
    public function locations(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $locations = $user->locations()->with(['users' => function ($query) use ($user) {
            $query->where('users.id', $user->id);
        }])->get()->map(function ($location) use ($user) {
            return [
                'id' => $location->id,
                'name' => $location->name,
                'code' => $location->code,
                'address' => $location->address,
                'timezone' => $location->timezone,
                'currency' => $location->currency,
                'tax_rate' => $location->tax_rate,
                'is_primary' => $location->pivot->is_primary,
            ];
        });

        return response()->json([
            'locations' => $locations,
            'primary_location_id' => $user->getPrimaryLocationId(),
        ]);
    }

    /**
     * Set primary location for the user.
     */
    public function setPrimaryLocation(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'location_id' => 'required|integer|exists:locations,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $locationId = $request->location_id;

        // Check if user has access to the location
        if (!$user->hasLocationAccess($locationId)) {
            return response()->json([
                'message' => 'You do not have access to this location.',
            ], 403);
        }

        // Remove primary status from all locations
        $user->locations()->newPivotStatement()->where('user_id', $user->id)->update(['is_primary' => false]);

        // Set new primary location
        $user->locations()->updateExistingPivot($locationId, ['is_primary' => true]);

        return response()->json([
            'message' => 'Primary location set successfully',
            'primary_location_id' => $locationId,
        ]);
    }
}