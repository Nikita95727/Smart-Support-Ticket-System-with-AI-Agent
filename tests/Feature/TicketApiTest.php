<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ProcessTicketWithAiJob;
use App\Models\ApiToken;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->token = ApiToken::createTokenForUser($user, 'test');
    }

    public function test_post_tickets_creates_ticket_and_dispatches_job(): void
    {
        Queue::fake();

        $response = $this->withToken($this->token)->postJson('/api/tickets', [
            'title' => 'Login issue',
            'description' => 'I cannot log in to my account.',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'category',
                    'sentiment',
                    'suggested_reply',
                    'urgency',
                    'ai_status',
                    'ai_processed_at',
                    'ai_error',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.title', 'Login issue')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.ai_status', 'pending');

        $this->assertDatabaseHas('tickets', [
            'title' => 'Login issue',
            'description' => 'I cannot log in to my account.',
        ]);

        Queue::assertPushed(ProcessTicketWithAiJob::class);
    }

    public function test_post_tickets_validates_required_fields(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/tickets', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description']);
    }

    public function test_get_tickets_returns_ticket_with_ai_analysis(): void
    {
        $ticket = Ticket::query()->create([
            'title' => 'Billing question',
            'description' => 'Wrong charge on my invoice.',
            'status' => 'open',
            'category' => 'Billing',
            'sentiment' => 'Neutral',
            'suggested_reply' => 'We will look into this.',
            'urgency' => 'Medium',
            'ai_status' => 'done',
        ]);

        $response = $this->withToken($this->token)->getJson('/api/tickets/' . $ticket->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.title', 'Billing question')
            ->assertJsonPath('data.category', 'Billing')
            ->assertJsonPath('data.sentiment', 'Neutral');
    }

    public function test_get_tickets_returns_404_for_missing_ticket(): void
    {
        $response = $this->withToken($this->token)->getJson('/api/tickets/99999');

        $response->assertStatus(404);
    }

    public function test_returns_401_without_token(): void
    {
        $response = $this->getJson('/api/tickets/1');

        $response->assertStatus(401);
    }

    public function test_get_tickets_index_returns_list(): void
    {
        Ticket::query()->create([
            'title' => 'First',
            'description' => 'Desc 1',
            'status' => 'open',
            'ai_status' => 'pending',
        ]);
        Ticket::query()->create([
            'title' => 'Second',
            'description' => 'Desc 2',
            'status' => 'open',
            'ai_status' => 'pending',
        ]);

        $response = $this->withToken($this->token)->getJson('/api/tickets');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
        $titles = collect($response->json('data'))->pluck('title')->all();
        $this->assertContains('First', $titles);
        $this->assertContains('Second', $titles);
    }
}
