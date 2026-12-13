<?php

use App\Jobs\NotifyParticipant;
use App\Models\Draw;
use App\Models\Participant;
use App\Models\User;
use App\Services\DrawService;
use DefStudio\Telegraph\Models\TelegraphBot;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    TelegraphBot::create(['token' => '12345:test-token', 'name' => 'Santa']);
});

it('serves mini app assets over HTTPS behind a proxy without trusting forwarded hosts', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'spoofed.example',
            'X-Forwarded-Port' => '1234',
        ])
        ->get('http://santa.example/')
        ->assertOk()
        ->assertSee('https://santa.example/build/assets/', false)
        ->assertDontSee('http://santa.example/build/assets/', false)
        ->assertDontSee('spoofed.example', false);
});

function telegramHeaders(string $id, bool $expired = false): array
{
    $data = [
        'auth_date' => (string) (time() - ($expired ? 7200 : 0)),
        'user' => json_encode(['id' => (int) $id, 'first_name' => 'Alice']),
    ];
    $check = implode("\n", array_map(fn ($key, $value) => "$key=$value", array_keys($data), array_values($data)));
    $data['hash'] = hash_hmac('sha256', $check, hash_hmac('sha256', '12345:test-token', 'WebAppData', true));

    return ['X-Telegram-Init-Data' => http_build_query($data)];
}

it('rejects unsigned and expired telegram data', function (): void {
    Draw::create(['title' => 'Winter', 'deadline' => now()->addDay()]);
    $this->getJson('/api/draws')->assertUnauthorized();
    $this->withHeaders(telegramHeaders('100', true))->getJson('/api/draws')->assertUnauthorized();
    $this->withHeaders(['X-Telegram-Init-Data' => 'user=%7B%22id%22%3A100%7D&hash='.str_repeat('a', 64).'&auth_date='.time()])
        ->getJson('/api/draws')->assertUnauthorized();
});

it('isolates draws and only reveals recipient after the draw', function (): void {
    Bus::fake();
    $first = Draw::create(['title' => 'Winter', 'deadline' => now()->addDay()]);
    $second = Draw::create(['title' => 'Spring', 'deadline' => now()->addDay()]);
    $this->withHeaders(telegramHeaders('100'))->postJson("/api/draws/{$first->id}/join", ['name' => 'Alice', 'wish' => 'A book'])->assertOk();
    $this->withHeaders(telegramHeaders('200'))->postJson("/api/draws/{$first->id}/join", ['name' => 'Alice', 'wish' => 'A scarf'])->assertOk();
    $this->withHeaders(telegramHeaders('300'))->postJson("/api/draws/{$second->id}/join", ['name' => 'Alice', 'wish' => 'Secret'])->assertOk();
    $this->withHeaders(telegramHeaders('100'))->getJson('/api/draws')->assertJsonPath('0.recipient', null);

    $first->update(['deadline' => now()->subMinute()]);
    app(DrawService::class)->close($first);
    app(DrawService::class)->close($first);
    expect($first->fresh()->status)->toBe('drawn');
    expect($first->participants()->whereColumn('id', 'recipient_id')->count())->toBe(0);
    expect($first->participants()->whereNotNull('recipient_id')->count())->toBe(2);
    Bus::assertDispatchedTimes(NotifyParticipant::class, 2);
    $draws = $this->withHeaders(telegramHeaders('100'))->getJson('/api/draws')->assertOk()->assertDontSee('Secret')->json();
    $revealed = collect($draws)->firstWhere('id', $first->id);
    expect($revealed['recipient'])->toBe(['name' => 'Alice', 'wish' => 'A scarf']);
    $this->withHeaders(telegramHeaders('999'))->getJson('/api/draws')->assertDontSee('A scarf')->assertDontSee('Secret');
    $this->withHeaders(telegramHeaders('100'))->postJson("/api/draws/{$first->id}/join", ['name' => 'Alice'])->assertStatus(409);
});

it('closes empty and single-person draws without assignments', function (int $count): void {
    Bus::fake();
    $draw = Draw::create(['title' => 'Winter', 'deadline' => now()->subMinute()]);
    if ($count) {
        $draw->participants()->create(['telegram_id' => '100', 'name' => 'Alice']);
    }
    app(DrawService::class)->close($draw);
    expect($draw->fresh()->status)->toBe('insufficient');
    expect(Participant::query()->whereNotNull('recipient_id')->count())->toBe(0);
    Bus::assertNotDispatched(NotifyParticipant::class);
})->with([0, 1]);

it('accepts a custom participant name and preserves edits instead of reverting to telegram name', function (): void {
    $draw = Draw::create(['title' => 'Winter', 'deadline' => now()->addDay()]);
    $url = "/api/draws/{$draw->id}/join";

    $this->withHeaders(telegramHeaders('100'))->getJson('/api/draws')
        ->assertJsonPath('0.suggested_name', 'Alice')->assertJsonPath('0.name', null);

    $this->withHeaders(telegramHeaders('100'))->postJson($url, ['name' => '  Снежинка  ', 'wish' => 'A book'])->assertOk();
    $this->withHeaders(telegramHeaders('100'))->getJson('/api/draws')
        ->assertJsonPath('0.name', 'Снежинка')->assertJsonPath('0.wish', 'A book');

    $this->withHeaders(telegramHeaders('100'))->postJson($url, ['name' => '  Дед Мороз  ', 'wish' => 'A scarf'])->assertOk();
    expect($draw->participants()->count())->toBe(1);
    expect($draw->participants()->first()->name)->toBe('Дед Мороз');
    $this->withHeaders(telegramHeaders('100'))->getJson('/api/draws')
        ->assertJsonPath('0.name', 'Дед Мороз')->assertJsonPath('0.wish', 'A scarf');
});

it('rejects absent, blank and oversized participant names without changing the existing registration', function (array $payload): void {
    $draw = Draw::create(['title' => 'Winter', 'deadline' => now()->addDay()]);
    $participant = $draw->participants()->create(['telegram_id' => '100', 'name' => 'Original', 'wish' => 'Original wish']);
    $this->withHeaders(telegramHeaders('100'))->postJson("/api/draws/{$draw->id}/join", $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    expect($participant->fresh()->name)->toBe('Original');
    expect($participant->fresh()->wish)->toBe('Original wish');
})->with([
    [['wish' => 'Changed']],
    [['name' => '   ', 'wish' => 'Changed']],
    [['name' => str_repeat('x', 256), 'wish' => 'Changed']],
]);

it('denies the admin panel to ordinary users', function (): void {
    $user = User::factory()->create();
    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
    $user->forceFill(['is_admin' => true])->save();
    expect($user->fresh()->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

it('verifies the webhook secret before processing telegram updates', function (): void {
    config()->set('telegraph.webhook.secret', 'private-test-secret');
    $this->postJson('/telegraph/12345:test-token/webhook', [])->assertForbidden();
    config()->set('telegraph.webhook.secret', null);
    $this->postJson('/telegraph/12345:test-token/webhook', [])->assertStatus(503);
});

it('sends at most one successful notification per participant', function (): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
    $draw = Draw::create(['title' => 'Winter', 'deadline' => now()->subMinute()]);
    $a = $draw->participants()->create(['telegram_id' => '100', 'name' => 'Alice']);
    $b = $draw->participants()->create(['telegram_id' => '200', 'name' => 'Bob']);
    $a->forceFill(['recipient_id' => $b->id])->save();
    $draw->forceFill(['status' => 'drawn'])->save();
    (new NotifyParticipant($a->id))->handle();
    (new NotifyParticipant($a->id))->handle();
    Http::assertSentCount(1);
    expect($a->fresh()->notification_status)->toBe('sent');
});
