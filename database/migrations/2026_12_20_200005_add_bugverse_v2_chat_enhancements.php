<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('mentions');
            $table->timestamp('edited_at')->nullable()->after('is_pinned');
            $table->json('edit_history')->nullable()->after('edited_at');
        });

        Schema::create('chat_message_stars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_message_stars');
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn(['is_pinned', 'edited_at', 'edit_history']);
        });
    }
};
