<?php

namespace Plugins\ChatRooms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Plugins\ChatRooms\Models\ChatMessage;
use Plugins\ChatRooms\Models\ChatRoom;
use Plugins\ChatRooms\Models\ChatRoomUser;
use Illuminate\Support\Collection;
use Plugins\ChatRooms\Models\ChatMessageReaction;

class ChatWidgetController extends Controller
{
    protected array $imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    protected array $fileExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar', '7z'];
    protected array $allowedReactions = ['thumbs-up', 'heart', 'laugh', 'surprise', 'cry', 'pray'];

    public function summary(): JsonResponse
    {
        $user = auth()->user();
        $userId = $user->id;
        $userName = $user->name ?? '';

        $memberships = ChatRoomUser::with('room')
            ->where('user_id', $userId)
            ->where('status', '!=', 'banned')
            ->get()
            ->filter(fn($m) => $m->room !== null);

        $roomIds = $memberships->pluck('room_id')->all();

        $lastMessages = empty($roomIds)
            ? collect()
            : ChatMessage::withTrashed()
                ->with('user:id,name')
                ->whereIn('room_id', $roomIds)
                ->whereIn('id', function ($sub) use ($roomIds) {
                    $sub->selectRaw('MAX(id)')
                        ->from('chat_messages')
                        ->whereIn('room_id', $roomIds)
                        ->groupBy('room_id');
                })
                ->get()
                ->keyBy('room_id');

        $totalUnread = 0;
        $rooms = [];

        foreach ($memberships as $membership) {
            $room = $membership->room;

            $unreadMessages = ChatMessage::where('room_id', $room->id)
                ->where('user_id', '!=', $userId)
                ->when(
                    $membership->last_read_message_id,
                    fn($q) => $q->where('id', '>', $membership->last_read_message_id)
                )
                ->get(['id', 'body']);

            $unreadCount = $unreadMessages->count();
            $unreadMentionCount = $unreadMessages->filter(
                fn($m) => $this->bodyMentionsUser((string) $m->body, $userName)
            )->count();

            $totalUnread += $unreadCount;
            $lastMsg = $lastMessages->get($room->id);

            $preview = null;
            if ($lastMsg) {
                if ($lastMsg->trashed()) {
                    $preview = 'Mensagem removida';
                } else {
                    $sender = $lastMsg->user?->name ?? 'Usuário';
                    $snippet = trim((string) $lastMsg->body);
                    if ($snippet === '' && $lastMsg->attachment_type === 'image') {
                        $snippet = '📷 Imagem';
                    } elseif ($snippet === '' && $lastMsg->attachment_name) {
                        $snippet = '📎 ' . $lastMsg->attachment_name;
                    }
                    $preview = $sender . ': ' . mb_strimwidth($snippet, 0, 55, '...');
                }
            }

            $rooms[] = [
                'uuid' => $room->uuid,
                'name' => $room->name,
                'is_locked' => $room->is_locked,
                'my_role' => $membership->role,
                'my_status' => $membership->status,
                'notifications_enabled' => $membership->notifications_enabled,
                'unread_count' => $unreadCount,
                'unread_mention_count' => $unreadMentionCount,
                'last_message_preview' => $preview,
                'last_message_id' => $lastMsg?->id ?? 0,
                'last_message_at' => $lastMsg?->created_at?->toIso8601String() ?? $room->created_at->toIso8601String(),
                'last_message_time' => $lastMsg?->created_at?->format('H:i') ?? '',
            ];
        }

        usort($rooms, fn($a, $b) => ($b['last_message_id'] <=> $a['last_message_id']) ?: strcmp($b['last_message_at'], $a['last_message_at']));

        return response()->json([
            'total_unread' => $totalUnread,
            'rooms' => array_values($rooms),
        ]);
    }

    public function messages(Request $request, ChatRoom $room): JsonResponse
    {
        $membership = $this->getMembershipOrFail($room);

        $afterId = $request->integer('after_id', 0);
        $beforeId = $request->integer('before_id', 0);
        $limit = 30;

        $baseQuery = ChatMessage::withTrashed()
            ->with([
                'user:id,name',
                'deletedByUser:id,name',
                'replyTo' => fn($q) => $q->withTrashed()->with('user:id,name'),
                'reactions.user:id,name'
            ])
            ->where('room_id', $room->id);

        $hasMore = false;
        $deletedIds = [];

        if ($afterId > 0) {
            $messages = (clone $baseQuery)
                ->where('id', '>', $afterId)
                ->orderBy('id', 'asc')
                ->limit(100)
                ->get();

            $deletedIds = ChatMessage::onlyTrashed()
                ->where('room_id', $room->id)
                ->where('id', '<=', $afterId)
                ->where('deleted_at', '>=', now()->subSeconds(30))
                ->pluck('id')
                ->all();

            $updatedReactions = [];
            $reactedMsgs = ChatMessage::with(['reactions.user:id,name'])
                ->where('room_id', $room->id)
                ->where('id', '<=', $afterId)
                ->whereNotNull('reactions_updated_at')
                ->where('reactions_updated_at', '>=', now()->subSeconds(20))
                ->get();

            foreach ($reactedMsgs as $rm) {
                $updatedReactions[$rm->id] = $this->summarizeReactions($rm->reactions, auth()->id());
            }
        } elseif ($beforeId > 0) {
            $fetched = (clone $baseQuery)
                ->where('id', '<', $beforeId)
                ->orderBy('id', 'desc')
                ->limit($limit + 1)
                ->get();

            $hasMore = $fetched->count() > $limit;
            $messages = $fetched->take($limit)->reverse()->values();
        } else {
            $fetched = (clone $baseQuery)
                ->orderBy('id', 'desc')
                ->limit($limit + 1)
                ->get();

            $hasMore = $fetched->count() > $limit;
            $messages = $fetched->take($limit)->reverse()->values();
        }

        if ($messages->isNotEmpty()) {
            $maxId = $messages->max('id');
            if (!$membership->last_read_message_id || $maxId > $membership->last_read_message_id) {
                $membership->update(['last_read_message_id' => $maxId]);
            }
        }

        $membersList = [];
        if ($afterId === 0 && $beforeId === 0) {
            $membersList = ChatRoomUser::with('user:id,name')
                ->where('room_id', $room->id)
                ->where('status', '!=', 'banned')
                ->get()
                ->filter(fn($m) => $m->user !== null)
                ->map(fn($m) => [
                    'user_id' => $m->user_id,
                    'name' => $m->user->name,
                    'role' => $m->role,
                    'is_me' => (int) $m->user_id === (int) auth()->id(),
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'room' => [
                'uuid' => $room->uuid,
                'name' => $room->name,
                'description' => $room->description,
                'is_locked' => $room->is_locked,
                'pinned_message_id' => $room->pinned_message_id,
            ],
            'pinned_message' => $this->formatPinnedMessage($room),
            'my_role' => $membership->role,
            'my_status' => $membership->status,
            'notifications_enabled' => $membership->notifications_enabled,
            'has_more' => $hasMore,
            'deleted_ids' => $deletedIds,
            'members' => $membersList,
            'messages' => $messages->map(fn($msg) => $this->formatMessage($msg, $membership, $room))->values(),
        ]);
    }

    public function storeMessage(Request $request, ChatRoom $room): JsonResponse
    {
        $membership = $this->getMembershipOrFail($room);

        if ($membership->isMuted()) {
            return response()->json(['message' => 'Você foi silenciado nesta sala.'], 403);
        }

        if ($room->is_locked && !$membership->isModerator()) {
            return response()->json(['message' => 'Esta sala está trancada para novas mensagens.'], 403);
        }

        $maxLength = max(50, (int) config('pluginSettings.ChatRooms.maxMessageLength', 2000));
        $maxMb = max(1, (int) config('pluginSettings.ChatRooms.maxAttachmentMb', 5));

        $request->validate([
            'body' => ['nullable', 'string', 'max:' . $maxLength],
            'reply_to_id' => ['nullable', 'integer'],
            'attachment' => ['nullable', 'file', 'max:' . ($maxMb * 1024)],
        ]);

        $cleanBody = trim(strip_tags((string) $request->input('body', '')));
        $hasFile = $request->hasFile('attachment');

        if ($cleanBody === '' && !$hasFile) {
            return response()->json(['message' => 'Digite uma mensagem ou selecione um arquivo.'], 422);
        }

        $attachmentData = [
            'attachment_path' => null,
            'attachment_name' => null,
            'attachment_mime' => null,
            'attachment_size' => null,
            'attachment_type' => null,
        ];

        if ($hasFile) {
            try {
                $attachmentData = $this->processAndStoreAttachment($request->file('attachment'), $room);
            } catch (\InvalidArgumentException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        }

        $replyToId = null;
        if ($request->filled('reply_to_id')) {
            $replyTarget = ChatMessage::withTrashed()
                ->where('id', $request->integer('reply_to_id'))
                ->where('room_id', $room->id)
                ->first();

            if ($replyTarget) {
                $replyToId = $replyTarget->id;
            }
        }

        $message = ChatMessage::create(array_merge([
            'room_id' => $room->id,
            'user_id' => auth()->id(),
            'reply_to_id' => $replyToId,
            'body' => $cleanBody,
        ], $attachmentData));

        $membership->update(['last_read_message_id' => $message->id]);

        $message->load([
            'user:id,name',
            'replyTo' => fn($q) => $q->withTrashed()->with('user:id,name'),
            'reactions.user:id,name'
        ]);

        return response()->json([
            'message' => $this->formatMessage($message, $membership, $room),
        ], 201);
    }

    public function attachment(Request $request, ChatMessage $message)
    {
        $room = $message->room;
        $this->getMembershipOrFail($room);

        if ($message->trashed() || empty($message->attachment_path)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (!$disk->exists($message->attachment_path)) {
            abort(404);
        }

        if ($message->attachment_type === 'image' && !$request->boolean('download')) {
            return response()->file($disk->path($message->attachment_path), [
                'Content-Type' => $message->attachment_mime ?: 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="' . addslashes($message->attachment_name ?: 'image') . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        return $disk->download(
            $message->attachment_path,
            $message->attachment_name ?: 'arquivo',
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    public function togglePin(Request $request, ChatRoom $room): JsonResponse
    {
        $membership = $this->getMembershipOrFail($room);
        $isAdmin = auth()->user()->hasPermission('manage-chats');

        abort_unless($membership->isModerator() || $isAdmin, 403);

        $messageId = $request->input('message_id');

        if (empty($messageId) || (int) $room->pinned_message_id === (int) $messageId) {
            $room->update(['pinned_message_id' => null]);

            return response()->json([
                'pinned_message_id' => null,
                'pinned_message' => null,
            ]);
        }

        $msg = ChatMessage::where('id', (int) $messageId)
            ->where('room_id', $room->id)
            ->firstOrFail();

        $room->update(['pinned_message_id' => $msg->id]);

        return response()->json([
            'pinned_message_id' => $room->pinned_message_id,
            'pinned_message' => $this->formatPinnedMessage($room->fresh()),
        ]);
    }

    public function markRead(Request $request, ChatRoom $room): JsonResponse
    {
        $membership = $this->getMembershipOrFail($room);
        $lastId = $request->integer('last_read_message_id', 0);

        if ($lastId > ($membership->last_read_message_id ?? 0)) {
            $membership->update(['last_read_message_id' => $lastId]);
        }

        return response()->json(['ok' => true]);
    }

    public function deleteMessage(ChatMessage $message): JsonResponse
    {
        $room = $message->room;
        $membership = $this->getMembershipOrFail($room);

        $isOwner = (int) $message->user_id === (int) auth()->id();
        $allowAuthorDelete = (bool) config('pluginSettings.ChatRooms.allowAuthorDelete', true);

        if (!$membership->isModerator()) {
            if (!$isOwner || !$allowAuthorDelete || $membership->isMuted()) {
                return response()->json(['message' => 'Você não tem permissão para remover esta mensagem.'], 403);
            }
        }

        if (!$message->trashed()) {
            if ($message->attachment_path) {
                Storage::disk('local')->delete($message->attachment_path);
            }

            if ((int) $room->pinned_message_id === (int) $message->id) {
                $room->update(['pinned_message_id' => null]);
            }

            $message->deleted_by = auth()->id();
            $message->save();
            $message->delete();
        }

        return response()->json([
            'ok' => true,
            'id' => $message->id,
            'pinned_message_id' => $room->pinned_message_id,
        ]);
    }

    public function updatePreferences(Request $request, ChatRoom $room): JsonResponse
    {
        $membership = $this->getMembershipOrFail($room);

        $validated = $request->validate([
            'notifications_enabled' => ['required', 'boolean'],
        ]);

        $membership->update([
            'notifications_enabled' => (bool) $validated['notifications_enabled'],
        ]);

        return response()->json([
            'notifications_enabled' => $membership->notifications_enabled,
        ]);
    }

    public function members(ChatRoom $room): JsonResponse
    {
        $membership = $this->getMembershipOrFail($room);
        $isMod = $membership->isModerator() || auth()->user()->hasPermission('manage-chats');

        $members = ChatRoomUser::with('user:id,name')
            ->where('room_id', $room->id)
            ->when(!$isMod, fn($q) => $q->where('status', '!=', 'banned'))
            ->orderByRaw("CASE WHEN role = 'moderator' THEN 0 ELSE 1 END")
            ->get()
            ->filter(fn($m) => $m->user !== null)
            ->map(fn($m) => [
                'user_id' => $m->user_id,
                'name' => $m->user->name,
                'role' => $m->role,
                'status' => $m->status,
                'is_me' => (int) $m->user_id === (int) auth()->id(),
            ])
            ->values();

        return response()->json([
            'can_moderate' => $isMod,
            'is_locked' => $room->is_locked,
            'members' => $members,
        ]);
    }

    public function updateMember(Request $request, ChatRoom $room, User $user): JsonResponse
    {
        $myMembership = $this->getMembershipOrFail($room);
        $isAdmin = auth()->user()->hasPermission('manage-chats');

        abort_unless($myMembership->isModerator() || $isAdmin, 403);

        $target = ChatRoomUser::where('room_id', $room->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ((int) $target->user_id === (int) auth()->id()) {
            return response()->json(['message' => 'Você não pode alterar seu próprio status aqui.'], 422);
        }

        if ($target->isModerator() && !$isAdmin) {
            return response()->json(['message' => 'Apenas administradores podem alterar outro moderador.'], 403);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'in:active,muted,banned'],
            'role' => ['sometimes', 'in:member,moderator'],
        ]);

        if (isset($validated['role']) && !$isAdmin) {
            unset($validated['role']);
        }

        $target->update($validated);

        return response()->json([
            'user_id' => $target->user_id,
            'role' => $target->role,
            'status' => $target->status,
        ]);
    }

    public function toggleLock(ChatRoom $room): JsonResponse
    {
        $membership = $this->getMembershipOrFail($room);
        $isAdmin = auth()->user()->hasPermission('manage-chats');

        abort_unless($membership->isModerator() || $isAdmin, 403);

        $room->update(['is_locked' => !$room->is_locked]);

        return response()->json(['is_locked' => $room->is_locked]);
    }

    protected function processAndStoreAttachment(UploadedFile $file, ChatRoom $room): array
    {
        $allowImages = (bool) config('pluginSettings.ChatRooms.allowImages', true);
        $allowFiles = (bool) config('pluginSettings.ChatRooms.allowFiles', true);

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $isImage = in_array($ext, $this->imageExtensions, true);
        $isAllowedFile = in_array($ext, $this->fileExtensions, true);

        if ($isImage && !$allowImages) {
            throw new \InvalidArgumentException('O envio de imagens está desativado.');
        }

        if (!$isImage && (!$isAllowedFile || !$allowFiles)) {
            throw new \InvalidArgumentException('Tipo de arquivo não permitido.');
        }

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBase = Str::limit(preg_replace('/[^\pL\pN\-_.\s]/u', '', $baseName) ?: 'arquivo', 80, '');
        $displayName = trim($safeBase) . '.' . $ext;
        $folder = "chat-rooms/{$room->uuid}";

        if ($isImage) {
            $raw = file_get_contents($file->getRealPath());
            $info = $raw !== false ? @getimagesizefromstring($raw) : false;
            if ($info === false) {
                throw new \InvalidArgumentException('Arquivo de imagem inválido.');
            }

            // Reprocessa JPG/PNG/WebP com GD nativo (remove EXIF/GPS e reduz peso)
            $reencoded = ($ext !== 'gif') ? $this->reencodeImageWithGd($raw, $ext) : null;

            if ($reencoded !== null) {
                [$binary, $finalExt, $mime] = $reencoded;
                $storagePath = "{$folder}/" . Str::uuid() . ".{$finalExt}";
                Storage::disk('local')->put($storagePath, $binary);
                $size = strlen($binary);
                $displayName = trim($safeBase) . '.' . $finalExt;
            } else {
                $storagePath = $file->storeAs($folder, Str::uuid() . ".{$ext}", 'local');
                $mime = $info['mime'] ?? $file->getMimeType();
                $size = $file->getSize();
            }

            return [
                'attachment_path' => $storagePath,
                'attachment_name' => $displayName,
                'attachment_mime' => $mime,
                'attachment_size' => $size,
                'attachment_type' => 'image',
            ];
        }

        $storagePath = $file->storeAs($folder, Str::uuid() . ".{$ext}", 'local');

        return [
            'attachment_path' => $storagePath,
            'attachment_name' => $displayName,
            'attachment_mime' => $file->getMimeType() ?: 'application/octet-stream',
            'attachment_size' => $file->getSize(),
            'attachment_type' => 'file',
        ];
    }

    protected function reencodeImageWithGd(string $raw, string $ext): ?array
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return null;
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $maxDim = 1600;
        $target = $src;

        if ($width > $maxDim || $height > $maxDim) {
            $scale = min($maxDim / $width, $maxDim / $height);
            $newW = max(1, (int) round($width * $scale));
            $newH = max(1, (int) round($height * $scale));

            $resized = imagecreatetruecolor($newW, $newH);
            if ($ext === 'png' || $ext === 'webp') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
            }
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($src);
            $target = $resized;
        }

        ob_start();
        $finalExt = $ext;
        $mime = 'image/jpeg';

        if ($ext === 'png') {
            imagepng($target, null, 7);
            $mime = 'image/png';
        } elseif ($ext === 'webp' && function_exists('imagewebp')) {
            imagewebp($target, null, 84);
            $mime = 'image/webp';
        } else {
            imagejpeg($target, null, 84);
            $finalExt = 'jpg';
            $mime = 'image/jpeg';
        }

        $binary = ob_get_clean();
        imagedestroy($target);

        return ($binary !== false && $binary !== '') ? [$binary, $finalExt, $mime] : null;
    }

    protected function getMembershipOrFail(ChatRoom $room): ChatRoomUser
    {
        $membership = ChatRoomUser::where('room_id', $room->id)
            ->where('user_id', auth()->id())
            ->where('status', '!=', 'banned')
            ->first();

        abort_unless($membership !== null, 403);

        return $membership;
    }

    protected function bodyMentionsUser(string $body, ?string $userName): bool
    {
        $userName = trim((string) $userName);
        if ($userName === '') {
            return false;
        }

        $normBody = Str::ascii(mb_strtolower($body));
        $normName = Str::ascii(mb_strtolower($userName));

        return (bool) preg_match(
            '/(?:^|\s)@' . preg_quote($normName, '/') . '(?=\s|$|[.,!?;:])/',
            $normBody
        );
    }

    protected function formatPinnedMessage(ChatRoom $room): ?array
    {
        if (!$room->pinned_message_id) {
            return null;
        }

        $pinned = $room->pinnedMessage()->with('user:id,name')->first();
        if (!$pinned || $pinned->trashed()) {
            return null;
        }

        $text = trim((string) $pinned->body);
        if ($text === '' && $pinned->attachment_type === 'image') {
            $text = '📷 Imagem';
        } elseif ($text === '' && $pinned->attachment_name) {
            $text = '📎 ' . $pinned->attachment_name;
        }

        return [
            'id' => $pinned->id,
            'author_name' => $pinned->user?->name ?? 'Usuário',
            'body' => mb_strimwidth($text, 0, 90, '...'),
        ];
    }

    protected function formatMessage(ChatMessage $msg, ChatRoomUser $viewerMembership, ?ChatRoom $room = null): array
    {
        $isDeleted = $msg->trashed();
        $isMine = (int) $msg->user_id === (int) auth()->id();
        $allowAuthorDelete = (bool) config('pluginSettings.ChatRooms.allowAuthorDelete', true);

        $deletedLabel = null;
        if ($isDeleted) {
            $deletedLabel = ($msg->deleted_by && (int) $msg->deleted_by !== (int) $msg->user_id)
                ? 'Mensagem removida por um moderador'
                : 'Mensagem apagada pelo autor';
        }

        $reply = null;
        if ($msg->replyTo) {
            $replyText = trim((string) $msg->replyTo->body);
            if ($replyText === '' && $msg->replyTo->attachment_type === 'image') {
                $replyText = '📷 Imagem';
            } elseif ($replyText === '' && $msg->replyTo->attachment_name) {
                $replyText = '📎 ' . $msg->replyTo->attachment_name;
            }

            $reply = [
                'id' => $msg->replyTo->id,
                'author_name' => $msg->replyTo->user?->name ?? 'Usuário',
                'is_deleted' => $msg->replyTo->trashed(),
                'body' => $msg->replyTo->trashed()
                    ? 'Mensagem removida'
                    : mb_strimwidth($replyText, 0, 90, '...'),
            ];
        }

        $attachment = null;
        if (!$isDeleted && $msg->attachment_path) {
            $ext = strtoupper(pathinfo((string) $msg->attachment_name, PATHINFO_EXTENSION) ?: 'FILE');
            $attachment = [
                'type' => $msg->attachment_type ?: 'file',
                'name' => $msg->attachment_name ?: 'arquivo',
                'ext' => $ext,
                'size' => (int) ($msg->attachment_size ?? 0),
                'url' => route('admin.chat.attachment', $msg->id),
                'download_url' => route('admin.chat.attachment', ['message' => $msg->id, 'download' => 1]),
            ];
        }

        $body = $isDeleted ? '' : (string) $msg->body;
        $pinnedId = $room?->pinned_message_id ?? $msg->room?->pinned_message_id;

        return [
            'id' => $msg->id,
            'user_id' => $msg->user_id,
            'author_name' => $msg->user?->name ?? 'Usuário',
            'is_mine' => $isMine,
            'is_deleted' => $isDeleted,
            'deleted_label' => $deletedLabel,
            'body' => $body,
            'attachment' => $attachment,
            'mentions_me' => !$isDeleted && !$isMine && $this->bodyMentionsUser($body, auth()->user()?->name),
            'is_pinned' => !$isDeleted && $pinnedId && (int) $pinnedId === (int) $msg->id,
            'can_pin' => !$isDeleted && $viewerMembership->isModerator(),
            'reply_to' => $reply,
            'can_delete' => !$isDeleted && (
                $viewerMembership->isModerator()
                || ($isMine && $allowAuthorDelete && !$viewerMembership->isMuted())
            ),
            'time' => $msg->created_at?->format('H:i') ?? '',
            'date' => $msg->created_at?->format('d/m/Y') ?? '',
            'reactions' => $isDeleted ? [] : $this->summarizeReactions($msg->reactions, auth()->id()),
            'can_react' => !$isDeleted && !$viewerMembership->isMuted() && (!$room?->is_locked || $viewerMembership->isModerator()),
        ];
    }

    public function react(Request $request, ChatMessage $message): JsonResponse
    {
        $room = $message->room;
        $membership = $this->getMembershipOrFail($room);

        if ($message->trashed()) {
            abort(404);
        }

        if ($membership->isMuted()) {
            return response()->json(['message' => 'Você foi silenciado nesta sala.'], 403);
        }

        if ($room->is_locked && !$membership->isModerator()) {
            return response()->json(['message' => 'Esta sala está trancada.'], 403);
        }

        $validated = $request->validate([
            'reaction' => ['required', 'string', 'in:' . implode(',', $this->allowedReactions)],
        ]);

        $reactionKey = $validated['reaction'];
        $userId = auth()->id();

        $existing = ChatMessageReaction::where('message_id', $message->id)
            ->where('user_id', $userId)
            ->first();

        if ($existing && $existing->reaction === $reactionKey) {
            $existing->delete();
        } elseif ($existing) {
            $existing->update(['reaction' => $reactionKey]);
        } else {
            ChatMessageReaction::create([
                'message_id' => $message->id,
                'user_id' => $userId,
                'reaction' => $reactionKey,
            ]);
        }

        $message->update(['reactions_updated_at' => now()]);

        $reactions = $message->reactions()->with('user:id,name')->get();

        return response()->json([
            'message_id' => $message->id,
            'reactions' => $this->summarizeReactions($reactions, $userId),
        ]);
    }

    protected function summarizeReactions(Collection $reactions, int $viewerId): array
    {
        if ($reactions->isEmpty()) {
            return [];
        }

        $grouped = $reactions->groupBy('reaction');
        $result = [];

        foreach ($this->allowedReactions as $key) {
            if (!$grouped->has($key)) {
                continue;
            }

            $items = $grouped->get($key);
            $names = $items->map(fn($r) => (int) $r->user_id === $viewerId ? 'Você' : ($r->user?->name ?? 'Usuário'))
                ->values();

            $previewNames = $names->take(8)->implode(', ');
            if ($names->count() > 8) {
                $previewNames .= ' +' . ($names->count() - 8);
            }

            $usersList = $items->map(fn($r) => [
                'name' => (int) $r->user_id === $viewerId ? 'Você' : ($r->user?->name ?? 'Usuário'),
                'is_me' => (int) $r->user_id === $viewerId,
            ])->values()->all();

            $result[] = [
                'key' => $key,
                'count' => $items->count(),
                'reacted_by_me' => $items->contains(fn($r) => (int) $r->user_id === $viewerId),
                'tooltip' => $previewNames,
                'users' => $usersList,
            ];
        }

        return $result;
    }
}
