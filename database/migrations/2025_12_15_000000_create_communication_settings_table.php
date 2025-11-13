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
        Schema::create('communication_settings', function (Blueprint $table) {
            $table->id();
            $table->string('channel'); // whatsapp, email, sms
            $table->string('key'); // e.g., 'provider', 'enabled', 'host', etc.
            $table->text('value')->nullable();
            $table->timestamps();
            
            // Unique constraint to prevent duplicate keys for same channel
            $table->unique(['channel', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communication_settings');
    }
};

