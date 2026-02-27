<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_tokens_per_user(): void
    {
        $user = User::factory()->create();

        $t1 = ApiToken::createTokenForUser($user, 'token-1');
        $t2 = ApiToken::createTokenForUser($user, 'token-2');

        $this->assertNotSame($t1, $t2);
        $this->assertSame(2, ApiToken::query()->where('user_id', $user->id)->count());

        $found1 = ApiToken::findByToken($t1);
        $found2 = ApiToken::findByToken($t2);
        $this->assertNotNull($found1);
        $this->assertNotNull($found2);
    }

    public function test_expired_token_not_found(): void
    {
        $user = User::factory()->create();
        $token = ApiToken::createTokenForUser($user, 'test', now()->subDay());

        $found = ApiToken::findByToken($token);
        $this->assertNull($found);
    }

    public function test_revoked_token_not_found(): void
    {
        $user = User::factory()->create();
        $token = ApiToken::createTokenForUser($user, 'test');

        $apiToken = ApiToken::findByToken($token);
        $this->assertNotNull($apiToken);
        $apiToken->revoke();

        $found = ApiToken::findByToken($token);
        $this->assertNull($found);
    }
}
