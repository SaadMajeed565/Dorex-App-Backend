<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\StoreAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Http\Resources\Account\AccountResource;
use App\Http\Resources\Payment\PaymentResource;
use App\Models\Account;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    /**
     * Display a listing of accounts.
     */
    public function index(): JsonResponse
    {
        $accounts = Account::with(['employee.user', 'payments'])
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => AccountResource::collection($accounts),
        ]);
    }

    /**
     * Store a newly created account.
     */
    public function store(StoreAccountRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $account = DB::transaction(function () use ($validated) {
            $account = Account::create([
                'employee_id' => $validated['employee_id'],
                'account_number' => $validated['account_number'] ?? null,
                'opening_balance' => $validated['opening_balance'] ?? 0,
                'current_balance' => $validated['opening_balance'] ?? 0,
                'status' => $validated['status'] ?? 'active',
                'activated_at' => ($validated['status'] ?? 'active') === 'active' ? now() : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            return $account->load(['employee.user']);
        });

        return response()->json([
            'status' => true,
            'message' => 'Account created successfully',
            'data' => new AccountResource($account),
        ], 201);
    }

    /**
     * Display the specified account.
     */
    public function show($id): JsonResponse
    {
        $account = Account::with(['employee.user', 'payments'])
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => new AccountResource($account),
        ]);
    }

    /**
     * Update the specified account.
     */
    public function update(UpdateAccountRequest $request, $id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $validated = $request->validated();

        $account->update($validated);

        // Recalculate balance if opening balance changed
        if (isset($validated['opening_balance'])) {
            $account->updateBalance();
        }

        $account->load(['employee.user']);

        return response()->json([
            'status' => true,
            'message' => 'Account updated successfully',
            'data' => new AccountResource($account),
        ]);
    }

    /**
     * Remove the specified account (soft delete).
     */
    public function destroy($id): JsonResponse
    {
        $account = Account::findOrFail($id);

        // Check if account has payments
        if ($account->payments()->count() > 0) {
            return response()->json([
                'status' => false,
                'message' => 'Cannot delete account with existing payments. Please close the account instead.',
            ], 422);
        }

        $account->delete();

        return response()->json([
            'status' => true,
            'message' => 'Account deleted successfully',
        ]);
    }

    /**
     * Get account summary (collections statistics).
     */
    public function summary($id): JsonResponse
    {
        $account = Account::with('employee.user')->findOrFail($id);

        $account->load('payments');
        $totalCollections = $account->total_collections;
        $totalCollectionsCount = $account->total_collections_count;
        $todayCollections = $account->today_collections;
        $currentMonthCollections = $account->current_month_collections;

        // Get collections for last 7 days
        $last7DaysStart = now()->subDays(7)->startOfDay();
        $last7DaysEnd = now()->endOfDay();
        $last7DaysCollections = $account->getTotalCollectionsForDateRange($last7DaysStart, $last7DaysEnd);

        // Get collections for last 30 days
        $last30DaysStart = now()->subDays(30)->startOfDay();
        $last30DaysEnd = now()->endOfDay();
        $last30DaysCollections = $account->getTotalCollectionsForDateRange($last30DaysStart, $last30DaysEnd);

        // Update balance
        $account->updateBalance();

        return response()->json([
            'status' => true,
            'data' => [
                'account_id' => $account->id,
                'account_number' => $account->account_number,
                'employee_id' => $account->employee_id,
                'employee_name' => $account->employee->user->name ?? 'N/A',
                'employee_email' => $account->employee->user->email ?? 'N/A',
                'designation' => $account->employee->designation ?? 'N/A',
                'opening_balance' => (float) $account->opening_balance,
                'current_balance' => (float) $account->current_balance,
                'status' => $account->status,
                'total_collections' => (float) $totalCollections,
                'total_collections_count' => $totalCollectionsCount,
                'today_collections' => (float) $todayCollections,
                'current_month_collections' => (float) $currentMonthCollections,
                'last_7_days_collections' => (float) $last7DaysCollections,
                'last_30_days_collections' => (float) $last30DaysCollections,
            ],
        ]);
    }

    /**
     * Get all collections (payments) for an account.
     */
    public function collections($id, Request $request): JsonResponse
    {
        $account = Account::findOrFail($id);

        $payments = $account->payments()
            ->with(['customer.user', 'subscription.package'])
            ->latest('pay_date')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'status' => true,
            'data' => PaymentResource::collection($payments),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    /**
     * Get available employees (those without accounts).
     */
    public function availableEmployees(): JsonResponse
    {
        $employees = Employee::with('user')
            ->whereDoesntHave('account')
            ->get()
            ->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'name' => $employee->user->name ?? 'N/A',
                    'email' => $employee->user->email ?? 'N/A',
                    'designation' => $employee->designation ?? 'N/A',
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $employees,
        ]);
    }

    /**
     * Get active accounts for payment collection.
     */
    public function activeAccounts(): JsonResponse
    {
        $accounts = Account::with(['employee.user'])
            ->where('status', 'active')
            ->latest()
            ->get()
            ->map(function ($account) {
                return [
                    'id' => $account->id,
                    'account_number' => $account->account_number,
                    'employee_id' => $account->employee_id,
                    'employee_name' => $account->employee->user->name ?? 'N/A',
                    'employee_email' => $account->employee->user->email ?? 'N/A',
                    'employee_designation' => $account->employee->designation ?? 'N/A',
                    'current_balance' => (float) $account->current_balance,
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $accounts,
        ]);
    }

    /**
     * Activate account.
     */
    public function activate($id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $account->activate();

        return response()->json([
            'status' => true,
            'message' => 'Account activated successfully',
            'data' => new AccountResource($account->load(['employee.user'])),
        ]);
    }

    /**
     * Suspend account.
     */
    public function suspend($id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $account->suspend();

        return response()->json([
            'status' => true,
            'message' => 'Account suspended successfully',
            'data' => new AccountResource($account->load(['employee.user'])),
        ]);
    }

    /**
     * Close account.
     */
    public function close($id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $account->close();

        return response()->json([
            'status' => true,
            'message' => 'Account closed successfully',
            'data' => new AccountResource($account->load(['employee.user'])),
        ]);
    }
}

