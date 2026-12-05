<?php

namespace Plugins\SocialLogin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Plugins\SocialLogin\Models\SocialAccount;
use Plugins\SocialLogin\SocialLoginServiceProvider;

class SocialAuthController extends Controller
{
    public function redirect(Request $request, string $provider)
    {
        if (!$this->isSystemReady()) {
            return $this->failToLogin('O login social ainda não está pronto neste sistema.');
        }

        if (!$this->configureProvider($provider)) {
            return $this->failToLogin('Este provedor de login social não está ativo ou configurado.');
        }

        $candidate = $request->query('return_to') ?: $request->query('redirect') ?: url()->previous();
        if ($this->isValidReturnUrl($candidate, $request)) {
            session(['social_login_return_url' => $candidate]);
        }

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        if (!$this->isSystemReady()) {
            return $this->failToLogin('Login social indisponível (pacote ou tabela social_accounts ausente).');
        }

        if (!$this->configureProvider($provider)) {
            return $this->failToLogin("Provedor '{$provider}' não está ativo ou faltam Client ID / Client Secret.");
        }

        if ($request->filled('error')) {
            $reason = $request->input('error_description', $request->input('error'));
            return $this->failToLogin("Autenticação cancelada ou recusada pelo provedor ({$reason}).");
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return $this->failToLogin('Falha ao validar retorno com o provedor: ' . $e->getMessage());
        }

        $providerId = (string) $socialUser->getId();
        if ($providerId === '') {
            return $this->failToLogin('Identificador inválido retornado pelo provedor.');
        }

        $config = $this->getPluginConfig();

        try {
            $user = DB::transaction(function () use ($provider, $providerId, $socialUser, $config) {
                // 1. Busca vínculo existente por (provider, provider_id)
                $account = SocialAccount::where('provider', $provider)
                    ->where('provider_id', $providerId)
                    ->first();

                if ($account && $account->user) {
                    return $account->user;
                }

                // 2. Fallback por e-mail
                $email = $socialUser->getEmail();
                if (empty($email)) {
                    throw new \RuntimeException('O provedor não forneceu um endereço de e-mail.');
                }

                $existingUser = User::where('email', $email)->first();

                if ($existingUser) {
                    if (empty($config['auto_link_by_email'])) {
                        throw new \RuntimeException('Já existe uma conta cadastrada com este e-mail. Entre com sua senha.');
                    }

                    if (!$this->isEmailVerified($provider, $socialUser)) {
                        throw new \RuntimeException('Não foi possível confirmar se o e-mail deste provedor é verificado.');
                    }

                    if (!empty($config['protect_privileged_roles'])) {
                        $defaultRole = config('pluginSettings.SocialLogin.defaultRole', 'subscriber');
                        $unprivilegedRoles = (array) config('pluginSettings.SocialLogin.unprivilegedRoles', ['subscriber', 'guest']);
                        $allowedAutoLinkRoles = array_values(array_unique(array_filter(array_merge($unprivilegedRoles, [$defaultRole]))));

                        if (!in_array($existingUser->role, $allowedAutoLinkRoles, true)) {
                            throw new \RuntimeException('Por segurança, contas com este nível de acesso não podem ser vinculadas automaticamente por e-mail.');
                        }
                    }

                    SocialAccount::create([
                        'user_id'     => $existingUser->id,
                        'provider'    => $provider,
                        'provider_id' => $providerId,
                    ]);

                    return $existingUser;
                }

                // 3. Usuário novo: criação automática
                if (!($config['allow_registration'] ?? true)) {
                    throw new \RuntimeException('O cadastro automático de novas contas por login social está desativado.');
                }

                $defaultRole = config('pluginSettings.SocialLogin.defaultRole', 'subscriber');
                $name = trim((string) ($socialUser->getName() ?: $socialUser->getNickname() ?: Str::before($email, '@')));

                $newUser = new User();
                $newUser->name = Str::limit($name, 255, '');
                $newUser->email = $email;
                $newUser->role = $defaultRole;
                $newUser->password = Hash::make(Str::random(40));

                if ($this->isEmailVerified($provider, $socialUser)) {
                    $newUser->email_verified_at = now();
                }

                $newUser->save();

                SocialAccount::create([
                    'user_id'     => $newUser->id,
                    'provider'    => $provider,
                    'provider_id' => $providerId,
                ]);

                logAdmin('SocialLogin: nova conta criada', 'users', [
                    'user_id'  => $newUser->id,
                    'provider' => $provider,
                    'role'     => $defaultRole,
                ]);

                return $newUser;
            });
        } catch (\RuntimeException $e) {
            return $this->failToLogin($e->getMessage());
        } catch (\Throwable $e) {
            return $this->failToLogin('Erro interno ao concluir o login social: ' . $e->getMessage());
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        // Registrar no log para controle
        logAdmin("Login social realizado ({$provider}): {$user->name}", 'auth');

        $fallback = config('pluginSettings.SocialLogin.redirectAfterLogin', '/');
        $returnUrl = session()->pull('social_login_return_url');

        if (session()->has('url.intended')) {
            return redirect()->intended($fallback);
        }

        return redirect($this->isValidReturnUrl($returnUrl, $request) ? $returnUrl : $fallback);
    }

    protected function failToLogin(string $message)
    {
        Log::warning('SocialLogin failToLogin: ' . $message);

        return redirect('/login')
            ->with('error', $message)
            ->withErrors(['social' => $message]);
    }

    protected function isSystemReady(): bool
    {
        if (!class_exists(Socialite::class)) {
            return false;
        }

        try {
            return Schema::hasTable('social_accounts');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function getPluginConfig(): array
    {
        $config = getOption('social_login_config', []);
        if (is_string($config)) {
            $config = json_decode($config, true) ?? [];
        }

        return array_merge([
            'allow_registration'       => true,
            'auto_link_by_email'       => true,
            'protect_privileged_roles' => true,
            'providers'                => [],
        ], $config);
    }

    protected function configureProvider(string $provider): bool
    {
        $supported = SocialLoginServiceProvider::supportedProviders();
        if (!isset($supported[$provider])) {
            return false;
        }

        $config = $this->getPluginConfig();
        $providerConfig = $config['providers'][$provider] ?? [];
        $clientId = $providerConfig['client_id'] ?? '';
        $clientSecret = getOption("social_login_secret_{$provider}");

        if (empty($providerConfig['enabled']) || empty($clientId) || empty($clientSecret)) {
            return false;
        }

        config()->set("services.{$provider}", [
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
            'redirect'      => route('social-login.callback', ['provider' => $provider]),
        ]);

        return true;
    }

    protected function isEmailVerified(string $provider, $socialUser): bool
    {
        $raw = $socialUser->user ?? [];

        if ($provider === 'google') {
            return (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? true);
        }

        if ($provider === 'github') {
            return !empty($socialUser->getEmail());
        }

        if ($provider === 'facebook') {
            return !empty($socialUser->getEmail());
        }

        return false;
    }

    protected function isValidReturnUrl(?string $url, Request $request): bool
    {
        if (empty($url)) {
            return false;
        }

        $isRelative = str_starts_with($url, '/') && !str_starts_with($url, '//');
        $sameHost = parse_url($url, PHP_URL_HOST) === $request->getHost();

        if (!$isRelative && !$sameHost) {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH) ?? '/';

        return !preg_match('#^/(login|register|logout|forgot-password|reset-password|auth/social)#i', $path);
    }
}
