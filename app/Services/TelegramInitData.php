<?php

namespace App\Services;

use DefStudio\Telegraph\Models\TelegraphBot;

class TelegramInitData
{
    /** @return array{id: string, first_name: string, last_name: string} */
    public function verify(string $raw): array
    {
        if ($raw === '' || strlen($raw) > 8192) {
            abort(401);
        }

        parse_str($raw, $data);
        if (! is_array($data) || ! isset($data['hash'], $data['auth_date'], $data['user']) ||
            ! is_string($data['hash']) || ! preg_match('/^[a-f0-9]{64}$/', $data['hash']) ||
            ! ctype_digit((string) $data['auth_date']) || abs(time() - (int) $data['auth_date']) > 3600 ||
            ! is_string($data['user'])) {
            abort(401);
        }

        $token = TelegraphBot::query()->value('token');
        if (! $token) {
            abort(503);
        }

        $hash = $data['hash'];
        unset($data['hash'], $data['signature']);
        if (array_filter($data, fn (mixed $value): bool => ! is_string($value)) !== []) {
            abort(401);
        }
        ksort($data, SORT_STRING);
        $check = implode("\n", array_map(fn (string $key, string $value): string => "$key=$value", array_keys($data), array_values($data)));
        $secret = hash_hmac('sha256', $token, 'WebAppData', true);
        if (! hash_equals($hash, hash_hmac('sha256', $check, $secret))) {
            abort(401);
        }

        $user = json_decode($data['user'], true);
        if (! is_array($user) || ! isset($user['id'], $user['first_name']) ||
            ! ctype_digit((string) $user['id']) || ! is_string($user['first_name']) || $user['first_name'] === '') {
            abort(401);
        }

        return ['id' => (string) $user['id'], 'first_name' => $user['first_name'], 'last_name' => is_string($user['last_name'] ?? null) ? $user['last_name'] : ''];
    }
}
