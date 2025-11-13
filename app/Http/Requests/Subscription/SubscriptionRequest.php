<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class SubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $subscriptionId = $this->route('subscription')?->id; // for update cases

        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'package_id'  => ['required', 'exists:packages,id'],
            'supervisor_id' => ['nullable', 'exists:users,id'],

            'start_date' => ['required', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],

            'status' => ['required', 'in:active,paused,cancelled,expired'],

            // optional snapshot data
            'package_snapshot' => ['nullable', 'array'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status'  => false,
            'message' => 'Validation failed',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
