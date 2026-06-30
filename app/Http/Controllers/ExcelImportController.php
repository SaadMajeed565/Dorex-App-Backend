<?php

namespace App\Http\Controllers;

use App\Services\ImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        ini_set('max_execution_time', 0);

        try {
            $result = match ($module) {
                'customers' => $this->importService->importCustomers($file),
                'subscriptions' => $this->importService->importSubscriptions($file),
                'payments' => $this->importService->importPayments($file),
                'areas' => $this->importService->importAreas($file),
                'packages' => $this->importService->importPackages($file),
                'employees' => $this->importService->importEmployees($file),
                default => throw new \InvalidArgumentException("Unknown module: {$module}"),
            };

            return response()->json([
                'status' => true,
                'message' => "{$module} imported successfully",
                'data' => $result,
            ], 201);

        } catch (\Exception $e) {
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
     * Import data from Excel/CSV file with SSE progress updates
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function importStream(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'module' => 'required|string|in:customers,subscriptions,payments,areas,packages,employees',
        ]);

        $file = $request->file('file');
        $module = $request->input('module');

        return response()->stream(function () use ($file, $module) {
            ini_set('max_execution_time', 0);

            echo "retry: 1000\n\n";
            ob_flush();
            flush();

            try {
                $onProgress = function (int $processed, int $total, int $created, int $updated) {
                    echo "event: progress\n";
                    echo "data: " . json_encode([
                        'processed' => $processed,
                        'total' => $total,
                        'created' => $created,
                        'updated' => $updated,
                    ]) . "\n\n";
                    ob_flush();
                    flush();
                };

                $result = match ($module) {
                    'customers' => $this->importService->importCustomers($file, $onProgress),
                    'subscriptions' => $this->importService->importSubscriptions($file, $onProgress),
                    'payments' => $this->importService->importPayments($file, $onProgress),
                    'areas' => $this->importService->importAreas($file, $onProgress),
                    'packages' => $this->importService->importPackages($file, $onProgress),
                    'employees' => $this->importService->importEmployees($file, $onProgress),
                    default => throw new \InvalidArgumentException("Unknown module: {$module}"),
                };

                echo "event: complete\n";
                echo "data: " . json_encode([
                    'status' => true,
                    'message' => "{$module} imported successfully",
                    'data' => $result,
                ]) . "\n\n";
                ob_flush();
                flush();

            } catch (\Exception $e) {
                Log::error("Import stream failed for module {$module}: " . $e->getMessage(), [
                    'exception' => $e,
                    'trace' => $e->getTraceAsString(),
                ]);

                echo "event: error\n";
                echo "data: " . json_encode([
                    'status' => false,
                    'message' => 'Import failed: ' . $e->getMessage(),
                ]) . "\n\n";
                ob_flush();
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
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

