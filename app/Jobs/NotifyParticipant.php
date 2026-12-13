<?php

namespace App\Jobs;

use App\Models\Participant;
use DefStudio\Telegraph\Facades\Telegraph;
use DefStudio\Telegraph\Models\TelegraphBot;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class NotifyParticipant implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $participantId) {}

    public function handle(): void
    {
        $claimed = Participant::query()->whereKey($this->participantId)
            ->whereHas('draw', fn ($query) => $query->where('status', 'drawn'))
            ->whereNotNull('recipient_id')
            ->where(function ($query): void {
                $query->where('notification_status', 'pending')
                    ->orWhere(fn ($q) => $q->where('notification_status', 'sending')->where('notification_claimed_at', '<', now()->subMinutes(5)));
            })->update(['notification_status' => 'sending', 'notification_claimed_at' => now()]);

        if (! $claimed) {
            return;
        }

        try {
            $participant = Participant::with('draw')->findOrFail($this->participantId);
            $bot = TelegraphBot::query()->firstOrFail();
            $response = Telegraph::bot($bot)->chat($participant->telegram_id)
                ->message('🎁 Жеребьёвка «'.e($participant->draw->title).'» завершена! Откройте приложение, чтобы узнать, кому вы дарите подарок.')
                ->send();
            if ($response->telegraphError()) {
                throw new RuntimeException('Telegram declined the notification.');
            }
            $participant->forceFill(['notification_status' => 'sent', 'notified_at' => now()])->save();
        } catch (\Throwable $exception) {
            Participant::query()->whereKey($this->participantId)->where('notification_status', 'sending')
                ->update(['notification_status' => 'pending', 'notification_claimed_at' => null]);
            throw $exception;
        }
    }
}
