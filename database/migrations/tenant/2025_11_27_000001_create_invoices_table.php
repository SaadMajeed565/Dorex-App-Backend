<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            
            // Period fields for subscription billing
            $table->date('period_start_date')->nullable();
            $table->date('period_end_date')->nullable();
            $table->foreignId('package_snapshot_id')->nullable()->constrained('package_snapshots')->nullOnDelete();
            $table->decimal('billing_amount', 12, 2)->nullable();
            
            // Invoice details
            $table->json('items'); // Array of {description, quantity, unit_price, total}
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0); // Tax percentage
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('discount_type')->nullable(); // 'percentage' or 'fixed'
            $table->decimal('total', 12, 2)->default(0);
            
            // Status and dates
            $table->enum('status', ['unpaid', 'partial', 'paid', 'overdue', 'cancelled'])->default('unpaid');
            $table->enum('delivery_status', ['draft', 'sent', 'failed'])->default('draft');
            $table->dateTime('issue_date');
            $table->dateTime('due_date');
            $table->datetime('sent_at')->nullable();
            $table->datetime('paid_at')->nullable();
            
            // Additional info
            $table->text('notes')->nullable();
            $table->text('terms')->nullable();
            $table->string('currency', 10)->default('PKR');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['customer_id', 'status']);
            $table->index('due_date');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};

