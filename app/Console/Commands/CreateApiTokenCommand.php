<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Console\Command;

class CreateApiTokenCommand extends Command
{
    protected $signature = 'api:token {user : User ID or email} {--name= : Token name} {--expires= : Expiry (e.g. +30 days, 2025-12-31)}';

    protected $description = 'Create a new API bearer token for a user';

    public function handle(): int
    {
        $userInput = $this->argument('user');
        $user = is_numeric($userInput)
            ? User::query()->find($userInput)
            : User::query()->where('email', $userInput)->first();

        if ($user === null) {
            $this->error('User not found.');
            return self::FAILURE;
        }

        $name = $this->option('name');
        $expiresInput = $this->option('expires');
        $expiresAt = $expiresInput !== null ? \Carbon\Carbon::parse($expiresInput) : null;
        $token = ApiToken::createTokenForUser($user, $name, $expiresAt);

        $this->line('API token created for user: ' . $user->email);
        $this->newLine();
        $this->line($token);
        $this->newLine();
        $this->line('Use as: Authorization: Bearer ' . $token);

        return self::SUCCESS;
    }
}
