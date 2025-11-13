<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Http\JsonResponse;

class RegisteredUserController extends Controller
{
    /**
     * Handle an incoming API registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // Basic Info
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required_without:login_id', 'nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'login_id' => ['required_without:email', 'nullable', 'string', 'unique:users,login_id'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'nic' => ['required', 'string', 'unique:users,nic'],
            'phone' => ['required', 'string', 'max:20'],
            'alternative_phone' => ['nullable', 'string', 'max:20'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],

            // Location
            'area' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        // Handle Profile Photo Upload
        $profilePhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $profilePhotoPath = $request->file('profile_photo')->store('profile_photos', 'public');
        }

        // Create user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'login_id' => $validated['login_id'] ?? null,
            'password' => Hash::make($validated['password']),
            'nic' => $validated['nic'],
            'phone' => $validated['phone'],
            'alternative_phone' => $validated['alternative_phone'] ?? null,
            'profile_photo' => $profilePhotoPath,
            'area' => $validated['area'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        event(new Registered($user));

        // ✅ Generate Sanctum Token
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'login_id' => $user->login_id,
                'nic' => $user->nic,
                'phone' => $user->phone,
                'alternative_phone' => $user->alternative_phone,
                'profile_photo' => $profilePhotoPath ? asset('storage/'.$profilePhotoPath) : null,
                'area' => $user->area,
                'address' => $user->address,
            ],
            'token' => $token,
            'token_type' => 'Bearer'
        ], 201);
    }
}
