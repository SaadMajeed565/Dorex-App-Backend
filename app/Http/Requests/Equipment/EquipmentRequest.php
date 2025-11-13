<?php

namespace App\Http\Requests\Equipment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class EquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $equipmentId = $this->route('equipment')?->id; // for update, ignore unique on same record

        return [
            'name'             => ['required', 'string', 'max:255'],
            'type'             => ['required', 'string', 'max:100'],
            'brand'            => ['nullable', 'string', 'max:100'],
            'model_no'         => ['nullable', 'string', 'max:100'],
            'serial_no'        => ['required', 'string', 'max:255', 'unique:equipments,serial_no,' . $equipmentId],
            'mac_address'      => ['nullable', 'string', 'max:255'],
            'firmware_version' => ['nullable', 'string', 'max:100'],
            'status'           => ['required', 'in:available,in_use,maintenance,faulty,retired'],
            'notes'            => ['nullable', 'string'],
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
