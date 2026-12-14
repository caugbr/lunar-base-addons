@extends('admin.layout')

@section('header_title', 'Telegram Notifier')
@section('header_subtitle', 'Configure notificações automáticas do site direto no seu Telegram')

@section('content')

{{-- Card de Configuração --}}
<div class="admin-card">
    <div class="admin-card-header">
        <h2><x-lucide-bot class="lucid-icon" /> Credenciais do Bot</h2>
    </div>

    <form method="POST" action="{{ route('admin.telegram-notifier.update') }}">
        @csrf

        <div class="form-group" style="margin-bottom: 1.25rem;">
            <label for="telegram_bot_token">Token da API do Bot *</label>
            <input type="text"
                    name="telegram_bot_token"
                    id="telegram_bot_token"
                    class="form-input"
                    value="{{ old('telegram_bot_token', $botToken) }}"
                    placeholder="Ex: 123456789:ABCdefGhIJKlmNoPQRsTUVwxyZ"
                    required>
            <small class="form-help">Token fornecido pelo <strong>@BotFather</strong> ao criar seu bot.</small>
        </div>

        <div class="form-group" style="margin-bottom: 1.5rem;">
            <label for="telegram_chat_id">Chat ID (Destinatário) *</label>
            <input type="text"
                    name="telegram_chat_id"
                    id="telegram_chat_id"
                    class="form-input"
                    value="{{ old('telegram_chat_id', $chatId) }}"
                    placeholder="Ex: 987654321 ou -1001234567890"
                    required>
            <small class="form-help">ID do usuário, grupo ou canal. Para grupos, adicione o bot ao grupo antes de testar.</small>
        </div>

        <div class="buttons" style="display: flex; justify-content: flex-end;">
            <button type="submit" class="admin-btn admin-btn-primary">
                <x-lucide-save class="lucid-icon" /> Salvar Configurações
            </button>
        </div>
    </form>
</div>

{{-- Card de Teste de Conexão --}}
<div class="admin-card">
    <div class="admin-card-header">
        <h3><x-lucide-send class="lucid-icon" /> Teste de Conexão</h3>
    </div>

    <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: 1.25rem; line-height: 1.5;">
        Clique no botão abaixo para disparar uma mensagem de teste para o Telegram usando as credenciais salvas acima.
    </p>

    <form method="POST" action="{{ route('admin.telegram-notifier.test') }}">
        @csrf
        <div class="buttons" style="justify-content: flex-start;">
            <button type="submit" class="admin-btn admin-btn-secondary" {{ empty($botToken) || empty($chatId) ? 'disabled' : '' }}>
                <x-lucide-message-square class="lucid-icon" /> Enviar Mensagem de Teste
            </button>
        </div>
    </form>
</div>

{{-- Card de Destinatários Nomeados --}}
<div class="admin-card">
    <div class="admin-card-header">
        <h3><x-lucide-users class="lucid-icon" /> Destinatários Nomeados</h3>
    </div>

    <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: 1.25rem; line-height: 1.5;">
        Cadastre outros chats, grupos ou canais usando o mesmo bot. No código, use o identificador gerado em <code>telegramNotify($msg, 'identificador')</code>.
    </p>

    <form method="POST" action="{{ route('admin.telegram-notifier.recipients.store') }}" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: flex-end; margin-bottom: 1.5rem;">
        @csrf

        <div class="form-group" style="flex: 1 1 220px; margin-bottom: 0;">
            <label for="recipient_name">Nome *</label>
            <input type="text" name="name" id="recipient_name" class="form-input" placeholder="Ex: Telegram para Marcia" required>
        </div>

        <div class="form-group" style="flex: 1 1 220px; margin-bottom: 0;">
            <label for="recipient_chat_id">Chat ID *</label>
            <input type="text" name="chat_id" id="recipient_chat_id" class="form-input" placeholder="Ex: 987654321 ou -1001234567890" required>
        </div>

        <button type="submit" class="admin-btn admin-btn-primary">
            <x-lucide-plus class="lucid-icon" /> Adicionar
        </button>
    </form>

    @if(!empty($recipients))
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Identificador (slug)</th>
                        <th>Chat ID</th>
                        <th style="width: 1%; white-space: nowrap;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recipients as $slug => $item)
                        <tr>
                            <td>{{ $item['name'] }}</td>
                            <td><code>{{ $slug }}</code></td>
                            <td><code>{{ $item['chat_id'] }}</code></td>
                            <td style="white-space: nowrap; display: flex; gap: 0.5rem;">
                                <form method="POST" action="{{ route('admin.telegram-notifier.recipients.test', $slug) }}">
                                    @csrf
                                    <button type="submit" class="admin-btn admin-btn-secondary admin-btn-sm" {{ empty($botToken) ? 'disabled' : '' }}>
                                        Testar
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.telegram-notifier.recipients.destroy', $slug) }}" data-confirm="Remover o destinatário '{{ $item['name'] }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">
                                        Remover
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color: var(--color-text-muted); font-size: 0.875rem; margin: 0;">
            Nenhum destinatário adicional cadastrado.
        </p>
    @endif
</div>

@endsection
