<?php

namespace App\Http\Controllers;

use App\Services\ImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExcelImportController extends Controller
{
    protected ImportService $importService;

    public function __construct(ImportService $importService)
    {
        $this->importService = $importService;
    }

    /**
     * Import data from Excel/CSV file
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240', // 10MB max
            'module' => 'required|string|in:customers,subscriptions,payments,areas,packages,employees',
        ]);

        $file = $request->file('file');
        $module = $request->input('module');

        try {
            DB::beginTransaction();

            $result = match ($module) {
                'customers' => $this->importService->importCustomers($file),
                'subscriptions' => $this->importService->importSubscriptions($file),
                'payments' => $this->importService->importPayments($file),
                'areas' => $this->importService->importAreas($file),
                'packages' => $this->importService->importPackages($file),
                'employees' => $this->importService->importEmployees($file),
                default => throw new \InvalidArgumentException("Unknown module: {$module}"),
            };

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => "{$module} imported successfully",
                'data' => $result,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Import failed for module {$module}: " . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Import failed: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Validate and preview file without importing
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function validate(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240', // 10MB max
            'module' => 'required|string|in:customers,subscriptions,payments,areas,packages,employees',
        ]);

        $file = $request->file('file');
        $module = $request->input('module');

        try {
            $result = $this->importService->validateAndPreview($file, $module);

            return response()->json([
                'status' => true,
                'data' => $result,
            ], 200);

        } catch (\Exception $e) {
            Log::error("Validation failed for module {$module}: " . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $e->getMessage(),
                'data' => [
                    'valid' => false,
                    'errors' => ['Failed to read file: ' . $e->getMessage()],
                    'preview' => [],
                    'rowErrors' => [],
                ],
            ], 422);
        }
    }

    /**
     * Get template file for download
     * 
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function getTemplate(Request $request)
    {
        $module = $request->query('module');
        
        if (!in_array($module, ['customers', 'subscriptions', 'payments', 'areas', 'packages', 'employees'])) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid module',
            ], 422);
        }

        return $this->importService->downloadTemplate($module);
    }
}

