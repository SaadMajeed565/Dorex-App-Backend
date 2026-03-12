<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Log;

class GenerateInvoicesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:generate 
                            {--days-before=7 : Number of days before billing date to generate invoice}
                            {--due-days=0 : Number of days after billing date for invoice due date}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate invoices for subscription periods that are approaching expiration';

    /**
     * Execute the console command.
     */
    public function handle(InvoiceService $invoiceService)
    {
        $this->info('Starting invoice generation...');

        $daysBefore = (int) $this->option('days-before');
        $dueDays = (int) $this->option('due-days');

        try {
            $result = $invoiceService->generateInvoicesForUpcomingPeriods($daysBefore, $dueDays);

            $this->info("Generated {$result['generated']} invoices successfully.");
            
            if ($result['failed'] > 0) {
                $this->warn("Failed to generate {$result['failed']} invoices.");
                
                foreach ($result['errors'] as $error) {
                    $subscriptionId = $error['subscription_id'] ?? 'Unknown';
                    $this->error("Subscription {$subscriptionId}: {$error['error']}");
                    Log::error('Invoice generation failed', $error);
                }
            }

            if ($result['generated'] > 0) {
                $this->info('Generated invoice IDs: ' . implode(', ', array_column($result['invoices'], 'invoice_id')));
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Error generating invoices: ' . $e->getMessage());
            Log::error('Invoice generation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}
