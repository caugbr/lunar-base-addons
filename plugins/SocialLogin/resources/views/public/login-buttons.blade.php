@once
<style>
    .social-login-box {
        margin-top: 1rem;
    }
    .social-login-box--divider {
        margin-top: 1.25rem;
        /* padding-top: 1.25rem;
        border-top: 1px solid rgba(255, 255, 255, 0.12); */
    }
    .social-login-title {
        text-align: center;
        font-size: 0.85rem;
        opacity: 0.8;
        margin-bottom: 0.85rem;
    }
    .social-login-buttons {
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
    }
    .social-login-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
        width: 100%;
        padding: 0.65rem 1rem;
        border-radius: 8px;
        border: 1px solid rgba(0, 0, 0, 0.12);
        font-size: 0.92rem;
        font-weight: 600;
        text-decoration: none;
        transition: opacity 0.2s ease, transform 0.1s ease;
        box-sizing: border-box;
    }
    .social-login-btn:hover {
        opacity: 0.92;
    }
    .social-login-btn:active {
        transform: scale(0.99);
    }
    .social-login-btn svg {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
    }
</style>
@endonce

<div class="social-login-box {{ !empty($showDivider) ? 'social-login-box--divider' : '' }}">
    @if(!empty($title))
        <div class="social-login-title">{{ $title }}</div>
    @endif

    <div class="social-login-buttons">
        @foreach($activeProviders as $key => $meta)
            @php
                $params = ['provider' => $key];
                if (!empty($returnUrl)) {
                    $params['return_to'] = $returnUrl;
                }
            @endphp
            <a href="{{ route('social-login.redirect', $params) }}"
               class="social-login-btn"
               style="background-color: {{ $meta['color'] }}; color: {{ $meta['text'] }};">
                @if($key === 'google')
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.1.74-2.5 1.18-4.22 1.18-3.24 0-5.99-2.19-6.97-5.14H1.02v3.14C3.03 21.16 7.21 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5.03 14.03A7.2 7.2 0 0 1 4.65 12c0-.7.13-1.38.38-2.03V6.83H1.02A11.98 11.98 0 0 0 0 12c0 1.94.46 3.77 1.02 5.17l4.01-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.83c1.8 0 3.41.62 4.68 1.83l3.51-3.51C18.07 1.19 15.3 0 12 0 7.21 0 3.03 2.84 1.02 6.83l4.01 3.14c.98-2.95 3.73-5.14 6.97-5.14Z"/>
                    </svg>
                @elseif($key === 'facebook')
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.413c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073Z"/>
                    </svg>
                @elseif($key === 'github')
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/>
                    </svg>
                @endif
                <span>Continuar com {{ $meta['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>
