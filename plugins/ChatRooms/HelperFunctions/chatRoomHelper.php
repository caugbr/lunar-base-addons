<?php

use Plugins\ChatRooms\Models\ChatMessage;
use Plugins\ChatRooms\Models\ChatRoom;
use Plugins\ChatRooms\Models\ChatRoomUser;
use Plugins\ChatRooms\Services\ChatRoomService;

if (!function_exists('chatRoomService')) {
    /**
     * Retorna a instância do serviço principal de gerenciamento de salas.
     */
    function chatRoomService(): ChatRoomService
    {
        return app(ChatRoomService::class);
    }
}

if (!function_exists('chatFindRoom')) {
    /**
     * Localiza uma sala de chat a partir de uma instância, ID numérico ou UUID.
     *
     * @param  ChatRoom|int|string  $room  Instância da sala, ID ou UUID.
     * @return ChatRoom|null
     */
    function chatFindRoom(ChatRoom|int|string $room): ?ChatRoom
    {
        if ($room instanceof ChatRoom) {
            return $room;
        }

        if (is_int($room) || ctype_digit((string) $room)) {
            return ChatRoom::find((int) $room);
        }

        return ChatRoom::where('uuid', (string) $room)->first();
    }
}

if (!function_exists('chatFindRoomByContext')) {
    /**
     * Busca uma sala vinculada a um contexto externo (ex.: 'turma', 'projeto').
     *
     * @param  string  $contextType  Identificador do tipo de origem (ex.: 'turma').
     * @param  int     $contextId    ID do registro na tabela de origem.
     * @return ChatRoom|null
     */
    function chatFindRoomByContext(string $contextType, int $contextId): ?ChatRoom
    {
        return ChatRoom::where('context_type', $contextType)
            ->where('context_id', $contextId)
            ->first();
    }
}

if (!function_exists('chatCreateRoom')) {
    /**
     * Cria uma nova sala de chat com participantes e moderadores iniciais.
     * Caso um mesmo ID apareça em $memberIds e $moderatorIds, prevalece como moderador.
     *
     * @param  string       $name          Nome exibido na lista de salas e no cabeçalho.
     * @param  array<int>   $memberIds     Lista de IDs de usuários comuns ('member').
     * @param  array<int>   $moderatorIds  Lista de IDs de moderadores ('moderator').
     * @param  string|null  $description   Descrição curta opcional da sala.
     * @param  string|null  $contextType   Tipo de vínculo externo opcional (ex.: 'turma').
     * @param  int|null     $contextId     ID do registro externo vinculado.
     * @param  int|null     $createdBy     ID do usuário criador (opcional).
     * @param  bool         $isLocked      Se true, cria a sala já trancada (somente leitura).
     * @return ChatRoom
     */
    function chatCreateRoom(
        string $name,
        array $memberIds = [],
        array $moderatorIds = [],
        ?string $description = null,
        ?string $contextType = null,
        ?int $contextId = null,
        ?int $createdBy = null,
        bool $isLocked = false
    ): ChatRoom {
        return chatRoomService()->createRoom(
            name: $name,
            memberIds: $memberIds,
            moderatorIds: $moderatorIds,
            contextType: $contextType,
            contextId: $contextId,
            createdBy: $createdBy,
            description: $description,
            isLocked: $isLocked
        );
    }
}

if (!function_exists('chatFindOrCreateRoom')) {
    /**
     * Busca a sala do contexto informado ou cria uma nova se não existir.
     * Se já existir, atualiza nome/descrição e sincroniza os usuários preservando
     * quem foi silenciado ('muted') ou banido ('banned') por um moderador.
     *
     * @param  string       $contextType   Identificador do tipo de origem (ex.: 'turma').
     * @param  int          $contextId     ID do registro de origem.
     * @param  string       $name          Nome da sala.
     * @param  array<int>   $memberIds     Lista completa atualizada de IDs de participantes.
     * @param  array<int>   $moderatorIds  Lista completa atualizada de IDs de moderadores.
     * @param  string|null  $description   Descrição da sala (atualizada se diferente de null).
     * @param  int|null     $createdBy     ID do criador (usado apenas na criação inicial).
     * @return ChatRoom
     */
    function chatFindOrCreateRoom(
        string $contextType,
        int $contextId,
        string $name,
        array $memberIds = [],
        array $moderatorIds = [],
        ?string $description = null,
        ?int $createdBy = null
    ): ChatRoom {
        return chatRoomService()->findOrCreateForContext(
            contextType: $contextType,
            contextId: $contextId,
            name: $name,
            memberIds: $memberIds,
            moderatorIds: $moderatorIds,
            description: $description,
            createdBy: $createdBy
        );
    }
}

if (!function_exists('chatDeleteRoom')) {
    /**
     * Exclui permanentemente uma sala (e em cascata seus vínculos e mensagens).
     *
     * @param  ChatRoom|int|string  $room  Instância da sala, ID ou UUID.
     * @return bool  True se a sala existia e foi removida.
     */
    function chatDeleteRoom(ChatRoom|int|string $room): bool
    {
        $model = chatFindRoom($room);
        if (!$model) {
            return false;
        }

        return (bool) $model->delete();
    }
}

if (!function_exists('chatDeleteRoomByContext')) {
    /**
     * Exclui permanentemente a sala associada a um contexto externo (ex.: ao apagar uma turma).
     *
     * @param  string  $contextType  Identificador do tipo de origem (ex.: 'turma').
     * @param  int     $contextId    ID do registro de origem.
     * @return bool  True se a sala existia e foi removida.
     */
    function chatDeleteRoomByContext(string $contextType, int $contextId): bool
    {
        $model = chatFindRoomByContext($contextType, $contextId);
        if (!$model) {
            return false;
        }

        return (bool) $model->delete();
    }
}

if (!function_exists('chatSyncUsers')) {
    /**
     * Sincroniza a lista de participantes e moderadores de uma sala existente.
     * Preserva o status de usuários já marcados como 'muted' ou 'banned'.
     *
     * @param  ChatRoom|int|string  $room           Instância da sala, ID ou UUID.
     * @param  array<int>           $memberIds      IDs dos participantes comuns.
     * @param  array<int>           $moderatorIds   IDs dos moderadores.
     * @param  bool                 $removeMissing  Se true, remove da sala quem não estiver nas listas (exceto 'banned').
     * @return bool  False se a sala não for encontrada.
     */
    function chatSyncUsers(
        ChatRoom|int|string $room,
        array $memberIds,
        array $moderatorIds = [],
        bool $removeMissing = true
    ): bool {
        $model = chatFindRoom($room);
        if (!$model) {
            return false;
        }

        chatRoomService()->syncUsers($model, $memberIds, $moderatorIds, $removeMissing);

        return true;
    }
}

if (!function_exists('chatAddUser')) {
    /**
     * Adiciona um usuário à sala ou atualiza seu papel ('member' ou 'moderator').
     *
     * @param  ChatRoom|int|string  $room    Instância da sala, ID ou UUID.
     * @param  int                  $userId  ID do usuário.
     * @param  string               $role    Papel na sala: 'member' ou 'moderator'.
     * @return ChatRoomUser|null  Retorna null se a sala não existir.
     */
    function chatAddUser(ChatRoom|int|string $room, int $userId, string $role = 'member'): ?ChatRoomUser
    {
        $model = chatFindRoom($room);
        if (!$model) {
            return null;
        }

        return chatRoomService()->addUser($model, $userId, $role);
    }
}

if (!function_exists('chatRemoveUser')) {
    /**
     * Remove completamente um usuário da sala.
     *
     * @param  ChatRoom|int|string  $room    Instância da sala, ID ou UUID.
     * @param  int                  $userId  ID do usuário.
     * @return bool  False se a sala não for encontrada.
     */
    function chatRemoveUser(ChatRoom|int|string $room, int $userId): bool
    {
        $model = chatFindRoom($room);
        if (!$model) {
            return false;
        }

        chatRoomService()->removeUser($model, $userId);

        return true;
    }
}

if (!function_exists('chatSetUserStatus')) {
    /**
     * Altera o status de participação de um usuário já vinculado à sala.
     *
     * @param  ChatRoom|int|string  $room    Instância da sala, ID ou UUID.
     * @param  int                  $userId  ID do usuário.
     * @param  string               $status  Status desejado: 'active', 'muted' ou 'banned'.
     * @return bool  True se o registro foi atualizado.
     */
    function chatSetUserStatus(ChatRoom|int|string $room, int $userId, string $status): bool
    {
        $model = chatFindRoom($room);
        if (!$model || !in_array($status, ['active', 'muted', 'banned'], true)) {
            return false;
        }

        return ChatRoomUser::where('room_id', $model->id)
            ->where('user_id', $userId)
            ->update(['status' => $status]) > 0;
    }
}

if (!function_exists('chatLockRoom')) {
    /**
     * Tranca ou destranca a sala (quando trancada, apenas moderadores enviam mensagens).
     *
     * @param  ChatRoom|int|string  $room    Instância da sala, ID ou UUID.
     * @param  bool                 $locked  True para trancar, false para destrancar.
     * @return bool  False se a sala não for encontrada.
     */
    function chatLockRoom(ChatRoom|int|string $room, bool $locked = true): bool
    {
        $model = chatFindRoom($room);
        if (!$model) {
            return false;
        }

        chatRoomService()->setRoomLock($model, $locked);

        return true;
    }
}

if (!function_exists('chatUnlockRoom')) {
    /**
     * Atalho para destrancar uma sala de chat.
     *
     * @param  ChatRoom|int|string  $room  Instância da sala, ID ou UUID.
     * @return bool  False se a sala não for encontrada.
     */
    function chatUnlockRoom(ChatRoom|int|string $room): bool
    {
        return chatLockRoom($room, false);
    }
}

if (!function_exists('chatPostMessage')) {
    /**
     * Publica programaticamente uma mensagem de texto puro em uma sala
     * (útil para mensagens de boas-vindas ou avisos automáticos de outros plugins).
     *
     * @param  ChatRoom|int|string  $room       Instância da sala, ID ou UUID.
     * @param  int                  $userId     ID do usuário que aparecerá como remetente.
     * @param  string               $body       Conteúdo em texto puro (tags HTML são removidas).
     * @param  int|null             $replyToId  ID opcional de uma mensagem anterior da mesma sala.
     * @return ChatMessage|null  Retorna null se a sala não existir ou o texto ficar vazio.
     */
    function chatPostMessage(
        ChatRoom|int|string $room,
        int $userId,
        string $body,
        ?int $replyToId = null
    ): ?ChatMessage {
        $model = chatFindRoom($room);
        $cleanBody = trim(strip_tags($body));

        if (!$model || $cleanBody === '') {
            return null;
        }

        return ChatMessage::create([
            'room_id' => $model->id,
            'user_id' => $userId,
            'reply_to_id' => $replyToId,
            'body' => $cleanBody,
        ]);
    }
}
