<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserService
{
    public function create(array $data, $request): User
    {
        $profilePhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $file = $request->file('profile_photo');
            $filename = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
            $profilePhotoPath = $file->storeAs('profile_photos', $filename, 'public');
        }

        return User::create([
            'name'              => $data['name'],
            'email'             => $data['email'] ?? null,
            'login_id'          => $data['login_id'] ?? null,
            'password'          => Hash::make($data['password']),
            'nic'               => $data['nic'],
            'phone'             => $data['phone'],
            'alternative_phone' => $data['alternative_phone'] ?? null,
            'profile_photo'     => $profilePhotoPath,
            'area'              => $data['area'] ?? null,
            'address'           => $data['address'] ?? null,
            'current_role'      => $data['designation'] ?? $data['role'] ?? null,
            'status'            => $data['status'] ?? 'active',
        ]);
    }

    public function update(User $user, array $data, $request): User
    {
        // Handle profile photo
        if ($request->hasFile('profile_photo')) {
            $file = $request->file('profile_photo');
            $filename = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
            $newPath = $file->storeAs("profile_photos/{$user->id}", $filename, 'public');

            // Delete old photo only after new one is successfully stored
            if ($newPath && $user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
                Storage::disk('public')->delete($user->profile_photo);
            }

            $user->profile_photo = $newPath;
        }

        // Update other fields
        $user->name = $data['name'] ?? $user->name;
        $user->email = $data['email'] ?? $user->email;
        $user->login_id = $data['login_id'] ?? $user->login_id;
        $user->nic = $data['nic'] ?? $user->nic;
        $user->phone = $data['phone'] ?? $user->phone;
        $user->alternative_phone = $data['alternative_phone'] ?? $user->alternative_phone;
        $user->area = $data['area'] ?? $user->area;
        $user->address = $data['address'] ?? $user->address;
        $user->current_role = $data['designation'] ?? $data['role'] ?? $user->current_role;
        $user->status = $data['status'] ?? $user->status;

        // Update password only if provided
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return $user;
    }

    public function toggleStatus(User $user): User
    {
        $user->status = $user->status === 'active' ? 'inactive' : 'active';
        $user->save();
        return $user;
    }

}
