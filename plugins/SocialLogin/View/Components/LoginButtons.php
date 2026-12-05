<?php

namespace Plugins\SocialLogin\View\Components;

use Illuminate\View\Component;
use Plugins\SocialLogin\SocialLoginServiceProvider;

class LoginButtons extends Component
{
    public array $activeProviders = [];
    public ?string $returnUrl = null;

    public function __construct(
        public ?string $redirect = null,
        public ?string $title = 'Entre com sua conta',
        public bool $divider = false,
        public bool $hideWhenAuthenticated = true
    ) {
        $this->activeProviders = SocialLoginServiceProvider::getActiveProviders();
        $this->returnUrl = SocialLoginServiceProvider::resolveReturnUrl($this->redirect);
    }

    public function shouldRender(): bool
    {
        if ($this->hideWhenAuthenticated && auth()->check()) {
            return false;
        }

        return !empty($this->activeProviders);
    }

    public function render()
    {
        return view('social-login::public.login-buttons', [
            'activeProviders' => $this->activeProviders,
            'returnUrl'       => $this->returnUrl,
            'title'           => $this->title,
            'showDivider'     => $this->divider,
        ]);
    }
}
