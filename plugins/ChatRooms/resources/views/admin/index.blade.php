@extends('admin.layout')
@section('header_title', 'Salas de Chat')
@section('header_subtitle', 'Gerencie salas de bate-papo e grupos de participantes')

@section('content')
<div class="admin-card">
    @if(!empty($dbNotFound))
        @include('chat-rooms::admin.db-not-found')
    @else
    <div class="admin-card-header">
        <h2><x-lucide-messages-square class="lucid-icon" /> Salas de Chat</h2>
        <a href="{{ route('admin.chat-rooms.create') }}" class="admin-btn admin-btn-primary">
            <x-lucide-plus class="lucid-icon" /> <span>Nova Sala</span>
        </a>
    </div>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sala</th>
                    <th>Origem / Contexto</th>
                    <th>Participantes</th>
                    <th>Mensagens</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rooms as $room)
                    <tr>
                        <td>
                            <strong>{{ $room->name }}</strong>
                            @if($room->description)
                                <br><small class="admin-text-muted">{{ Str::limit($room->description, 60) }}</small>
                            @endif
                        </td>
                        <td>
                            @if($room->context_type)
                                <span class="admin-badge admin-badge-info">{{ $room->context_type }} #{{ $room->context_id }}</span>
                            @else
                                <span class="admin-text-muted">Avulsa</span>
                            @endif
                        </td>
                        <td>
                            {{ $room->active_users_count }}
                            <small class="admin-text-muted">({{ $room->moderators_count }} mod.)</small>
                        </td>
                        <td>{{ number_format($room->messages_count) }}</td>
                        <td>
                            @if($room->is_locked)
                                <span class="admin-badge admin-badge-inactive">Trancada</span>
                            @else
                                <span class="admin-badge admin-badge-active">Aberta</span>
                            @endif
                        </td>
                        <td class="admin-actions">
                            <div>
                                <a href="{{ route('admin.chat-rooms.edit', $room->id) }}" class="admin-btn admin-btn-secondary" style="padding: 4px 12px;" title="Editar">
                                    <x-lucide-pencil class="lucid-icon" />
                                </a>
                                <form method="POST" action="{{ route('admin.chat-rooms.destroy', $room->id) }}" data-confirm="Excluir esta sala e todo seu histórico?" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="admin-btn admin-btn-danger" style="padding: 4px 12px;" title="Excluir">
                                        <x-lucide-trash-2 class="lucid-icon" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="admin-empty-list">
                                <div>
                                    <x-lucide-message-square-off class="lucid-icon" />
                                </div>
                                <h3>Nenhuma sala criada</h3>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $rooms->links() }}
    </div>
    @endif
</div>
@endsection
