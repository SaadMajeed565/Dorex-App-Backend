<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AdminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::on('central')
            ->with('roles', 'permissions', 'tenants')
            ->when($request->search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('login_id', 'like', "%{$search}%");
                });
            })
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'status' => true,
            'users' => UserResource::collection($users),
            'meta' => [
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|string|in:super-admin,company-admin',
            'tenant_ids' => 'nullable|array',
            'tenant_ids.*' => 'string|exists:tenants,id',
        ]);

        $user = new User();
        $user->setConnection('central');
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->nic = $validated['email'];
        $user->phone = $request->input('phone', '');
        $user->status = 'active';
        $user->current_role = $validated['role'];
        $user->save();

        $user->assignRole($validated['role']);

        if (!empty($validated['tenant_ids'])) {
            $user->tenants()->attach($validated['tenant_ids'], ['role' => 'admin']);
        }

        return response()->json([
            'status' => true,
            'message' => 'User created successfully',
            'user' => new UserResource($user->load('roles', 'permissions', 'tenants')),
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $user = User::on('central')->with('roles', 'permissions', 'tenants')->findOrFail($id);

        return response()->json([
            'status' => true,
            'user' => new UserResource($user),
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = User::on('central')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'password' => ['sometimes', 'confirmed', Rules\Password::defaults()],
            'role' => 'sometimes|string|in:super-admin,company-admin',
            'tenant_ids' => 'nullable|array',
            'tenant_ids.*' => 'string|exists:tenants,id',
        ]);

        if (isset($validated['name'])) $user->name = $validated['name'];
        if (isset($validated['email'])) $user->email = $validated['email'];
        if (isset($validated['password'])) $user->password = Hash::make($validated['password']);
        if (isset($validated['role'])) {
            $user->current_role = $validated['role'];
            $user->syncRoles([$validated['role']]);
        }
        $user->save();

        if (array_key_exists('tenant_ids', $validated)) {
            $user->tenants()->sync(
                collect($validated['tenant_ids'])->mapWithKeys(fn($tenantId) => [$tenantId => ['role' => 'admin']])
            );
        }

        return response()->json([
            'status' => true,
            'message' => 'User updated successfully',
            'user' => new UserResource($user->fresh()->load('roles', 'permissions', 'tenants')),
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $user = User::on('central')->findOrFail($id);
        $user->tenants()->detach();
        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully',
        ]);
    }
}
