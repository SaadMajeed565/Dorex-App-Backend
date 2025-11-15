<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite doesn't support MODIFY COLUMN or ENUM
        // For SQLite, we'll skip this as it's schema-less for text columns
        // For MySQL/MariaDB, modify the status enum to include 'Sending'
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE communications MODIFY COLUMN status ENUM('Draft', 'Scheduled', 'Sending', 'Sent', 'Failed') DEFAULT 'Draft'");
        }
        // For SQLite, the column is already text type and can accept any value
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to original enum values (only for MySQL/MariaDB)
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE communications MODIFY COLUMN status ENUM('Draft', 'Scheduled', 'Sent', 'Failed') DEFAULT 'Draft'");
        }
    }
};
