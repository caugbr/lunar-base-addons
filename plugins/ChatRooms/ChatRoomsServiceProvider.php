<?php

namespace Plugins\ChatRooms;

use App\Support\AdminMenu;
use App\Support\HookManager;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Plugins\ChatRooms\Models\ChatRoomUser;

class ChatRoomsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $routesFile = __DIR__ . '/routes.php';
        if (file_exists($routesFile)) {
            require $routesFile;
        }
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'chat-rooms');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        if (!app()->runningInConsole() && Schema::hasTable('permissions')) {
            if (function_exists('addPermissions')) {
                addPermissions(['manage-chats'], 'sistema');
            }
        }

        // Menu na Admin
        $menuAfterItem = config('pluginSettings.ChatRooms.menuAfterItem', 'Usuários');
        $menuSet = config('pluginSettings.ChatRooms.menuSet', 1);

        AdminMenu::add([
            'label' => 'Salas de Chat',
            'icon' => 'messages-square',
            'route' => 'admin.chat-rooms.index',
            'active' => 'admin.chat-rooms.*',
            'permission' => 'manage-chats',
        ], $menuAfterItem, $menuSet);

        // Injeção condicional do widget flutuante no layout da Admin
        HookManager::register('admin.head', function () {
            if (!$this->shouldRenderWidget()) {
                return '';
            }

            return '<link rel="stylesheet" href="' . asset('plugins/chat-rooms/css/chat-widget.css') . '?v=1.0.0">';
        }, 'Chat Rooms');

        HookManager::register('admin.after_all', function () {
            if (!$this->shouldRenderWidget()) {
                return '';
            }

            $position = config('pluginSettings.ChatRooms.widgetPosition', 'bottom-right');
            if (!in_array($position, ['bottom-right', 'bottom-left'], true)) {
                $position = 'bottom-right';
            }

            $config = [
                'userId' => auth()->id(),
                'csrf' => csrf_token(),
                'position' => $position,
                'soundUrl' => asset('plugins/chat-rooms/sounds/notify.wav'),
                'citationSoundUrl' => asset('plugins/chat-rooms/sounds/notify-citation.wav'),
                'reactionsBaseUrl' => asset('plugins/chat-rooms/images/reactions'),
                'pollingOpenMs' => max(2, (int) config('pluginSettings.ChatRooms.pollingOpenSeconds', 4)) * 1000,
                'pollingClosedMs' => max(5, (int) config('pluginSettings.ChatRooms.pollingClosedSeconds', 15)) * 1000,
                'maxLength' => max(50, (int) config('pluginSettings.ChatRooms.maxMessageLength', 2000)),
                'allowImages' => (bool) config('pluginSettings.ChatRooms.allowImages', true),
                'allowFiles' => (bool) config('pluginSettings.ChatRooms.allowFiles', true),
                'maxAttachmentMb' => max(1, (int) config('pluginSettings.ChatRooms.maxAttachmentMb', 5)),
                'endpoints' => [
                    'summary' => route('admin.chat.summary'),
                    'roomBase' => url('/admin/chat/rooms'),
                    'messageDeleteBase' => url('/admin/chat/messages'),
                    'attachmentBase' => url('/admin/chat/attachments'),
                ],
            ];

            return view('chat-rooms::widget', compact('position', 'config'))->render();
        }, 'Chat Rooms');
    }

    protected function shouldRenderWidget(): bool
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        if (app()->runningInConsole() || !auth()->check()) {
            return $cached = false;
        }

        if (!Schema::hasTable('chat_rooms') || !Schema::hasTable('chat_room_users')) {
            return $cached = false;
        }

        return $cached = ChatRoomUser::where('user_id', auth()->id())
            ->where('status', '!=', 'banned')
            ->whereHas('room')
            ->exists();
    }
}
