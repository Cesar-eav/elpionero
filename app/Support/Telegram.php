<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Avisos al grupo del equipo (TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID).
 * El texto va con parse_mode HTML: quien llama debe escapar con e() lo que escribió el público.
 */
class Telegram
{
    public static function enviar(string $html, string $origen = 'telegram'): bool
    {
        $token = config('services.telegram.token');
        $chatId = config('services.telegram.chat_id');

        if (! $token || ! $chatId) {
            Log::warning("[{$origen}] faltan TELEGRAM_BOT_TOKEN o TELEGRAM_CHAT_ID");
            return false;
        }

        try {
            $response = Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => trim($html),
                'parse_mode' => 'HTML',
            ]);
        } catch (\Throwable $e) {
            Log::warning("[{$origen}] Telegram no respondió", ['error' => $e->getMessage()]);
            return false;
        }

        if ($response->failed()) {
            Log::warning("[{$origen}] envío falló", ['response' => $response->body()]);
            return false;
        }

        return true;
    }
}
