<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        config(['queue.default' => 'sync']);
        $user = User::factory()->create();
        $this->token = ApiToken::createTokenForUser($user, 'test');
    }

    public function test_full_flow_post_ticket_then_get_returns_ai_analysis(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/tickets', [
            'title' => 'Billing issue',
            'description' => 'Wrong charge on my invoice. I am frustrated.',
        ]);

        $response->assertStatus(201);
        $id = $response->json('data.id');

        $response = $this->withToken($this->token)->getJson('/api/tickets/' . $id);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.title', 'Billing issue')
            ->assertJsonPath('data.category', 'Billing')
            ->assertJsonPath('data.sentiment', 'Negative')
            ->assertJsonPath('data.urgency', 'High')
            ->assertJsonStructure(['data' => ['suggested_reply']]);
    }

    public function test_mock_ai_infers_technical_category(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/tickets', [
            'title' => 'Bug report',
            'description' => 'Login error when entering credentials',
        ]);

        $response->assertStatus(201);
        $id = $response->json('data.id');

        $response = $this->withToken($this->token)->getJson('/api/tickets/' . $id);
        $response->assertStatus(200)->assertJsonPath('data.category', 'Technical');
    }
}
