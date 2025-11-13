<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // public function up()
    // {
    //     // ---------------------
    //     // 1. Users
    //     // ---------------------


    //     Schema::create('users', function (Blueprint $table) {
    //         $table->id();

    //         // Basic Info
    //         $table->string('name');
    //         $table->string('email')->nullable()->unique();
    //         $table->string('login_id')->nullable()->unique();
    //         $table->string('password');
    //         $table->string('nic')->unique();
    //         $table->string('phone');
    //         $table->string('alternative_phone')->nullable();
    //         $table->string('profile_photo')->nullable();

    //         // Location
    //         $table->string('area')->nullable();
    //         $table->string('address')->nullable();

    //         // Role & Status
    //         $table->string('current_role')->nullable();
    //         $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');

    //         // Authentication
    //         $table->timestamp('email_verified_at')->nullable();
    //         $table->timestamp('last_login_at')->nullable();
    //         $table->string('last_login_ip')->nullable();

    //         // Two-Factor Auth
    //         $table->boolean('two_factor_enabled')->default(false);
    //         $table->string('two_factor_secret')->nullable();
    //         $table->text('two_factor_recovery_codes')->nullable();
    //         $table->timestamp('two_factor_verified_at')->nullable();

    //         // Soft Deletes & Timestamps
    //         $table->softDeletes();
    //         $table->timestamps();

    //         // Indexes
    //         $table->index(['nic']);
    //         $table->index(['status']);
    //         $table->index(['area']);
    //     });


    //     Schema::create('password_reset_tokens', function (Blueprint $table) {
    //         $table->string('email')->primary();
    //         $table->string('token');
    //         $table->timestamp('created_at')->nullable();
    //     });

    //     Schema::create('sessions', function (Blueprint $table) {
    //         $table->string('id')->primary();
    //         $table->foreignId('user_id')->nullable()->index()->cascadeOnDelete();
    //         $table->string('ip_address', 45)->nullable();
    //         $table->text('user_agent')->nullable();
    //         $table->longText('payload');
    //         $table->integer('last_activity')->index();
    //     });



    //     Schema::create('employees', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    //         $table->string('designation');
    //         $table->timestamps();
    //         $table->softDeletes();
    //     });

    //     Schema::create('customers', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    //         $table->integer('fee_amount')->nullable();
    //         $table->date('payment_date')->nullable();
    //         $table->string('panel_id')->nullable();
    //         $table->string('panel_password')->nullable();
    //         $table->timestamps();
    //         $table->softDeletes();
    //     });

    //     // ---------------------
    //     // 3. Areas / Regions
    //     // ---------------------
    //     Schema::create('areas', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('name');
    //         $table->foreignId('parent_area_id')->nullable()->constrained('areas')->nullOnDelete();
    //         $table->json('coverage_map')->nullable();
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 4. Packages / Plans
    //     // ---------------------
    //     Schema::create('packages', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('company_name');
    //         $table->string('name');
    //         $table->text('description')->nullable();
    //         $table->integer('speed')->nullable();
    //         $table->decimal('purchase_price', 12, 2)->default(0);
    //         $table->decimal('sale_price', 12, 2)->default(0);
    //         $table->boolean('is_active')->default(true);
    //         $table->timestamps();
    //     });

    //     Schema::create('plan_addons', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
    //         $table->string('name');
    //         $table->decimal('price', 10, 2);
    //         $table->text('description')->nullable();
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 5. Subscriptions
    //     // ---------------------
    //     Schema::create('subscriptions', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();

    //         $table->foreignId('package_id')->constrained('packages');
    //         $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
    //         $table->date('start_date');
    //         $table->date('end_date')->nullable();
    //         $table->string('status')->default('active');
    //         $table->softDeletes();
    //         $table->timestamps();
    //     });

    //     Schema::create('subscription_addons', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
    //         $table->foreignId('addon_id')->constrained('plan_addons')->cascadeOnDelete();
    //         $table->string('status')->default('active');
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 6. Payments & Payment Modes
    //     // ---------------------
    //     Schema::create('payment_modes', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('name'); // cash, bank, online, mobile
    //     });

    //     Schema::create('payments', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
    //         $table->foreignId('employee_id')->nullable()->constrained('users')->nullOnDelete(); // collector
    //         $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
    //         $table->decimal('amount', 12, 2);
    //         $table->decimal('balance_after', 12, 2)->default(0);
    //         $table->decimal('discount', 12, 2)->default(0);
    //         $table->decimal('late_fee', 12, 2)->default(0);
    //         $table->foreignId('payment_mode_id')->nullable()->constrained('payment_modes')->nullOnDelete();
    //         $table->string('slip_no')->nullable();
    //         $table->date('pay_date');
    //         $table->timestamps();
    //         $table->softDeletes();
    //     });

    //     // ---------------------
    //     // 7. Complaints
    //     // ---------------------
    //     Schema::create('complaint_statuses', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('name');
    //     });
    //     Schema::create('complaint_priorities', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('name');
    //     });

    //     Schema::create('complaints', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
    //         $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
    //         $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
    //         $table->text('issue');
    //         $table->text('comments')->nullable();
    //         $table->foreignId('status_id')->constrained('complaint_statuses');
    //         $table->foreignId('priority_id')->constrained('complaint_priorities');
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 8. Tasks / Reminders
    //     // ---------------------
    //     Schema::create('task_statuses', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('name');
    //     });
    //     Schema::create('task_priorities', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('name');
    //     });

    //     Schema::create('tasks', function (Blueprint $table) {
    //         $table->id();
    //         $table->text('description');
    //         $table->foreignId('assigned_to')->constrained('users');
    //         $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
    //         $table->foreignId('status_id')->constrained('task_statuses');
    //         $table->foreignId('priority_id')->constrained('task_priorities');
    //         $table->date('start_date')->nullable();
    //         $table->date('due_date')->nullable();
    //         $table->boolean('recurring')->default(false);
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 9. Equipment / Network
    //     // ---------------------
    //     Schema::create('equipment_statuses', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('name');
    //     });

    //     Schema::create('equipment', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('type'); // modem/router/fiber
    //         $table->string('serial_no')->unique();
    //         $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
    //         $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
    //         $table->foreignId('status_id')->constrained('equipment_statuses');
    //         $table->date('installation_date')->nullable();
    //         $table->date('warranty_end')->nullable();
    //         $table->timestamps();
    //     });

    //     Schema::create('network_logs', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
    //         $table->decimal('bandwidth_usage', 12, 2)->nullable();
    //         $table->integer('connected_devices')->default(0);
    //         $table->boolean('uptime')->default(true);
    //         $table->timestamp('log_time');
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 10. Communications
    //     // ---------------------
    //     Schema::create('sms_templates', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('title');
    //         $table->text('template_text');
    //         $table->timestamps();
    //     });

    //     Schema::create('sms_logs', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    //         $table->foreignId('template_id')->nullable()->constrained('sms_templates')->nullOnDelete();
    //         $table->string('medium')->description('sms, whatsapp, email');
    //         $table->text('text_sent');
    //         $table->string('status')->default('pending');
    //         $table->timestamp('sent_at')->nullable();
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 12. Accounting / Ledger
    //     // ---------------------
    //     Schema::create('accounts', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('category'); // cash/bank/expense/salary/loan
    //         $table->string('account_code')->unique();
    //         $table->string('title');
    //         $table->text('comments')->nullable();
    //         $table->timestamps();
    //     });

    //     Schema::create('account_entries', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('dr_account_id')->constrained('accounts');
    //         $table->foreignId('cr_account_id')->constrained('accounts');
    //         $table->date('date');
    //         $table->decimal('amount', 12, 2);
    //         $table->text('details')->nullable();
    //         $table->timestamps();
    //     });

    //     // ---------------------
    //     // 13. Settings
    //     // ---------------------
    //     Schema::create('system_settings', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('key')->unique();
    //         $table->string('type');
    //         $table->text('value');
    //         $table->text('description')->nullable();
    //         $table->timestamps();
    //     });

    //     Schema::create('module_settings', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('module_name');
    //         $table->string('key');
    //         $table->string('type');
    //         $table->text('value');
    //         $table->text('description')->nullable();
    //         $table->timestamps();
    //     });

    //     Schema::create('user_settings', function (Blueprint $table) {
    //         $table->id();
    //         $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    //         $table->string('key');
    //         $table->string('type');
    //         $table->text('value');
    //         $table->timestamps();
    //     });
    // }

    /**
     * Reverse the migrations.
     */
    // public function down()
    // {
    //     $tables = [
    //         'user_settings',
    //         'module_settings',
    //         'system_settings',
    //         'account_entries',
    //         'accounts',
    //         'sms_logs',
    //         'sms_templates',
    //         'network_logs',
    //         'equipment',
    //         'equipment_statuses',
    //         'tasks',
    //         'task_priorities',
    //         'task_statuses',
    //         'complaints',
    //         'complaint_priorities',
    //         'complaint_statuses',
    //         'payments',
    //         'payment_modes',
    //         'subscription_addons',
    //         'subscriptions',
    //         'plan_addons',
    //         'packages',
    //         'areas',
    //         'users'
    //     ];
    //     foreach ($tables as $table) {
    //         Schema::dropIfExists($table);
    //     }
    // }
};
