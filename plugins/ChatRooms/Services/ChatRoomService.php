<?php

namespace Plugins\ChatRooms\Services;

use Illuminate\Support\Facades\DB;
use Plugins\ChatRooms\Models\ChatRoom;
use Plugins\ChatRooms\Models\ChatRoomUser;

class ChatRoomService
{
    public function createRoom(
        string $name,
        array $memberIds = [],
        array $moderatorIds = [],
        ?string $contextType = null,
        ?int $contextId = null,
        ?int $createdBy = null,
        ?string $description = null,
        bool $isLocked = false
    ): ChatRoom {
        return DB::transaction(function () use (
            $name, $memberIds, $moderatorIds, $contextType, $contextId, $createdBy, $description, $isLocked
        ) {
            $room = ChatRoom::create([
                'name' => $name,
                'description' => $description,
                'context_type' => $contextType,
                'context_id' => $contextId,
                'is_locked' => $isLocked,
                'created_by' => $createdBy,
            ]);

            $this->syncUsers($room, $memberIds, $moderatorIds, false);

            return $room;
        });
    }

    /**
     * Ideal para outros módulos (ex: Turmas) criarem/atualizarem sua sala automaticamente.
     */
    public function findOrCreateForContext(
        string $contextType,
        int $contextId,
        string $name,
        array $memberIds = [],
        array $moderatorIds = [],
        ?string $description = null,
        ?int $createdBy = null
    ): ChatRoom {
        return DB::transaction(function () use (
            $contextType, $contextId, $name, $memberIds, $moderatorIds, $description, $createdBy
        ) {
            $room = ChatRoom::where('context_type', $contextType)
                ->where('context_id', $contextId)
                ->first();

            if (!$room) {
                return $this->createRoom(
                    name: $name,
                    memberIds: $memberIds,
                    moderatorIds: $moderatorIds,
                    contextType: $contextType,
                    contextId: $contextId,
                    createdBy: $createdBy,
                    description: $description
                );
            }

            $updates = [];
            if ($room->name !== $name) {
                $updates['name'] = $name;
            }
            if ($description !== null && $room->description !== $description) {
                $updates['description'] = $description;
            }
            if ($updates) {
                $room->update($updates);
            }

            $this->syncUsers($room, $memberIds, $moderatorIds, true);

            return $room;
        });
    }

    /**
     * Sincroniza participantes preservando usuários marcados como 'banned' ou 'muted'.
     */
    public function syncUsers(
        ChatRoom $room,
        array $memberIds,
        array $moderatorIds = [],
        bool $removeMissing = true
    ): void {
        $moderatorSet = collect($moderatorIds)->map(fn($id) => (int) $id)->filter()->unique()->values();
        $memberSet = collect($memberIds)->map(fn($id) => (int) $id)->filter()->diff($moderatorSet)->unique()->values();
        $allDesiredIds = $moderatorSet->merge($memberSet)->unique()->values();

        $existing = ChatRoomUser::where('room_id', $room->id)->get()->keyBy('user_id');

        foreach ($allDesiredIds as $userId) {
            $desiredRole = $moderatorSet->contains($userId) ? 'moderator' : 'member';
            $record = $existing->get($userId);

            if ($record) {
                // Preserva banimentos e silenciamentos feitos pela moderação
                if ($record->role !== $desiredRole) {
                    $record->update(['role' => $desiredRole]);
                }
            } else {
                ChatRoomUser::create([
                    'room_id' => $room->id,
                    'user_id' => $userId,
                    'role' => $desiredRole,
                    'status' => 'active',
                ]);
            }
        }

        if ($removeMissing) {
            ChatRoomUser::where('room_id', $room->id)
                ->where('status', '!=', 'banned')
                ->when($allDesiredIds->isNotEmpty(), fn($q) => $q->whereNotIn('user_id', $allDesiredIds->all()))
                ->when($allDesiredIds->isEmpty(), fn($q) => $q)
                ->delete();
        }
    }

    public function addUser(ChatRoom $room, int $userId, string $role = 'member'): ChatRoomUser
    {
        return ChatRoomUser::updateOrCreate(
            ['room_id' => $room->id, 'user_id' => $userId],
            ['role' => $role === 'moderator' ? 'moderator' : 'member']
        );
    }

    public function removeUser(ChatRoom $room, int $userId): void
    {
        ChatRoomUser::where('room_id', $room->id)
            ->where('user_id', $userId)
            ->delete();
    }

    public function setRoomLock(ChatRoom $room, bool $locked): void
    {
        $room->update(['is_locked' => $locked]);
    }
}
