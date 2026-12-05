@extends('admin.layout')

@section('header_title', 'Login Social')
@section('header_subtitle', 'Configure provedores OAuth externos (Google, Facebook, GitHub)')

@section('content')
    <div class="admin-card">
        <div class="admin-card-header">
            <h2><x-lucide-key-round class="lucid-icon" /> Configurações do Login Social</h2>
        </div>

        <form method="POST" action="{{ route('admin.social-login.settings.update') }}">
            @csrf

            <div class="settings-group">
                <h3>Comportamento de Contas</h3>

                <div class="social-checks-list">
                    <label class="checkbox-label">
                        <input type="checkbox" name="allow_registration" value="1"
                            {{ ($config['allow_registration'] ?? true) ? 'checked' : '' }}>
                        <span>Criar conta automaticamente para novos usuários (papel padrão: <code>{{ $defaultRole }}</code>)</span>
                    </label>

                    <label class="checkbox-label">
                        <input type="checkbox" name="auto_link_by_email" value="1"
                            {{ ($config['auto_link_by_email'] ?? true) ? 'checked' : '' }}>
                        <span>Vincular automaticamente se já existir um usuário com o mesmo e-mail verificado</span>
                    </label>

                    <label class="checkbox-label">
                        <input type="checkbox" name="protect_privileged_roles" value="1"
                            {{ ($config['protect_privileged_roles'] ?? true) ? 'checked' : '' }}>
                        <span>Bloquear vinculação automática por e-mail para contas privilegiadas (<code>admin</code>, <code>editor</code>)</span>
                    </label>
                </div>

                <p class="form-help" style="margin-top: 0.75rem;">
                    Redirecionamento pós-login configurado em <code>pluginSettings.SocialLogin.redirectAfterLogin</code>:
                    <code>{{ $redirectAfterLogin }}</code>
                </p>
            </div>

            <div class="settings-group social-providers-section">
                <h3>Provedores OAuth 2.0</h3>

                <div class="social-providers-grid">
                    @foreach($providers as $key => $meta)
                        @php
                            $pConfig = $config['providers'][$key] ?? [];
                            $hasSecret = $configuredSecrets[$key] ?? false;
                            $callbackUrl = route('social-login.callback', ['provider' => $key]);
                        @endphp
                        <div class="social-provider-card">
                            <div class="social-provider-header">
                                <strong>{{ $meta['label'] }}</strong>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="providers[{{ $key }}][enabled]" value="1"
                                        {{ !empty($pConfig['enabled']) ? 'checked' : '' }}>
                                    <span>Ativo</span>
                                </label>
                            </div>

                            <div class="form-group">
                                <label for="client_id_{{ $key }}">Client ID</label>
                                <input type="text"
                                       id="client_id_{{ $key }}"
                                       name="providers[{{ $key }}][client_id]"
                                       value="{{ $pConfig['client_id'] ?? '' }}"
                                       placeholder="Cole o Client ID do {{ $meta['label'] }}"
                                       class="form-input">
                            </div>

                            <div class="form-group">
                                <label for="secret_{{ $key }}">
                                    Client Secret
                                    @if($hasSecret)
                                        <span class="secret-badge">Configurado (criptografado)</span>
                                    @endif
                                </label>
                                <input type="password"
                                       id="secret_{{ $key }}"
                                       name="secrets[{{ $key }}]"
                                       value=""
                                       autocomplete="new-password"
                                       placeholder="{{ $hasSecret ? 'Deixe em branco para manter o secret atual' : 'Cole o Client Secret' }}"
                                       class="form-input">

                                @if($hasSecret)
                                    <label class="checkbox-label" style="margin-top: 0.4rem;">
                                        <input type="checkbox" name="clear_secrets[{{ $key }}]" value="1">
                                        <span class="text-muted">Remover secret salvo</span>
                                    </label>
                                @endif
                            </div>

                            <div class="form-group" style="margin-bottom: 0;">
                                <label>URL de Callback (Redirect URI)</label>
                                <input type="text" readonly value="{{ $callbackUrl }}"
                                       onclick="this.select()" class="form-input callback-readonly">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="buttons" style="margin-top: 1.5rem;">
                <button type="submit" class="admin-btn admin-btn-primary">
                    <x-lucide-save class="lucid-icon" /> Salvar Configurações
                </button>
            </div>
        </form>
    </div>
@endsection

@push('styles')
<style>
    .social-checks-list { display: flex; flex-direction: column; gap: 0.65rem; margin-top: 0.75rem; }
    .social-providers-section { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--color-border); }
    .social-providers-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; margin-top: 1rem; }
    .social-provider-card { background: var(--color-bg-dark); border: 1px solid var(--color-border); border-radius: 8px; padding: 1.25rem; }
    .social-provider-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--color-border); }
    .secret-badge { font-size: 0.72rem; color: #10b981; font-weight: 600; margin-left: 0.4rem; }
    .callback-readonly { font-size: 0.8rem; opacity: 0.85; cursor: pointer; }
</style>
@endpush
