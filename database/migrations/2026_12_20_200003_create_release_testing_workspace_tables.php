<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('release_test_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('preconditions')->nullable();
            $table->longText('steps');
            $table->longText('expected_result');
            $table->longText('actual_result')->nullable();
            $table->string('priority', 24)->default('p2');
            $table->foreignId('assigned_tester_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('untested')->index(); // untested, in_progress, passed, failed, blocked, skipped
            $table->foreignId('linked_ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('release_test_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_case_id')->constrained('release_test_cases')->cascadeOnDelete();
            $table->foreignId('executor_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 24);
            $table->text('actual_result')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('executed_at')->useCurrent();
        });

        Schema::create('release_signoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->cascadeOnDelete();
            $table->foreignId('signer_id')->constrained('users')->cascadeOnDelete();
            $table->string('decision', 24); // approved, rejected
            $table->text('comment')->nullable();
            $table->timestamp('signed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('release_signoffs');
        Schema::dropIfExists('release_test_executions');
        Schema::dropIfExists('release_test_cases');
    }
};
