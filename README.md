# Smart Support Ticket System with AI Agent

Backend API where users submit support tickets, and an AI Agent automatically categorizes the ticket, analyzes sentiment, and drafts a response.

## Installation

### Option A: Docker

```bash
docker compose up -d
docker compose exec app composer install
docker compose exec app cp .env.example .env
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

App: http://localhost:8081 (ports 8081, 5433, 6380 if 8080/5432/6379 are in use)

### Option B: Local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

**Queue worker** (required for AI processing):
```bash
php artisan queue:work
```

## Testing

```bash
# Run all tests (local or Docker)
php artisan test

# Run tests in Docker
make test-docker
# or: docker compose exec app php artisan test

# Smoke test against running Docker API
make smoke
# or: ./scripts/docker-smoke-test.sh
```

## Migrations

```bash
php artisan migrate
```

## API

All endpoints require Bearer token: `Authorization: Bearer <token>`

Create token: `php artisan api:token 1 --name=postman` (user ID or email). Optional: `--expires=+30 days`. Revoke: `php artisan api:token:revoke {id}`. Multiple tokens per user supported.

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | /api/tickets | Create ticket. Body: `{ "title": "...", "description": "..." }` |
| GET | /api/tickets | List all tickets |
| GET | /api/tickets/{id} | Get ticket with AI analysis |

Response includes `ai_status` (`pending` | `done` | `failed`), `ai_processed_at`, `ai_error` (when failed).

## Prompt Strategy

The system prompt instructs the AI to act as a "Helpful Customer Support Agent" and return only valid JSON. Key techniques:

1. **Explicit format**: JSON with exact keys `category`, `sentiment`, `reply`, `urgency` — no markdown, no code blocks.
2. **Allowed values**: Enumerated in the prompt (e.g. category: Technical, Billing, General).
3. **Example output**: A concrete JSON example in the prompt for stable formatting.
4. **Validation**: Response is validated against the schema; invalid JSON falls back to defaults (General, Neutral, Medium).
5. **Stripping**: Markdown code blocks are removed before parsing if the model adds them.
