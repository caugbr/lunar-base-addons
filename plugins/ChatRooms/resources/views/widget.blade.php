<div id="lunar-chat-widget"
     class="lunar-chat-widget lunar-chat-widget--{{ $position }}"
     aria-live="polite">

    {{-- Botão Launcher Flutuante --}}
    <button type="button"
            id="lunar-chat-launcher"
            class="lunar-chat-launcher"
            aria-label="Abrir salas de bate-papo"
            title="Salas de bate-papo">
        <x-lucide-messages-square class="lucid-icon" />
        <span id="lunar-chat-total-badge" class="lunar-chat-badge" hidden>0</span>
    </button>

    {{-- Janela do Chat --}}
    <div id="lunar-chat-panel" class="lunar-chat-panel">
        {{-- TELA 1: LISTA DE SALAS --}}
        <div id="lunar-chat-view-rooms" class="lunar-chat-view">
            <div class="lunar-chat-header">
                <div class="lunar-chat-header-title">
                    <x-lucide-messages-square class="lucid-icon" />
                    <span>Bate-papo</span>
                </div>
                <div class="lunar-chat-header-actions">
                    <button type="button" class="lunar-chat-icon-btn js-chat-maximize" title="Maximizar">
                        <x-lucide-maximize-2 class="lucid-icon icon-maximize" />
                        <x-lucide-minimize-2 class="lucid-icon icon-minimize" style="display:none;" />
                    </button>
                    <button type="button" class="lunar-chat-icon-btn js-chat-minimize" title="Minimizar">
                        <x-lucide-minus class="lucid-icon" />
                    </button>
                </div>
            </div>
            <div id="lunar-chat-rooms-list" class="lunar-chat-rooms-list">
                <div class="lunar-chat-empty">Carregando salas...</div>
            </div>
        </div>

        {{-- TELA 2: CONVERSA DA SALA --}}
        <div id="lunar-chat-view-room" class="lunar-chat-view" hidden>
            <div class="lunar-chat-header">
                <div class="lunar-chat-header-left">
                    <button type="button" id="lunar-chat-back-btn" class="lunar-chat-icon-btn" title="Voltar às salas">
                        <x-lucide-arrow-left class="lucid-icon" />
                    </button>
                    <div class="lunar-chat-room-meta">
                        <strong id="lunar-chat-room-title">Sala</strong>
                        <small id="lunar-chat-room-subtitle"></small>
                    </div>
                </div>
                <div class="lunar-chat-header-actions">
                    <button type="button" id="lunar-chat-notify-btn" class="lunar-chat-icon-btn" title="Silenciar/Ativar notificações desta sala">
                        <x-lucide-bell class="lucid-icon icon-bell-on" />
                        <x-lucide-bell-off class="lucid-icon icon-bell-off" style="display:none;" />
                    </button>
                    <button type="button" id="lunar-chat-members-btn" class="lunar-chat-icon-btn" title="Participantes e moderação">
                        <x-lucide-users class="lucid-icon" />
                    </button>
                    <button type="button" class="lunar-chat-icon-btn js-chat-maximize" title="Maximizar">
                        <x-lucide-maximize-2 class="lucid-icon icon-maximize" />
                        <x-lucide-minimize-2 class="lucid-icon icon-minimize" style="display:none;" />
                    </button>
                    <button type="button" class="lunar-chat-icon-btn js-chat-minimize" title="Minimizar">
                        <x-lucide-minus class="lucid-icon" />
                    </button>
                </div>
            </div>

            {{-- Mensagem Fixada no Topo --}}
            <div id="lunar-chat-pinned-bar" class="lunar-chat-pinned-bar" hidden>
                <div id="lunar-chat-pinned-jump" class="lunar-chat-pinned-content" title="Ir para mensagem fixada">
                    <x-lucide-pin class="lucid-icon" />
                    <div class="lunar-chat-pinned-text">
                        <small id="lunar-chat-pinned-author"></small>
                        <span id="lunar-chat-pinned-snippet"></span>
                    </div>
                </div>
                <button type="button" id="lunar-chat-unpin-btn" class="lunar-chat-icon-btn" title="Desafixar" hidden>
                    <x-lucide-x class="lucid-icon" />
                </button>
            </div>

            {{-- Painel inline de Participantes / Moderação --}}
            <div id="lunar-chat-members-drawer" class="lunar-chat-members-drawer" hidden>
                <div class="lunar-chat-members-head">
                    <span>Participantes</span>
                    <div class="lunar-chat-members-head-actions">
                        <button type="button" id="lunar-chat-lock-btn" class="lunar-chat-mini-btn" hidden>
                            Trancar sala
                        </button>
                        <button type="button" id="lunar-chat-members-close" class="lunar-chat-icon-btn" title="Fechar">
                            <x-lucide-x class="lucid-icon" />
                        </button>
                    </div>
                </div>
                <div id="lunar-chat-members-list" class="lunar-chat-members-list"></div>
            </div>

            {{-- Mensagens --}}
            <div id="lunar-chat-messages" class="lunar-chat-messages">
                <button type="button" id="lunar-chat-load-older" class="lunar-chat-load-older" hidden>
                    Carregar mensagens anteriores
                </button>
                <div id="lunar-chat-messages-items" class="lunar-chat-messages-items"></div>
            </div>

            <button type="button" id="lunar-chat-new-indicator" class="lunar-chat-new-indicator" hidden>
                Novas mensagens ↓
            </button>

            {{-- Sugestões de @menção --}}
            <div id="lunar-chat-mentions" class="lunar-chat-mentions" hidden></div>

            {{-- Reply Preview --}}
            <div id="lunar-chat-reply-bar" class="lunar-chat-reply-bar" hidden>
                <div class="lunar-chat-reply-info">
                    <small id="lunar-chat-reply-author"></small>
                    <span id="lunar-chat-reply-snippet"></span>
                </div>
                <button type="button" id="lunar-chat-reply-cancel" class="lunar-chat-icon-btn" title="Cancelar resposta">
                    <x-lucide-x class="lucid-icon" />
                </button>
            </div>

            {{-- Preview de Anexo / Imagem Colada --}}
            <div id="lunar-chat-attachment-bar" class="lunar-chat-attachment-bar" hidden>
                <div id="lunar-chat-attachment-preview" class="lunar-chat-attachment-preview"></div>
                <button type="button" id="lunar-chat-attachment-cancel" class="lunar-chat-icon-btn" title="Remover anexo">
                    <x-lucide-x class="lucid-icon" />
                </button>
            </div>

            {{-- Rodapé / Composer --}}
            <div class="lunar-chat-footer">
                <div id="lunar-chat-status-notice" class="lunar-chat-status-notice" hidden></div>
                <form id="lunar-chat-form" class="lunar-chat-form">
                    @if($config['allowImages'] || $config['allowFiles'])
                        @php
                            $acceptParts = [];
                            if ($config['allowImages']) $acceptParts[] = 'image/jpeg,image/png,image/webp,image/gif';
                            if ($config['allowFiles']) $acceptParts[] = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar,.7z';
                        @endphp
                        <input type="file"
                               id="lunar-chat-file-input"
                               accept="{{ implode(',', $acceptParts) }}"
                               hidden>
                        <button type="button"
                                id="lunar-chat-attach-btn"
                                class="lunar-chat-icon-btn lunar-chat-attach-btn"
                                title="Anexar imagem ou arquivo (ou cole uma imagem com Ctrl+V)">
                            <x-lucide-paperclip class="lucid-icon" />
                        </button>
                    @endif
                    <textarea id="lunar-chat-input"
                              rows="1"
                              maxlength="{{ $config['maxLength'] }}"
                              placeholder="Digite sua mensagem... (Enter envia)"></textarea>
                    <button type="submit" id="lunar-chat-send-btn" class="lunar-chat-send-btn" title="Enviar">
                        <x-lucide-send class="lucid-icon" />
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<x-context-menu inline />
<script>
    window.LUNAR_CHAT_CONFIG = @json($config);
</script>
<script src="{{ asset('plugins/chat-rooms/js/chat-widget.js') }}?v=1.2.0"></script>
