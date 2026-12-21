<?php

namespace Plugins\ChatRooms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Plugins\ChatRooms\Models\ChatRoom;
use Plugins\ChatRooms\Models\ChatRoomUser;
use Plugins\ChatRooms\Services\ChatRoomService;

class ChatRoomAdminController extends Controller
{
    private $dbOk = false;

    public function __construct(protected ChatRoomService $service)
    {
        $this->dbOk = dbAvailable('chat_rooms');
    }

    public function index()
    {
        abort_unless(auth()->user()->hasPermission('manage-chats'), 403);

        if (!$this->dbOk) {
            return view('chat-rooms::admin.index', ["dbNotFound" => true]);
        }

        $rooms = ChatRoom::withCount([
            'roomUsers as active_users_count' => fn($q) => $q->where('status', '!=', 'banned'),
            'roomUsers as moderators_count' => fn($q) => $q->where('role', 'moderator')->where('status', '!=', 'banned'),
            'messages',
        ])->orderBy('created_at', 'desc')->paginate(20);

        return view('chat-rooms::admin.index', compact('rooms'));
    }

    public function create()
    {
        abort_unless(auth()->user()->hasPermission('manage-chats'), 403);

        $room = new ChatRoom();
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $userRoles = [auth()->id() => 'moderator'];
        $bannedIds = [];

        return view('chat-rooms::admin.create', compact('room', 'users', 'userRoles', 'bannedIds'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('manage-chats'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_locked' => ['nullable', 'boolean'],
            'participants' => ['nullable', 'array'],
            'participants.*' => ['in:none,member,moderator'],
        ]);

        [$memberIds, $moderatorIds] = $this->splitParticipants($validated['participants'] ?? []);

        $room = $this->service->createRoom(
            name: $validated['name'],
            memberIds: $memberIds,
            moderatorIds: $moderatorIds,
            createdBy: auth()->id(),
            description: $validated['description'] ?? null,
            isLocked: (bool) ($validated['is_locked'] ?? false)
        );

        if (function_exists('logAdmin')) {
            logAdmin("Sala de chat criada: {$room->name}", 'chat');
        }

        return redirect()->route('admin.chat-rooms.edit', $room->id)
            ->with('success', 'Sala criada com sucesso!');
    }

    public function edit(ChatRoom $chatRoom)
    {
        abort_unless(auth()->user()->hasPermission('manage-chats'), 403);

        $room = $chatRoom;
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $existing = ChatRoomUser::where('room_id', $room->id)->get();

        $userRoles = $existing->pluck('role', 'user_id')->toArray();
        $bannedIds = $existing->where('status', 'banned')->pluck('user_id')->map(fn($id) => (int) $id)->all();

        return view('chat-rooms::admin.edit', compact('room', 'users', 'userRoles', 'bannedIds'));
    }

    public function update(Request $request, ChatRoom $chatRoom)
    {
        abort_unless(auth()->user()->hasPermission('manage-chats'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_locked' => ['nullable', 'boolean'],
            'participants' => ['nullable', 'array'],
            'participants.*' => ['in:none,member,moderator'],
            'unban_ids' => ['nullable', 'array'],
            'unban_ids.*' => ['integer'],
        ]);

        $chatRoom->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_locked' => (bool) ($validated['is_locked'] ?? false),
        ]);

        if (!empty($validated['unban_ids'])) {
            ChatRoomUser::where('room_id', $chatRoom->id)
                ->whereIn('user_id', $validated['unban_ids'])
                ->update(['status' => 'active']);
        }

        [$memberIds, $moderatorIds] = $this->splitParticipants($validated['participants'] ?? []);
        $this->service->syncUsers($chatRoom, $memberIds, $moderatorIds, true);

        if (function_exists('logAdmin')) {
            logAdmin("Sala de chat atualizada: {$chatRoom->name}", 'chat');
        }

        return redirect()->route('admin.chat-rooms.edit', $chatRoom->id)
            ->with('success', 'Sala atualizada com sucesso!');
    }

    public function destroy(ChatRoom $chatRoom)
    {
        abort_unless(auth()->user()->hasPermission('manage-chats'), 403);

        $name = $chatRoom->name;
        $chatRoom->delete();

        if (function_exists('logAdmin')) {
            logAdmin("Sala de chat excluída: {$name}", 'chat');
        }

        return redirect()->route('admin.chat-rooms.index')
            ->with('success', 'Sala excluída com sucesso!');
    }

    protected function splitParticipants(array $participants): array
    {
        $members = [];
        $moderators = [];

        foreach ($participants as $userId => $role) {
            $id = (int) $userId;
            if ($role === 'moderator') {
                $moderators[] = $id;
            } elseif ($role === 'member') {
                $members[] = $id;
            }
        }

        return [$members, $moderators];
    }
}
