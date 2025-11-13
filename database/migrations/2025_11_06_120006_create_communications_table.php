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
        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            
            // Communication details
            $table->string('type'); // Email, WhatsApp, SMS, Push Notification, Phone Call
            $table->string('recipient_type'); // customers, employees, both
            $table->string('subject');
            $table->text('message');
            
            // Scheduling
            $table->boolean('send_immediately')->default(true);
            $table->timestamp('scheduled_at')->nullable();
            
            // Status tracking
            $table->enum('status', ['Draft', 'Scheduled', 'Sent', 'Failed'])->default('Draft');
            $table->timestamp('sent_at')->nullable();
            
            // Performance metrics
            $table->decimal('open_rate', 5, 2)->nullable(); // Percentage
            $table->decimal('click_rate', 5, 2)->nullable(); // Percentage
            $table->integer('total_recipients')->default(0);
            $table->integer('delivered_count')->default(0);
            $table->integer('opened_count')->default(0);
            $table->integer('clicked_count')->default(0);
            $table->integer('failed_count')->default(0);
            
            // Created by
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['type', 'status']);
            $table->index('scheduled_at');
            $table->index('created_at');
        });

        // Pivot table for communication recipients
        Schema::create('communication_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('communication_id')->constrained('communications')->cascadeOnDelete();
            $table->morphs('recipient'); // recipient_id, recipient_type (Customer or Employee)
            $table->enum('status', ['pending', 'sent', 'delivered', 'opened', 'clicked', 'failed'])->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            
            $table->index(['communication_id', 'recipient_type']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communication_recipients');
        Schema::dropIfExists('communications');
    }
};
