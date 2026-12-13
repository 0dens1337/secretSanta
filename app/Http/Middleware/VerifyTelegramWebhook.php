<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTelegramWebhook
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('telegraph.webhook.secret');
        if (! is_string($secret) || $secret === '') {
            abort(503, 'Telegram webhook secret not configured.');
        }
        if (! hash_equals($secret, $request->header('X-Telegram-Bot-Api-Secret-Token', ''))) {
            abort(403);
        }

        return $next($request);
    }
}
