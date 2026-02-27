<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ApiToken;
use Illuminate\Console\Command;

class RevokeApiTokenCommand extends Command
{
    protected $signature = 'api:token:revoke {token_id : API token ID to revoke}';

    protected $description = 'Revoke an API token by ID';

    public function handle(): int
    {
        $id = (int) $this->argument('token_id');
        $apiToken = ApiToken::query()->find($id);

        if ($apiToken === null) {
            $this->error('Token not found.');
            return self::FAILURE;
        }

        if ($apiToken->revoked_at !== null) {
            $this->warn('Token already revoked.');
            return self::SUCCESS;
        }

        $apiToken->revoke();
        $this->info('Token revoked.');

        return self::SUCCESS;
    }
}
