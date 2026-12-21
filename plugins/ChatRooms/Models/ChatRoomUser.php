<?php

namespace Plugins\ChatRooms\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatRoomUser extends Model
{
    protected $table = 'chat_room_users';

    protected $fillable = [
        'room_id',
        'user_id',
        'role',
        'status',
        'last_read_message_id',
        'notifications_enabled',
        'last_push_sent_at',
    ];

    protected $casts = [
        'last_read_message_id' => 'integer',
        'notifications_enabled' => 'boolean',
        'last_push_sent_at' => 'datetime',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(ChatRoom::class, 'room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isModerator(): bool
    {
        return $this->role === 'moderator';
    }

    public function isMuted(): bool
    {
        return $this->status === 'muted';
    }

    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }
}
