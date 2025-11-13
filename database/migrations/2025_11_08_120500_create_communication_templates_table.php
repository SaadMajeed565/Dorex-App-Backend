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
        Schema::create('communication_templates', function (Blueprint $table) {
            $table->id();
            $table->string('channel'); // Email, WhatsApp, etc.
            $table->string('name');
            $table->string('provider_template_name')->nullable(); // For WhatsApp template name in Meta
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->json('variables')->nullable(); // Array of variables metadata
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['channel', 'is_active']);
        });

        Schema::table('communications', function (Blueprint $table) {
            $table->foreignId('template_id')
                ->nullable()
                ->after('message')
                ->constrained('communication_templates')
                ->nullOnDelete();

            $table->json('template_variables')->nullable()->after('template_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('communications', function (Blueprint $table) {
            $table->dropColumn('template_variables');
            $table->dropConstrainedForeignId('template_id');
        });

        Schema::dropIfExists('communication_templates');
    }
};

