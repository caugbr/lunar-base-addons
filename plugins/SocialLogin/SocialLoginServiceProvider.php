<?php

namespace Plugins\SocialLogin;

use App\Helpers\ContentHelper;
use App\Support\AdminMenu;
use App\Support\HookManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\Facades\Socialite;
use Plugins\SocialLogin\View\Components\LoginButtons;

class SocialLoginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $routesFile = __DIR__ . '/routes.php';
        if (file_exists($routesFile)) {
            $this->loadRoutesFrom($routesFile);
        }
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'social-login');

        if (is_dir(__DIR__ . '/database/migrations')) {
            $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
        }

        // Componente Blade global: <x-social-login-buttons />
        Blade::component('social-login-buttons', LoginButtons::class);

        $menuAfterItem = config('pluginSettings.SocialLogin.menuAfterItem', 'Configurações');
        $menuSet = (int) config('pluginSettings.SocialLogin.menuSet', 1);

        AdminMenu::add([
            'label'      => 'Login Social',
            'icon'       => 'key-round',
            'route'      => 'admin.social-login.settings',
            'active'     => 'admin.social-login.*',
            'permission' => 'manage-settings',
        ], $menuAfterItem, $menuSet);

        // Hook opcional na tela de login
        if (config('pluginSettings.SocialLogin.showInLoginHook', true)) {
            HookManager::register('auth.login_after_form', function ($params = []) {
                return self::renderButtons(null, 'ou continue com', true, false);
            }, 'SocialLogin Buttons');
        }

        // Shortcode [social_login] para Páginas e Posts
        if (class_exists(ContentHelper::class)) {
            ContentHelper::registerShortcode(
                'social_login',
                function ($attributes, $content) {
                    $hideIfAuth = filter_var($attributes['hide_if_logged_in'] ?? true, FILTER_VALIDATE_BOOLEAN);

                    return self::renderButtons(
                        $attributes['redirect'] ?? null,
                        $attributes['title'] ?? 'Entre com sua conta',
                        false,
                        $hideIfAuth
                    );
                },
                'Renderiza os botões de login social ativos',
                '[social_login]',
                [
                    'redirect' => [
                        'label'       => 'URL de retorno após o login (opcional)',
                        'type'        => 'text',
                        'placeholder' => 'Vazio = retorna para a página atual',
                    ],
                    'title' => [
                        'label'       => 'Título acima dos botões (opcional)',
                        'type'        => 'text',
                        'placeholder' => 'Entre com sua conta',
                    ],
                ]
            );
        }
    }

    /**
     * Renderiza os botões de login social a partir de qualquer lugar (Hook, Shortcode ou View).
     */
    public static function renderButtons(
        ?string $redirectTo = null,
        ?string $title = 'Entre com sua conta',
        bool $showDivider = false,
        bool $hideWhenAuthenticated = true
    ): string {
        if ($hideWhenAuthenticated && auth()->check()) {
            return '';
        }

        $activeProviders = self::getActiveProviders();
        if (empty($activeProviders)) {
            return '';
        }

        $returnUrl = self::resolveReturnUrl($redirectTo);

        return view('social-login::public.login-buttons', compact(
            'activeProviders',
            'returnUrl',
            'title',
            'showDivider'
        ))->render();
    }

    /**
     * Determina a URL relativa segura para retornar após o login.
     */
    public static function resolveReturnUrl(?string $explicitRedirect = null): ?string
    {
        $request = request();

        if (self::isSafeLocalPathOrUrl($explicitRedirect, $request)) {
            return self::toRelativeUrl($explicitRedirect);
        }

        $currentPath = $request->getPathInfo();

        // Se o botão está numa página comum do site (curso, post, home), volta para ela mesma
        if (!self::isAuthPath($currentPath)) {
            return $request->getRequestUri();
        }

        // Se está em /login ou /register, tenta capturar a página anterior de onde o usuário veio
        $previous = url()->previous();
        if (self::isSafeLocalPathOrUrl($previous, $request)) {
            $prevPath = parse_url($previous, PHP_URL_PATH) ?? '/';
            if (!self::isAuthPath($prevPath)) {
                $relative = self::toRelativeUrl($previous);
                session(['social_login_return_url' => $relative]);
                return $relative;
            }
        }

        return session('social_login_return_url');
    }

    public static function getActiveProviders(): array
    {
        if (!class_exists(Socialite::class)) {
            return [];
        }

        try {
            if (!Schema::hasTable('social_accounts')) {
                return [];
            }
        } catch (\Throwable $e) {
            return [];
        }

        $config = getOption('social_login_config', []);
        if (is_string($config)) {
            $config = json_decode($config, true) ?? [];
        }

        $activeProviders = [];
        foreach (self::supportedProviders() as $key => $meta) {
            $pConfig = $config['providers'][$key] ?? [];
            $isEnabled = !empty($pConfig['enabled']);
            $hasClientId = !empty($pConfig['client_id']);
            $hasSecret = !empty(getOption("social_login_secret_{$key}"));

            if ($isEnabled && $hasClientId && $hasSecret) {
                $activeProviders[$key] = $meta;
            }
        }

        return $activeProviders;
    }

    public static function supportedProviders(): array
    {
        return [
            'google' => [
                'label' => 'Google',
                'color' => '#ffffff',
                'text'  => '#1f2937',
            ],
            'facebook' => [
                'label' => 'Facebook',
                'color' => '#1877f2',
                'text'  => '#ffffff',
            ],
            'github' => [
                'label' => 'GitHub',
                'color' => '#24292f',
                'text'  => '#ffffff',
            ],
        ];
    }

    protected static function isAuthPath(string $path): bool
    {
        return (bool) preg_match('#^/(login|register|logout|forgot-password|reset-password|auth/social)#i', $path);
    }

    protected static function isSafeLocalPathOrUrl(?string $url, $request): bool
    {
        if (empty($url)) {
            return false;
        }

        $isRelative = str_starts_with($url, '/') && !str_starts_with($url, '//');
        $sameHost = parse_url($url, PHP_URL_HOST) === $request->getHost();

        return $isRelative || $sameHost;
    }

    protected static function toRelativeUrl(string $url): string
    {
        if (str_starts_with($url, '/')) {
            return $url;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);

        return $query ? "{$path}?{$query}" : $path;
    }
}
