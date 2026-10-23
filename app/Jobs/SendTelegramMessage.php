<?php

namespace App\Jobs;

use App\Services\TelegramNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Telegram cagrisini kuyruga alir.
 *
 * Neden kuyruk: Telegram'a giden HTTP istegi saniyeler surebilir ve
 * sunucusu yavaslarsa ogrencinin "Talebi gonder" tiklamasi o kadar
 * beklerdi. Kuyruk, bildirimi istegin disina tasir.
 */
class SendTelegramMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $message) {}

    public function handle(TelegramNotifier $telegram): void
    {
        $telegram->send($this->message);
    }
}
