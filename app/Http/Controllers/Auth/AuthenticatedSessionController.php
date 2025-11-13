<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class AuthenticatedSessionController extends Controller
{
    /**
     * Handle an incoming authentication request (API login).
     */
    public function store(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string', // email or login_id
            'password' => 'required|string',
        ]);

        // Detect if identifier is email or login_id
        $fieldType = filter_var($request->identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'login_id';

        // Find the user
        $user = User::where($fieldType, $request->identifier)->first();

        // Check password
        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['Invalid credentials.'],
            ]);
        }

        // Optional: delete old tokens for single-session login
        $user->tokens()->delete();

        // Create new token
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'login_id' => $user->login_id,
                'profile_photo' => $user->profile_photo ? asset('storage/'.$user->profile_photo) : null,
            ],
            'token' => $token,
        ], 200);
    }

    /**
     * Destroy an authenticated session (API logout).
     */
    public function destroy(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully'
        ], 200);
    }
}
