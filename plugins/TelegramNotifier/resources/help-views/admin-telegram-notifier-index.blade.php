<div class="help-content">
    <div class="help-header">
        <h3>
            <x-lucide-help-circle class="lucid-icon" />
            Telegram Notifier
        </h3>
        <p>Configure o bot e o destinatário para disparar notificações do site direto no Telegram.</p>
    </div>

    <div class="help-body">
        <ul class="help-list">
            <li>
                <strong>1. Token da API do Bot (via @BotFather):</strong>
                <ul>
                    <li>No Telegram, busque pelo bot oficial <strong>@BotFather</strong> (com selo de verificado), clique em <strong>Iniciar</strong> e envie <code>/newbot</code>.</li>
                    <li>Informe um <strong>nome de exibição</strong> para o bot e depois um <strong>username</strong> único terminado em <code>bot</code> (ex: <code>MeuSiteAlertasBot</code>).</li>
                    <li>Copie o token HTTP API gerado (formato <code>123456789:ABCdef...</code>) e cole no campo <strong>Token da API do Bot</strong>, sem espaços extras.</li>
                </ul>
            </li>
            <li>
                <strong>2. Chat ID (Destinatário):</strong>
                O preenchimento varia conforme onde você deseja receber os alertas:
                <ul>
                    <li>
                        <strong>Conversa privada (só você):</strong> Abra o link <code>t.me/seu_bot</code> informado pelo @BotFather e clique em <strong>Iniciar</strong> (<code>/start</code>) — bots não conseguem iniciar conversa sem isso. Em seguida, acesse <code>https://api.telegram.org/botSEU_TOKEN/getUpdates</code> no navegador (ou consulte o <code>@userinfobot</code>) e copie o <code>id</code> numérico positivo encontrado em <code>chat</code>.
                    </li>
                    <li>
                        <strong>Grupo:</strong> Adicione o seu bot como membro do grupo e envie uma mensagem com barra (ex: <code>/teste</code>) para garantir que ele enxergue a mensagem. Acesse <code>https://api.telegram.org/botSEU_TOKEN/getUpdates</code> e copie o <code>id</code> do grupo — ele sempre começa com sinal de menos (ex: <code>-1001234567890</code>). Copie junto com o <code>-</code>.
                    </li>
                    <li>
                        <strong>Canal:</strong> Adicione o bot como <strong>Administrador</strong> do canal com permissão de postar, envie uma mensagem no canal e consulte o <code>id</code> (<code>-100...</code>) via <code>getUpdates</code> — ou informe <code>@username_do_canal</code> caso seja público.
                    </li>
                </ul>
            </li>
            <li>
                <strong>3. Teste de Conexão:</strong>
                O botão <strong>Enviar Mensagem de Teste</strong> utiliza as credenciais já gravadas no banco de dados e permanece desabilitado enquanto Token e Chat ID não estiverem salvos.
            </li>
            <li>
                <strong>Uso no Código (Desenvolvedores):</strong>
                Com tudo configurado, qualquer módulo ou plugin pode disparar alertas formatados em HTML usando o helper global <code>telegramNotify($mensagem, $chatIdOpcional)</code>.
            </li>
        </ul>
    </div>

    <div class="help-footer">
        <div>
            <x-lucide-info class="lucid-icon" />
            <div>
                Clique primeiro em <strong>Salvar Configurações</strong> antes de testar o envio. Por segurança, evite salvar ou compartilhar a URL do <code>getUpdates</code>, pois ela contém o token secreto do seu bot.
            </div>
        </div>
    </div>
</div>
