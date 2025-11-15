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
        Schema::create('equipments', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Core Router 1", "OLT-01", "Switch-02"
            $table->string('type'); // e.g., router, olt, switch, access_point, etc.
            $table->string('brand')->nullable(); // e.g., Huawei, Cisco, Mikrotik
            $table->string('model_no')->nullable(); // e.g., CCR1009-7G-1C-1S+
            $table->string('serial_no')->unique(); // physical serial number
            $table->string('mac_address')->nullable();
            $table->string('firmware_version')->nullable();
            $table->enum('status', ['available', 'in_use', 'maintenance', 'faulty', 'retired'])->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipments');
    }
};
