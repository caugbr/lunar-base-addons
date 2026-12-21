<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_room_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('chat_rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->default('member');   // member | moderator
            $table->string('status', 20)->default('active'); // active | muted | banned
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->boolean('notifications_enabled')->default(true);
            $table->timestamp('last_push_sent_at')->nullable(); // Preparado para Fase 2
            $table->timestamps();

            $table->unique(['room_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_room_users');
    }
};
