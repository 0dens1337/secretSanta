<?php

namespace App\Providers;

use App\Http\Middleware\VerifyTelegramWebhook;
use App\Services\SantaWebhookHandler;
use Illuminate\Support\ServiceProvider;

class TelegramProvider extends ServiceProvider
{
    public function register(): void
    {
        config()->set('telegraph.webhook.handler', SantaWebhookHandler::class);
        config()->set('telegraph.webhook.middleware', [VerifyTelegramWebhook::class]);
        config()->set('telegraph.webhook.secret_token', config('telegraph.webhook.secret'));
        config()->set('telegraph.security.allow_messages_from_unknown_chats', true);
        config()->set('telegraph.security.store_unknown_chats_in_db', true);
    }
}
