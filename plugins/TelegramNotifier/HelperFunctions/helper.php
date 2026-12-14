<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

if (!function_exists('telegramRecipients')) {
    /**
     * Retorna os destinatários nomeados cadastrados no plugin Telegram Notifier.
     *
     * Útil para montar listas de seleção (<select>) em configurações ou outros plugins.
     *
     * Exemplo de retorno:
     *   ['marcia' => 'Telegram para Marcia', 'grupo-xy' => 'Grupo com X e Y']
     *
     * @return array<string, string> Array associativo no formato [slug => nome]
     */
    function telegramRecipients(): array
    {
        $recipients = getOption('telegram_recipients', []);

        if (!is_array($recipients) || empty($recipients)) {
            return [];
        }

        return collect($recipients)
            ->mapWithKeys(fn ($item, $slug) => [$slug => $item['name'] ?? $slug])
            ->all();
    }
}

if (!function_exists('telegramNotify')) {
    /**
     * Dispara uma notificação para o Telegram via Bot API.
     *
     * O parâmetro $target aceita múltiplos formatos:
     * - null / ''       : Usa o Chat ID padrão configurado em "Credenciais do Bot".
     * - slug ou nome    : Busca o Chat ID na lista de "Destinatários Nomeados" (ex: 'marcia').
     * - Chat ID direto  : Envia diretamente para o ID informado (ex: '987654321' ou '-1001234567890') ou '@canal'.
     * - array           : Envia a mesma mensagem para múltiplos destinatários (misturando slugs e IDs).
     *
     * Exemplos:
     *   telegramNotify('<b>Nova venda!</b>');
     *   telegramNotify('<b>Nova matrícula!</b>', 'marcia');
     *   telegramNotify('<b>Alerta geral</b>', ['marcia', 'grupo-xy', '987654321']);
     *
     * @param string            $message   Mensagem formatada (HTML por padrão).
     * @param string|array|null $target    Destinatário(s): null (padrão), slug/nome cadastrado, Chat ID/@canal ou lista deles.
     * @param string            $parseMode Modo de formatação do Telegram: 'HTML', 'Markdown' ou 'MarkdownV2'.
     * @return bool Retorna true se todos os envios forem aceitos pela API do Telegram; false caso algum falhe.
     */
    function telegramNotify(string $message, string|array|null $target = null, string $parseMode = 'HTML'): bool
    {
        if (is_array($target)) {
            if (empty($target)) {
                return false;
            }

            $allOk = true;
            foreach ($target as $item) {
                if (!telegramNotify($message, $item, $parseMode)) {
                    $allOk = false;
                }
            }

            return $allOk;
        }

        $token = getOption('telegram_bot_token');
        $trimmedTarget = $target !== null ? trim($target) : '';

        if ($trimmedTarget === '') {
            $destChatId = getOption('telegram_chat_id');
        } else {
            $recipients = getOption('telegram_recipients', []);
            $recipients = is_array($recipients) ? $recipients : [];
            $slug = Str::slug($trimmedTarget);

            $destChatId = $recipients[$trimmedTarget]['chat_id']
                ?? ($slug !== '' ? ($recipients[$slug]['chat_id'] ?? null) : null)
                ?? $trimmedTarget;
        }

        if (empty($token) || empty($destChatId)) {
            Log::warning('Telegram Notifier: Disparo abortado. Token ou Chat ID não configurados.');
            return false;
        }

        try {
            $response = Http::timeout(5)->asJson()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'                  => $destChatId,
                'text'                     => $message,
                'parse_mode'               => $parseMode,
                'disable_web_page_preview' => true,
            ]);

            if (!$response->successful()) {
                Log::error('Telegram Notifier: Erro na resposta da API', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram Notifier: Exceção ao enviar notificação: ' . $e->getMessage());
            return false;
        }
    }
}