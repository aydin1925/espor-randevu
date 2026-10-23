<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Telegram Bot API'ye mesaj gonderir.
 *
 * Ayar yoksa sessizce atlar: sistem Telegram olmadan da calismali.
 * Gonderim basarisiz olursa hata firlatmaz, loglar - bir bildirimin
 * gitmemesi randevu akisini durdurmamali.
 */
class TelegramNotifier
{
    public function isConfigured(): bool
    {
        return filled(config('espor.telegram.bot_token'))
            && filled(config('espor.telegram.chat_id'));
    }

    public function send(string $message): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $token = (string) config('espor.telegram.bot_token');

        try {
            $response = Http::timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => config('espor.telegram.chat_id'),
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Telegram bildirimi gonderilemedi.', [
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        if ($response->failed()) {
            Log::warning('Telegram bildirimi reddedildi.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        }

        return true;
    }
}
