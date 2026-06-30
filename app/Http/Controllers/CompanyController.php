<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompanyController extends Controller
{
    public function myTenants(Request $request): JsonResponse
    {
        $user = $request->user();

        $tenants = $user->tenants()
            ->with('domains')
            ->get()
            ->map(function ($tenant) {
                $domain = $tenant->domains->first();
                return [
                    'id' => $tenant->id,
                    'company_name' => $tenant->company_name,
                    'domain' => $domain?->domain,
                    'status' => $tenant->status,
                    'role' => $tenant->pivot->role,
                    'subscription_end_date' => $tenant->subscription_end_date,
                    'created_at' => $tenant->created_at,
                ];
            });

        return response()->json([
            'status' => true,
            'tenants' => $tenants,
        ]);
    }

    public function requestTenant(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Tenant request submitted. You will be contacted shortly.',
        ]);
    }
}
