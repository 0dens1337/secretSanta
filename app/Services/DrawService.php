<?php

namespace App\Services;

use App\Jobs\NotifyParticipant;
use App\Models\Draw;
use Illuminate\Support\Facades\DB;

class DrawService
{
    public function close(Draw $draw): void
    {
        DB::transaction(function () use ($draw): void {
            $locked = Draw::query()->lockForUpdate()->findOrFail($draw->id);
            if ($locked->status !== 'open' || $locked->deadline->isFuture()) {
                return;
            }

            $participants = $locked->participants()->orderBy('id')->get();
            $count = $participants->count();
            if ($count >= 2) {
                $shift = random_int(1, $count - 1);
                foreach ($participants as $index => $participant) {
                    $participant->recipient_id = $participants[($index + $shift) % $count]->id;
                    $participant->save();
                }
            }
            $locked->forceFill(['status' => $count < 2 ? 'insufficient' : 'drawn', 'drawn_at' => now()])->save();

            if ($count >= 2) {
                foreach ($participants as $participant) {
                    NotifyParticipant::dispatch($participant->id)->afterCommit();
                }
            }
        });
    }
}
