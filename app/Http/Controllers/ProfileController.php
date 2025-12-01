<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\ProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Get authenticated user profile
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles', 'permissions', 'employee', 'customer', 'areaRelation']);
        $user->setRelation('all_permissions', $user->getAllPermissions());

        return response()->json([
            'status' => true,
            'data' => new ProfileResource($user),
        ]);
    }

    /**
     * Update profile information
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'sometimes|string|max:20',
            'alternative_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'area' => 'nullable|string|max:255',
        ]);

        $user->update($validated);

        $user->load(['roles', 'permissions', 'employee', 'customer', 'areaRelation']);
        $user->setRelation('all_permissions', $user->getAllPermissions());

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully',
            'data' => new ProfileResource($user),
        ]);
    }

    /**
     * Upload profile photo
     */
    public function uploadPhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB max
        ]);

        $user = $request->user();

        // Delete old photo if exists
        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        // Store new photo
        $path = $request->file('photo')->store('profile-photos', 'public');
        $user->update(['profile_photo' => $path]);

        $user->load(['roles', 'permissions', 'employee', 'customer', 'areaRelation']);
        $user->setRelation('all_permissions', $user->getAllPermissions());

        return response()->json([
            'status' => true,
            'message' => 'Profile photo updated successfully',
            'data' => new ProfileResource($user),
        ]);
    }

    /**
     * Get profile photo
     */
    public function getPhoto(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            abort(401);
        }

        if (!$user->profile_photo || !Storage::disk('public')->exists($user->profile_photo)) {
            abort(404);
        }

        return Storage::disk('public')->response($user->profile_photo);
    }

    /**
     * Delete profile photo
     */
    public function deletePhoto(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
            $user->update(['profile_photo' => null]);
        }

        $user->load(['roles', 'permissions', 'employee', 'customer', 'areaRelation']);
        $user->setRelation('all_permissions', $user->getAllPermissions());

        return response()->json([
            'status' => true,
            'message' => 'Profile photo deleted successfully',
            'data' => new ProfileResource($user),
        ]);
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();

        // Verify current password
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Current password is incorrect',
            ], 422);
        }

        // Update password
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Password changed successfully',
        ]);
    }

    /**
     * Update two-factor authentication
     */
    public function updateTwoFactor(Request $request): JsonResponse
    {
        $request->validate([
            'enabled' => 'required|boolean',
        ]);

        $user = $request->user();
        $user->update([
            'two_factor_enabled' => $request->enabled,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Two-factor authentication ' . ($request->enabled ? 'enabled' : 'disabled') . ' successfully',
            'data' => [
                'two_factor_enabled' => $user->two_factor_enabled,
            ],
        ]);
    }

    /**
     * Resend email verification
     */
    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'status' => false,
                'message' => 'Email is already verified',
            ], 422);
        }

        $user->sendEmailVerificationNotification();

        return response()->json([
            'status' => true,
            'message' => 'Verification email sent successfully',
        ]);
    }

    /**
     * Export user data
     */
    public function exportData(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles', 'permissions', 'employee', 'customer', 'areaRelation']);

        $data = [
            'profile' => new ProfileResource($user),
            'exported_at' => now()->toIso8601String(),
        ];

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    /**
     * Delete account
     */
    public function deleteAccount(Request $request): JsonResponse
    {
        $request->validate([
            'password' => 'required|string',
            'confirm' => 'required|accepted',
        ]);

        $user = $request->user();

        // Verify password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Password is incorrect',
            ], 422);
        }

        // Delete profile photo if exists
        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        // Soft delete user
        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'Account deleted successfully',
        ]);
    }
}

