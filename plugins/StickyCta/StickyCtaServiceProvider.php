<?php

namespace Plugins\StickyCta;

use Illuminate\Support\ServiceProvider;
use App\Services\EditorManager;

class StickyCtaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Assets do editor no painel admin
        EditorManager::registerScript(asset('plugins/sticky-cta/js/sticky-cta-block.js'));
        EditorManager::registerStyle(asset('plugins/sticky-cta/css/sticky-cta-editor.css'));

        // Assets do site público
        addStyle('sticky-cta-front-css', asset('plugins/sticky-cta/css/sticky-cta-front.css'), [], '1.0.0');
        addScript('sticky-cta-front-js', asset('plugins/sticky-cta/js/sticky-cta-front.js'), [], '1.0.0', true, true);
    }
}
