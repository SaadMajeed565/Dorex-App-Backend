<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Stancl\Tenancy\Database\Models\Domain;

class TenantController extends Controller
{
    /**
     * Display a listing of tenants.
     */
    public function index(Request $request): JsonResponse
    {
        $tenants = Tenant::with('domains')
            ->when($request->search, function ($query, $search) {
                $query->where('id', 'like', "%{$search}%");
            })
            ->paginate($request->per_page ?? 15);

        return response()->json($tenants);
    }

    /**
     * Store a newly created tenant.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|string|unique:tenants,id',
            'domain' => 'required|string|unique:domains,domain',
            // Company Info
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'alternative_phone' => 'nullable|string|max:20',
            // Contact Person
            'contact_person_name' => 'nullable|string|max:255',
            'contact_person_email' => 'nullable|email|max:255',
            'contact_person_phone' => 'nullable|string|max:20',
            // Address
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            // Business Info
            'tax_id' => 'nullable|string|max:100',
            'registration_number' => 'nullable|string|max:100',
            // Status & Settings
            'status' => 'nullable|in:active,inactive,suspended,trial',
            'subscription_start_date' => 'nullable|date',
            'subscription_end_date' => 'nullable|date|after_or_equal:subscription_start_date',
            'notes' => 'nullable|string',
        ]);

        // Create tenant - events in TenancyServiceProvider will automatically:
        // 1. Create tenant database
        // 2. Run migrations (from database/migrations/tenant/)
        // 3. Seed data (permissions, roles, templates, default admin user)
        $tenant = Tenant::create($validated);
        
        $tenant->domains()->create(['domain' => $validated['domain']]);

        return response()->json([
            'message' => 'Tenant created successfully',
            'tenant' => $tenant->load('domains'),
        ], 201);
    }

    /**
     * Display the specified tenant.
     */
    public function show($id): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);
        return response()->json($tenant->load('domains'));
    }

    /**
     * Update the specified tenant.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);
        $validated = $request->validate([
            'domain' => 'sometimes|string|unique:domains,domain,' . $tenant->id . ',tenant_id',
            // Company Info
            'company_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
            'phone' => 'sometimes|string|max:20',
            'alternative_phone' => 'sometimes|string|max:20',
            // Contact Person
            'contact_person_name' => 'sometimes|string|max:255',
            'contact_person_email' => 'sometimes|email|max:255',
            'contact_person_phone' => 'sometimes|string|max:20',
            // Address
            'address' => 'sometimes|string',
            'city' => 'sometimes|string|max:100',
            'state' => 'sometimes|string|max:100',
            'country' => 'sometimes|string|max:100',
            'postal_code' => 'sometimes|string|max:20',
            // Business Info
            'tax_id' => 'sometimes|string|max:100',
            'registration_number' => 'sometimes|string|max:100',
            // Status & Settings
            'status' => 'sometimes|in:active,inactive,suspended,trial',
            'subscription_start_date' => 'sometimes|date',
            'subscription_end_date' => 'sometimes|date|after_or_equal:subscription_start_date',
            'notes' => 'sometimes|string',
        ]);

        // Handle domain separately
        $domain = $validated['domain'] ?? null;
        unset($validated['domain']);

        // Update tenant fields
        $tenant->update($validated);

        // Update domain if provided
        if ($domain) {
            $tenant->domains()->updateOrCreate(
                ['tenant_id' => $tenant->id],
                ['domain' => $domain]
            );
        }

        return response()->json([
            'message' => 'Tenant updated successfully',
            'tenant' => $tenant->load('domains'),
        ]);
    }

    /**
     * Remove the specified tenant.
     */
    public function destroy($id): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->delete();

        return response()->json([
            'message' => 'Tenant deleted successfully',
        ]);
    }

    /**
     * Add a domain to a tenant.
     */
    public function addDomain(Request $request, $id): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);
        $validated = $request->validate([
            'domain' => 'required|string|unique:domains,domain',
        ]);

        $domain = $tenant->domains()->create(['domain' => $validated['domain']]);

        return response()->json([
            'message' => 'Domain added successfully',
            'domain' => $domain,
        ], 201);
    }

    /**
     * Remove a domain from a tenant.
     */
    public function removeDomain($id, $domainId): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);
        $domain = Domain::findOrFail($domainId);
        if ($domain->tenant_id !== $tenant->id) {
            return response()->json(['message' => 'Domain does not belong to this tenant'], 403);
        }

        $domain->delete();

        return response()->json(['message' => 'Domain removed successfully']);
    }

    /**
     * Run migrations for a specific tenant.
     * 
     * SECURITY: Protected by route middleware - only super-admin or users with manage-tenants permission
     */
    public function migrate($id): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);
        // Additional authorization check (defense in depth)
        $user = auth()->user();
        if (!$user->hasRole('super-admin') && !$user->hasPermissionTo('manage-tenants')) {
            abort(403, 'Unauthorized. Only super administrators can run tenant migrations.');
        }
        
        // Run migrations synchronously for the tenant
        $tenant->run(function () {
            \Artisan::call('migrate', [
                '--path' => database_path('migrations/tenant'),
                '--force' => true,
            ]);
        });

        return response()->json(['message' => 'Migrations completed successfully']);
    }
}

