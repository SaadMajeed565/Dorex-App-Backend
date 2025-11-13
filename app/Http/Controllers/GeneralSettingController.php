<?php

namespace App\Http\Controllers;

use App\Models\GeneralSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GeneralSettingController extends Controller
{
    /**
     * Display general settings.
     */
    public function show(): JsonResponse
    {
        $keys = ['company_name', 'currency_unit'];

        $settings = GeneralSetting::getValues($keys);

        return response()->json([
            'status' => true,
            'data' => [
                'company_name' => $settings['company_name'] ?? config('app.name'),
                'currency_unit' => $settings['currency_unit'] ?? config('app.currency', 'PKR'),
            ],
        ]);
    }

    /**
     * Update general settings.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'currency_unit' => ['required', 'string', 'max:3', Rule::in($this->allowedCurrencies())],
        ]);

        foreach (['company_name', 'currency_unit'] as $key) {
            if (!array_key_exists($key, $validated)) {
                continue;
            }

            $value = $validated[$key];

            if ($value === null) {
                GeneralSetting::query()->where('key', $key)->delete();
                continue;
            }

            GeneralSetting::setValue($key, $value);
        }

        return response()->json([
            'status' => true,
            'message' => 'General settings updated successfully.',
            'data' => [
                'company_name' => $validated['company_name'] ?? GeneralSetting::getValue('company_name', config('app.name')),
                'currency_unit' => GeneralSetting::getValue('currency_unit', config('app.currency', 'PKR')),
            ],
        ]);
    }

    /**
     * List of supported currency codes.
     *
     * @return array<int, string>
     */
    protected function allowedCurrencies(): array
    {
        return [
            'USD',
            'EUR',
            'GBP',
            'INR',
            'PKR',
            'AUD',
            'CAD',
            'AED',
            'SAR',
        ];
    }
}

