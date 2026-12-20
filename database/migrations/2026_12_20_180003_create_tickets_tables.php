<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('ticket_no', 32)->unique();
            $table->string('title', 200);
            $table->longText('description');
            $table->longText('steps_to_reproduce')->nullable();
            $table->longText('expected_result')->nullable();
            $table->longText('actual_result')->nullable();
            $table->foreignId('module_id')->constrained('project_modules')->restrictOnDelete();
            $table->foreignId('environment_id')->nullable()->constrained('project_environments')->nullOnDelete();
            $table->string('build_version', 64)->nullable();
            $table->string('fix_build_version', 64)->nullable();
            $table->string('severity', 40)->default('major')->index();
            $table->string('priority', 40)->default('high')->index();
            $table->string('status', 40)->default('draft')->index();
            $table->foreignId('release_id')->nullable()->constrained('releases')->nullOnDelete();
            $table->foreignId('raised_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('current_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('reopen_count')->default(0);
            $table->timestamp('raised_at')->nullable()->index();
            $table->timestamp('picked_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable()->index();
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->longText('resolution_note')->nullable();
            $table->text('invalid_reason')->nullable();
            $table->unsignedBigInteger('workflow_version_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'current_assignee_id']);
            $table->index(['project_id', 'raised_at']);
            $table->index(['status', 'sla_due_at']);
        });

        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('assigned_at')->useCurrent();
        });

        Schema::create('ticket_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->index();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('comment')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('ticket_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->longText('body');
            $table->json('mentions')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->unsignedBigInteger('size');
            $table->string('mime', 128);
            $table->string('context', 32)->default('ticket');
            $table->timestamps();
        });

        Schema::create('ticket_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('developer_id')->constrained('users')->restrictOnDelete();
            $table->string('result', 24); // valid | invalid
            $table->text('reason')->nullable();
            $table->string('qa_head_decision', 32)->nullable(); // accepted_invalid | sent_back
            $table->foreignId('qa_head_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('qa_head_comment')->nullable();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamp('qa_head_decided_at')->nullable();
        });

        Schema::create('release_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['release_id', 'ticket_id']);
        });

        Schema::create('saved_filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('scope', 32)->default('tickets');
            $table->json('filters');
            $table->boolean('is_shared')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_filters');
        Schema::dropIfExists('release_tickets');
        Schema::dropIfExists('ticket_validations');
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('ticket_comments');
        Schema::dropIfExists('ticket_status_history');
        Schema::dropIfExists('ticket_assignments');
        Schema::dropIfExists('tickets');
    }
};
