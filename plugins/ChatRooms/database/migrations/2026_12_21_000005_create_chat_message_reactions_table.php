<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_message_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reaction', 30);
            $table->timestamps();

            $table->unique(['message_id', 'user_id']);
            $table->index(['message_id', 'reaction']);
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->timestamp('reactions_updated_at')->nullable()->after('deleted_by');
            $table->index(['room_id', 'reactions_updated_at']);
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropIndex(['room_id', 'reactions_updated_at']);
            $table->dropColumn('reactions_updated_at');
        });

        Schema::dropIfExists('chat_message_reactions');
    }
};
