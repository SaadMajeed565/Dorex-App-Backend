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
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();

            // Foreign keys
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('employees')->nullOnDelete();

            // Main complaint data
            $table->string('subject');
            $table->text('description');

            // Enum or string depending on preference
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('category', ['Technical', 'Billing', 'Service', 'Network'])->default('Technical');
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');

            // Timestamps
            $table->timestamps();

            // Optional indexing for search/speed
            $table->index(['customer_id', 'assigned_to', 'priority', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
