<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Lockout;
use App\Models\User;

/**
 * Tenant Login Request
 * 
 * This is ONLY for tenant domain login (tenant users: employees, customers).
 * Authenticates against the TENANT database.
 * 
 * Note: This should only be used when tenant context is initialized.
 */
class TenantLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string'], // email or login_id
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $fieldType = filter_var($this->input('identifier'), FILTER_VALIDATE_EMAIL) ? 'email' : 'login_id';

        // TENANT LOGIN: Use tenant database (tenant context must be initialized)
        $user = User::where($fieldType, $this->input('identifier'))->first();

        if (!$user || !Auth::attempt([$fieldType => $this->input('identifier'), 'password' => $this->input('password')], false)) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'identifier' => __('Invalid credentials.'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'identifier' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->input('identifier')) . '|' . $this->ip());
    }
}

