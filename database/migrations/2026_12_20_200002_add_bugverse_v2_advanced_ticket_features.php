<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('release_id')->constrained('tickets')->nullOnDelete();
            $table->unsignedBigInteger('template_id')->nullable()->after('parent_id');
            $table->json('custom_fields')->nullable()->after('invalid_reason');
        });

        Schema::table('ticket_attachments', function (Blueprint $table) {
            $table->foreignId('parent_attachment_id')->nullable()->after('context')->constrained('ticket_attachments')->nullOnDelete();
            $table->boolean('is_annotated')->default(false)->after('parent_attachment_id');
        });

        Schema::create('ticket_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('default_severity', 40)->default('medium');
            $table->string('default_priority', 40)->default('p2');
            $table->string('title_prefix', 40)->nullable();
            $table->longText('description_template');
            $table->longText('steps_template')->nullable();
            $table->longText('expected_template')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('ticket_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('related_ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('type', 32); // duplicate_of, blocks, blocked_by, relates_to
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['ticket_id', 'related_ticket_id', 'type']);
        });

        Schema::create('ticket_watchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['ticket_id', 'user_id']);
        });

        Schema::create('ticket_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['ticket_id', 'user_id']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->string('name', 48);
            $table->string('color', 24)->default('#5B5BD6');
            $table->timestamps();

            $table->unique(['project_id', 'name']);
        });

        Schema::create('ticket_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();

            $table->unique(['ticket_id', 'tag_id']);
        });

        Schema::create('project_custom_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('field_key', 64);
            $table->string('field_type', 24)->default('text'); // text, number, select, date
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'field_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_custom_fields');
        Schema::dropIfExists('ticket_tags');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('ticket_bookmarks');
        Schema::dropIfExists('ticket_watchers');
        Schema::dropIfExists('ticket_relationships');
        Schema::dropIfExists('ticket_templates');
        Schema::table('ticket_attachments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_attachment_id');
            $table->dropColumn('is_annotated');
        });
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['template_id', 'custom_fields']);
        });
    }
};
