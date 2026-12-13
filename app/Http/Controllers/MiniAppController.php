<?php

namespace App\Http\Controllers;

use App\Models\Draw;
use App\Services\TelegramInitData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MiniAppController extends Controller
{
    public function index(): View
    {
        return view('mini-app');
    }

    public function draws(Request $request, TelegramInitData $telegram): JsonResponse
    {
        $user = $telegram->verify($request->header('X-Telegram-Init-Data', ''));
        $draws = Draw::query()->where('status', 'open')->where('deadline', '>', now())
            ->orWhereHas('participants', fn ($query) => $query->where('telegram_id', $user['id']))
            ->withCount('participants')->orderByDesc('deadline')->get();

        return response()->json($draws->map(function (Draw $draw) use ($user): array {
            $participant = $draw->participants()->where('telegram_id', $user['id'])->with('recipient')->first();

            return [
                'id' => $draw->id,
                'title' => $draw->title,
                'description' => $draw->description,
                'deadline' => $draw->deadline->toIso8601String(),
                'status' => $draw->status === 'open' && $draw->deadline->isPast() ? 'closed' : $draw->status,
                'participants_count' => $draw->participants_count,
                'joined' => (bool) $participant,
                'name' => $participant?->name,
                'suggested_name' => $user['first_name'],
                'wish' => $participant?->wish,
                'recipient' => $draw->status === 'drawn' && $participant?->recipient ? [
                    'name' => $participant->recipient->name,
                    'wish' => $participant->recipient->wish,
                ] : null,
            ];
        }));
    }

    public function join(Request $request, Draw $draw, TelegramInitData $telegram): JsonResponse
    {
        $user = $telegram->verify($request->header('X-Telegram-Init-Data', ''));
        if (is_string($request->input('name'))) {
            $request->merge(['name' => preg_replace('/^\s+|\s+$/u', '', $request->input('name'))]);
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'wish' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($draw, $user, $validated): void {
            $locked = Draw::query()->lockForUpdate()->findOrFail($draw->id);
            abort_unless($locked->status === 'open' && $locked->deadline->isFuture(), 409, 'Регистрация закрыта');
            $locked->participants()->updateOrCreate(
                ['telegram_id' => $user['id']],
                ['name' => $validated['name'], 'wish' => $validated['wish'] ?? null],
            );
        });

        return response()->json(['ok' => true]);
    }
}
