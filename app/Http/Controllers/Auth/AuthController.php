<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\AuthenticationException;
use App\Services\UserService;

class AuthController extends Controller
{
    // -------------------------------
    // User Registration
    // -------------------------------
    public function register(RegisterRequest $request, UserService $userService): JsonResponse
    {
        $validated = $request->validated();

        // Create user using service
        $user = $userService->create($validated, $request);

        // Update last login details (same as your original logic)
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
    // User Login
    // -------------------------------
    public function login(LoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $fieldType = filter_var($request->input('identifier'), FILTER_VALIDATE_EMAIL) ? 'email' : 'login_id';
        $user = User::where($fieldType, $request->input('identifier'))->firstOrFail();

        // Update last login details
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $user->tokens()->delete(); // single-session login

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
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
