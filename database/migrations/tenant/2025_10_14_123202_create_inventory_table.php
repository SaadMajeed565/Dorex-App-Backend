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
        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Item name (e.g., "Fiber Optic Cable 50m", "TP-Link Router")
            $table->string('sku')->nullable()->unique(); // Stock Keeping Unit
            $table->string('barcode')->nullable()->unique(); // Barcode for scanning
            $table->string('category'); // Category (e.g., "Cables & Connectors", "Network Equipment", etc.)
            $table->string('location')->nullable(); // Storage location (e.g., "Warehouse A", "Shelf 3")
            $table->integer('quantity')->default(0); // Current stock quantity
            $table->integer('min_stock')->nullable(); // Minimum stock level (triggers low stock alert)
            $table->integer('max_stock')->nullable(); // Maximum stock level
            $table->decimal('unit_price', 10, 2)->nullable(); // Price per unit
            $table->enum('status', ['In Stock', 'Low Stock', 'Out of Stock'])->default('In Stock');
            $table->string('supplier')->nullable(); // Supplier name
            $table->text('notes')->nullable(); // Additional notes
            $table->timestamps();
            $table->softDeletes(); // Soft deletes for inventory items
            
            // Indexes for better query performance
            $table->index('category');
            $table->index('status');
            $table->index('location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory');
    }
};






