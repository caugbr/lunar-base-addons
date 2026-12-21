<?php

namespace Plugins\ChatRooms\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatRoom extends Model
{
    protected $table = 'chat_rooms';

    protected $fillable = [
        'uuid',
        'name',
        'description',
        'context_type',
        'context_id',
        'is_locked',
        'pinned_message_id',
        'created_by',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
        'pinned_message_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (ChatRoom $room) {
            if (empty($room->uuid)) {
                $room->uuid = (string) Str::uuid();
            }
        });

        static::deleting(function (ChatRoom $room) {
            if (!empty($room->uuid)) {
                Storage::disk('local')->deleteDirectory("chat-rooms/{$room->uuid}");
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pinnedMessage(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'pinned_message_id');
    }

    public function roomUsers(): HasMany
    {
        return $this->hasMany(ChatRoomUser::class, 'room_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_room_users', 'room_id', 'user_id')
            ->withPivot(['role', 'status', 'last_read_message_id', 'notifications_enabled'])
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'room_id');
    }
}
