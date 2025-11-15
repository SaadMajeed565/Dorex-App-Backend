<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration creates the users table for the CENTRAL database.
     * Central database users are super-admins who manage tenants.
     */
    public function up(): void
    {
        Schema::connection('central')->create('users', function (Blueprint $table) {
            $table->id();

            // Basic Info
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('login_id')->nullable()->unique();
            $table->string('password');
            $table->string('nic')->unique();
            $table->string('phone');
            $table->string('alternative_phone')->nullable();
            $table->string('profile_photo')->nullable();

            // Location
            $table->string('area')->nullable();
            $table->string('address')->nullable();

            // Role & Status
            $table->string('current_role')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');

            // Authentication
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip')->nullable();

            // Two-Factor Auth
            $table->boolean('two_factor_enabled')->default(false);
            $table->string('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_verified_at')->nullable();

            // Soft Deletes & Timestamps
            $table->softDeletes();
            $table->timestamps();
            $table->rememberToken(); // adds nullable string('remember_token', 100)

            // Indexes
            $table->index(['nic']);
            $table->index(['status']);
            $table->index(['area']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('central')->dropIfExists('users');
    }
};

