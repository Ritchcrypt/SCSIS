<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('official_work_duty')) {
            Schema::create('official_work_duty', function (Blueprint $table): void {
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->foreignId('barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
                $table->string('shift', 20)->default('floating');
                $table->boolean('on_duty')->default(false);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('official_work_tasks')) {
            Schema::create('official_work_tasks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedBigInteger('incident_id')->nullable()->unique();
                $table->foreignId('barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('location', 500)->nullable();
                $table->dateTime('task_datetime')->nullable();
                $table->dateTime('due_at')->nullable();
                $table->string('priority', 20)->default('normal');
                $table->string('status', 20)->default('open');
                $table->boolean('fallback_used')->default(false);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('official_work_responses')) {
            Schema::create('official_work_responses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('task_id')->constrained('official_work_tasks')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('response_status', 20)->default('pending');
                $table->text('response_note')->nullable();
                $table->dateTime('responded_at')->nullable();
                $table->timestamps();
                $table->unique(['task_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        // Deliberately require a separately reviewed archival migration.
        throw new \RuntimeException('Rollback would destroy official operational records. Archive them first.');
    }
};
