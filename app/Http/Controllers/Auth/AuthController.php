<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\CentralLoginRequest;
use App\Http\Requests\Auth\TenantLoginRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\AuthenticationException;
use App\Services\UserService;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    // -------------------------------
    // User Registration
    // -------------------------------
    public function register(RegisterRequest $request, UserService $userService): JsonResponse
    {
        $validated = $request->validated();

        $user = $userService->create($validated, $request);

        // Assign Spatie role if provided (for central/company registration)
        if (!empty($validated['role'])) {
            $user->assignRole($validated['role']);
        }

        // Update last login details
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        event(new Registered($user));

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'User registered successfully',
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    // -------------------------------
    // Central Login (Super Admin)
    // -------------------------------
    // This method is ONLY for central domain login
    // Authenticates against CENTRAL database
    public function login(CentralLoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $fieldType = filter_var($request->input('identifier'), FILTER_VALIDATE_EMAIL) ? 'email' : 'login_id';
        
        // Get user from CENTRAL database
        $userData = DB::connection('central')->table('users')
            ->where($fieldType, $request->input('identifier'))
            ->first();
        
        if (!$userData) {
            abort(404, 'User not found');
        }
        
        $user = new User();
        $user->setConnection('central');
        $user->setRawAttributes((array) $userData);
        $user->exists = true;

        // Update last login details
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Ensure tokens are created in central database
        $user->setConnection('central');
        $user->tokens()->delete(); // single-session login

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful (Central)',
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    // -------------------------------
    // Tenant Login (Tenant Users)
    // -------------------------------
    // This method is ONLY for tenant domain login
    // Authenticates against TENANT database
    public function tenantLogin(TenantLoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $fieldType = filter_var($request->input('identifier'), FILTER_VALIDATE_EMAIL) ? 'email' : 'login_id';
        
        // Get user from TENANT database (tenant context must be initialized)
        $user = User::where($fieldType, $request->input('identifier'))->firstOrFail();

        // Update last login details
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Tokens are automatically created in tenant database
        $user->tokens()->delete(); // single-session login

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful (Tenant: ' . tenant('id') . ')',
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    // -------------------------------
    // User Logout
    // -------------------------------
    public function logout(): JsonResponse
    {
        $user = auth()->user();

        if (!$user) {
            throw new AuthenticationException('Unauthenticated. Token may be expired or invalid.');
        }

        $user->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully',
        ], 200);
    }
}
