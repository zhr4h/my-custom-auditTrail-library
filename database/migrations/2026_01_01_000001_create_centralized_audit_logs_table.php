<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function getConnection(): ?string
    {
        return config('audit-trail.database.connection');
    }

    public function up(): void
    {
        $tableName = config('audit-trail.database.table', 'audit_logs');

        Schema::connection($this->getConnection())->create($tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('audit_uuid', 36)->unique();

            // Multi-system & categorization
            $table->string('system_code', 64)->index();
            $table->string('module', 100)->index();
            $table->string('category', 40)->index(); // audit_trail, activity_log, transaction_history, error_log
            $table->string('event', 64)->index();    // created, updated, deleted, login, status_changed, exception
            $table->json('tags')->nullable();

            // User Tracking
            $table->string('user_id', 64)->nullable()->index();
            $table->string('user_name', 150)->nullable();
            $table->string('user_role', 80)->nullable();

            // Auto Audit & Change Tracking
            $table->string('auditable_type', 180)->nullable()->index();
            $table->string('auditable_id', 64)->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('changed_fields')->nullable();

            // Transaction Tracking
            $table->string('transaction_ref', 100)->nullable()->index();
            $table->string('previous_status', 60)->nullable();
            $table->string('new_status', 60)->nullable();

            // Exception Tracking
            $table->string('exception_class', 200)->nullable();
            $table->text('exception_message')->nullable();
            $table->longText('stack_trace')->nullable();

            // Request Tracking
            $table->string('ip_address', 45)->nullable();
            $table->text('url')->nullable();
            $table->string('http_method', 12)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('browser', 100)->nullable();
            $table->string('request_id', 64)->nullable()->index();

            // Metadata & Transport
            $table->json('metadata')->nullable();
            $table->string('transport_mode', 32)->default('database');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        $tableName = config('audit-trail.database.table', 'audit_logs');
        Schema::connection($this->getConnection())->dropIfExists($tableName);
    }
};
