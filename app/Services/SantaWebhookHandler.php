<?php

namespace App\Services;

use DefStudio\Telegraph\Handlers\WebhookHandler;

class SantaWebhookHandler extends WebhookHandler
{
    public function start(): void
    {
        $this->chat->message('🎁 Добро пожаловать в Тайного Санту! Откройте мини-приложение через кнопку меню бота, чтобы вступить в розыгрыш.')->send();
    }
}
