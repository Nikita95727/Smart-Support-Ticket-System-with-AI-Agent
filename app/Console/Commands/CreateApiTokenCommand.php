<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Console\Command;

class CreateApiTokenCommand extends Command
{
    protected $signature = 'api:token {user : User ID or email} {--name= : Token name}';

    protected $description = 'Create a new API bearer token for a user (replaces existing)';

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
        $token = ApiToken::createTokenForUser($user, $name);

        $this->line('API token created for user: ' . $user->email);
        $this->newLine();
        $this->line($token);
        $this->newLine();
        $this->line('Use as: Authorization: Bearer ' . $token);

        return self::SUCCESS;
    }
}
