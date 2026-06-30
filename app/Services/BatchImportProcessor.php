<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BatchImportProcessor
{
    public function __construct(
        protected int $batchSize = 100
    ) {}

    /**
     * Process data rows in batches with per-row savepoints.
     *
     * Each row is processed inside a DB savepoint — if it fails, only that row
     * rolls back. Each batch (group of rows) is wrapped in a transaction — if a
     * batch fatally fails (e.g. connection lost), all rows in that batch roll
     * back but earlier batches are preserved.
     *
     * @param  array    $data         Array of associative arrays (rows).
     * @param  callable $rowProcessor Function(array $row, int $rowNumber): string|null
     *                                Must return 'created', 'updated', or null.
     *                                Throw \Exception on error.
     * @param  callable|null $onProgress Optional callback after each batch:
     *                                   fn(int $processed, int $total, int $created, int $updated)
     * @return array  ['created' => int, 'updated' => int, 'errors' => string[]]
     */
    public function process(array $data, callable $rowProcessor, ?callable $onProgress = null): array
    {
        $created = 0;
        $updated = 0;
        $errors = [];

        $chunks = array_chunk($data, $this->batchSize);
        $total = count($data);

        foreach ($chunks as $chunkIndex => $chunk) {
            try {
                DB::transaction(function () use ($chunk, $chunkIndex, $rowProcessor, &$created, &$updated, &$errors) {
                    foreach ($chunk as $offset => $row) {
                        $rowNumber = $chunkIndex * $this->batchSize + $offset + 2;

                        DB::beginTransaction();
                        try {
                            $result = $rowProcessor($row, $rowNumber);
                            match ($result) {
                                'created' => $created++,
                                'updated' => $updated++,
                                default => null,
                            };
                            DB::commit();
                        } catch (\Exception $e) {
                            DB::rollBack();
                            $errors[] = "Row {$rowNumber}: " . $e->getMessage();
                        }
                    }
                });

                if ($onProgress) {
                    $processed = min(($chunkIndex + 1) * $this->batchSize, $total);
                    $onProgress($processed, $total, $created, $updated);
                }
            } catch (\Exception $e) {
                $errors[] = 'Batch ' . ($chunkIndex + 1) . ' failed: ' . $e->getMessage();
            }
        }

        return compact('created', 'updated', 'errors');
    }
}
