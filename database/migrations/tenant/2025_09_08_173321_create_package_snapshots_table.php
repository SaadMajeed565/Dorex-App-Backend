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
        Schema::create('package_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            
            // Version tracking
            $table->integer('version')->default(1); // Version number for this package
            $table->date('effective_from'); // When this snapshot became active
            $table->date('effective_to')->nullable(); // When next version replaced it
            
            // Snapshot data (full package details at this version)
            $table->string('name');
            $table->string('company_name');
            $table->text('description')->nullable();
            $table->string('speed')->nullable();
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->decimal('sale_price', 12, 2)->default(0);
            
            $table->timestamps();
            
            // Indexes
            $table->index(['package_id', 'version']);
            $table->index(['package_id', 'effective_from']);
            $table->unique(['package_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_snapshots');
    }
};
