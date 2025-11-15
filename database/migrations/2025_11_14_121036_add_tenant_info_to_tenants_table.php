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
        Schema::table('tenants', function (Blueprint $table) {
            // Company/Organization Info
            $table->string('company_name')->nullable()->after('id');
            $table->string('email')->nullable()->after('company_name');
            $table->string('phone')->nullable()->after('email');
            $table->string('alternative_phone')->nullable()->after('phone');
            
            // Contact Person
            $table->string('contact_person_name')->nullable()->after('alternative_phone');
            $table->string('contact_person_email')->nullable()->after('contact_person_name');
            $table->string('contact_person_phone')->nullable()->after('contact_person_email');
            
            // Address
            $table->text('address')->nullable()->after('contact_person_phone');
            $table->string('city')->nullable()->after('address');
            $table->string('state')->nullable()->after('city');
            $table->string('country')->nullable()->after('state');
            $table->string('postal_code')->nullable()->after('country');
            
            // Business Info
            $table->string('tax_id')->nullable()->after('postal_code');
            $table->string('registration_number')->nullable()->after('tax_id');
            
            // Status & Settings
            $table->enum('status', ['active', 'inactive', 'suspended', 'trial'])->default('active')->after('registration_number');
            $table->date('subscription_start_date')->nullable()->after('status');
            $table->date('subscription_end_date')->nullable()->after('subscription_start_date');
            $table->text('notes')->nullable()->after('subscription_end_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'company_name',
                'email',
                'phone',
                'alternative_phone',
                'contact_person_name',
                'contact_person_email',
                'contact_person_phone',
                'address',
                'city',
                'state',
                'country',
                'postal_code',
                'tax_id',
                'registration_number',
                'status',
                'subscription_start_date',
                'subscription_end_date',
                'notes',
            ]);
        });
    }
};
