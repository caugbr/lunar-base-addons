<div class="plugin-help-content">
    <header>
        <h3>
            <x-lucide-key-round class="lucid-icon" /> Login Social (OAuth 2.0)
        </h3>
        <p>
            Permite que visitantes e usuários façam login com um clique utilizando contas externas como Google, Facebook ou GitHub, sem precisar preencher formulários de cadastro.
        </p>
    </header>

    <h4>Requisitos de Instalação</h4>
    <p>
        1. Instale o pacote oficial do Laravel na raiz do projeto:<br>
        <code>composer require laravel/socialite</code><br><br>
        2. Execute a migration para criar a tabela <code>social_accounts</code>:<br>
        <code>php artisan migrate</code>
    </p>

    <h4>Como Funciona</h4>
    <p>
        Os vínculos entre provedores externos e usuários são salvos em <code>social_accounts</code>, enquanto as credenciais (<code>Client Secret</code>) são armazenadas de forma criptografada nas Options do sistema.
    </p>

    <blockquote>
        <strong>Hook na Tela de Login:</strong>
        <p>
            Este plugin registra os botões automaticamente no hook <code>auth.login_after_form</code>. Os botões só são exibidos quando pelo menos um provedor está ativo e com Client ID e Client Secret configurados.
        </p>
    </blockquote>

    <x-configurable-plugin-values plugin="SocialLogin" />
</div>
