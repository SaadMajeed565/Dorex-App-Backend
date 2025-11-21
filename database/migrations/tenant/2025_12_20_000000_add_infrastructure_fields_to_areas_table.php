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
        Schema::table('areas', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
            $table->enum('status', ['Active', 'Maintenance', 'Planned'])->default('Active')->after('code');
            $table->enum('infrastructure', ['Fiber Optic', 'Wireless', 'Copper'])->nullable()->after('status');
            $table->string('manager')->nullable()->after('infrastructure');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn(['code', 'status', 'infrastructure', 'manager']);
        });
    }
};

