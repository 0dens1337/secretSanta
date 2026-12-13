<?php

use App\Jobs\NotifyParticipant;
use App\Models\Draw;
use App\Models\Participant;
use App\Services\DrawService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    Draw::query()->where('status', 'open')->where('deadline', '<=', now())
        ->orderBy('id')->chunkById(100, function ($draws): void {
            foreach ($draws as $draw) {
                app(DrawService::class)->close($draw);
            }
        });
    Participant::query()->whereHas('draw', fn ($query) => $query->where('status', 'drawn'))
        ->whereNotNull('recipient_id')->where(function ($query): void {
            $query->where('notification_status', 'pending')
                ->orWhere(fn ($q) => $q->where('notification_status', 'sending')->where('notification_claimed_at', '<', now()->subMinutes(5)));
        })->chunkById(100, function ($participants): void {
            foreach ($participants as $participant) {
                NotifyParticipant::dispatch($participant->id);
            }
        });
})->everyMinute()->name('secret-santa-draws')->withoutOverlapping();
