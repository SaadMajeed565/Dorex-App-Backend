<?php

namespace App\Http\Requests\Role;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class RoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        // Handle both model binding and string ID
        $roleId = is_object($role) ? $role->id : $role;
        $guard = $this->input('guard_name', 'api');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', $guard)->ignore($roleId),
            ],
            'guard_name' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Role name is required.',
            'name.unique' => 'A role with this name already exists for this guard.',
            'name.max' => 'Role name must not exceed 255 characters.',
            'guard_name.max' => 'Guard name must not exceed 255 characters.',
            'permissions.array' => 'Permissions must be an array.',
            'permissions.*.exists' => 'One or more selected permissions do not exist.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422));
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set default guard_name if not provided
        if (!$this->has('guard_name')) {
            $this->merge(['guard_name' => 'api']);
        }

        if ($this->has('permissions') && is_array($this->input('permissions'))) {
            $permissions = collect($this->input('permissions'));

            $idIdentifiers = $permissions
                ->filter(fn ($permission) => is_numeric($permission))
                ->map(fn ($permission) => (int) $permission)
                ->values()
                ->all();

            $nameIdentifiers = $permissions
                ->filter(fn ($permission) => is_string($permission) && !is_numeric($permission))
                ->values()
                ->all();

            $resolvedPermissionIds = [];

            if (!empty($idIdentifiers) || !empty($nameIdentifiers)) {
                $guard = $this->input('guard_name', 'api');

                $resolvedPermissionIds = Permission::query()
                    ->where('guard_name', $guard)
                    ->where(function ($query) use ($idIdentifiers, $nameIdentifiers) {
                        if (!empty($idIdentifiers)) {
                            $query->whereIn('id', $idIdentifiers);
                        }

                        if (!empty($nameIdentifiers)) {
                            if (!empty($idIdentifiers)) {
                                $query->orWhereIn('name', $nameIdentifiers);
                            } else {
                                $query->whereIn('name', $nameIdentifiers);
                            }
                        }
                    })
                    ->pluck('id')
                    ->unique()
                    ->values()
                    ->all();
            }

            $this->merge([
                'permissions' => $resolvedPermissionIds,
            ]);
        }
    }
}

