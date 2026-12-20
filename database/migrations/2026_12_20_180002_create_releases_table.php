<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('developer_id')->constrained('users')->cascadeOnDelete();
            $table->string('version', 64);
            $table->string('build_number', 64)->nullable();
            $table->string('title');
            $table->date('release_date')->nullable();
            $table->longText('change_log');
            $table->longText('test_guide');
            $table->longText('test_data')->nullable();
            $table->longText('expected_results')->nullable();
            $table->longText('known_limitations')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('revision_number')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('release_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('project_modules')->cascadeOnDelete();
            $table->unique(['release_id', 'module_id']);
        });

        Schema::create('release_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->unsignedBigInteger('size');
            $table->string('mime', 128);
            $table->timestamps();
        });

        Schema::create('release_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->cascadeOnDelete();
            $table->foreignId('editor_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->json('snapshot');
            $table->string('change_summary')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('release_revisions');
        Schema::dropIfExists('release_attachments');
        Schema::dropIfExists('release_modules');
        Schema::dropIfExists('releases');
    }
};
