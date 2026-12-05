<?php

namespace Plugins\SocialLogin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Plugins\SocialLogin\SocialLoginServiceProvider;

class AdminSettingsController extends Controller
{
    public function index()
    {
        if (!class_exists(Socialite::class)) {
            session()->now(
                'error',
                '<strong>Pacote ausente:</strong> O pacote <code>laravel/socialite</code> não está instalado. Execute <code>composer require laravel/socialite</code> na raiz do projeto.'
            );
        }

        $tableExists = false;
        try {
            $tableExists = Schema::hasTable('social_accounts');
        } catch (\Throwable $e) {
            $tableExists = false;
        }

        if (!$tableExists) {
            session()->now(
                'warning',
                '<strong>Migration pendente:</strong> A tabela <code>social_accounts</code> ainda não foi criada. Execute <code>php artisan migrate --path=plugins/SocialLogin/database/migrations</code> (ou <code>php artisan migrate</code>).'
            );
        }

        $config = getOption('social_login_config', []);
        if (is_string($config)) {
            $config = json_decode($config, true) ?? [];
        }

        $providers = SocialLoginServiceProvider::supportedProviders();
        $configuredSecrets = [];

        foreach (array_keys($providers) as $key) {
            $configuredSecrets[$key] = !empty(getOption("social_login_secret_{$key}"));
        }

        $defaultRole = config('pluginSettings.SocialLogin.defaultRole', 'subscriber');
        $redirectAfterLogin = config('pluginSettings.SocialLogin.redirectAfterLogin', '/');

        return view('social-login::admin.settings', compact(
            'config',
            'providers',
            'configuredSecrets',
            'defaultRole',
            'redirectAfterLogin'
        ));
    }

    public function update(Request $request)
    {
        $providers = array_keys(SocialLoginServiceProvider::supportedProviders());

        $providersInput = $request->input('providers', []);
        $secretsInput = $request->input('secrets', []);
        $clearSecrets = $request->input('clear_secrets', []);

        $sanitizedProviders = [];
        foreach ($providers as $key) {
            $data = $providersInput[$key] ?? [];
            $sanitizedProviders[$key] = [
                'enabled'   => !empty($data['enabled']),
                'client_id' => trim((string) ($data['client_id'] ?? '')),
            ];

            if (!empty($clearSecrets[$key])) {
                setOption("social_login_secret_{$key}", null, 'text');
            } elseif (!empty(trim((string) ($secretsInput[$key] ?? '')))) {
                setOption("social_login_secret_{$key}", trim($secretsInput[$key]), 'password');
            }
        }

        $config = [
            'allow_registration'       => $request->boolean('allow_registration'),
            'auto_link_by_email'       => $request->boolean('auto_link_by_email'),
            'protect_privileged_roles' => $request->boolean('protect_privileged_roles'),
            'providers'                => $sanitizedProviders,
        ];

        setOption('social_login_config', $config, 'json');

        // if (function_exists('logAdmin')) {
        //     logAdmin('SocialLogin: configurações atualizadas', 'settings', [
        //         'enabled_providers' => array_keys(array_filter($sanitizedProviders, fn ($p) => $p['enabled'])),
        //     ]);
        // }

        return back()->with('success', 'Configurações do Login Social salvas com sucesso!');
    }
}
