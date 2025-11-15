<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Lockout;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Central Login Request
 * 
 * This is ONLY for central domain login (super admin users).
 * Authenticates against the CENTRAL database.
 */
class CentralLoginRequest extends FormRequest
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

        // CENTRAL LOGIN: Always use central database
        $userData = DB::connection('central')->table('users')
            ->where($fieldType, $this->input('identifier'))
            ->first();
        
        if (!$userData || !Hash::check($this->input('password'), $userData->password)) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'identifier' => __('Invalid credentials.'),
            ]);
        }
        
        // Create User model instance from central database data
        $user = new User();
        $user->setConnection('central');
        $user->setRawAttributes((array) $userData);
        $user->exists = true;
        
        // Manually log in the user for central database
        Auth::guard('api')->setUser($user);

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

