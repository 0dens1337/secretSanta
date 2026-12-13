<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('santa:grant-admin {email : Email of an existing Filament user}')]
#[Description('Grant Secret Santa admin access to an existing user')]
class GrantSantaAdmin extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('User not found. Create them with php artisan make:filament-user first.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info('Admin access granted.');

        return self::SUCCESS;
    }
}
