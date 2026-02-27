# Smart Support Ticket System with AI Agent

Backend API where users submit support tickets, and an AI Agent automatically categorizes the ticket, analyzes sentiment, and drafts a response.

## Installation

### Option A: Docker

```bash
docker-compose up -d
docker-compose exec app composer install
docker-compose exec app cp .env.example .env
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate
```

App: http://localhost:8080

### Option B: Local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

**Queue worker** (required for AI processing):
```bash
php artisan queue:work
```

## Migrations

```bash
php artisan migrate
```

## API

All endpoints require Bearer token: `Authorization: Bearer <token>`

Create token: `php artisan api:token 1 --name=postman` (user ID or email)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | /api/tickets | Create ticket. Body: `{ "title": "...", "description": "..." }` |
| GET | /api/tickets/{id} | Get ticket with AI analysis |

## Prompt Strategy

The system prompt instructs the AI to act as a "Helpful Customer Support Agent" and return only valid JSON. Key techniques:

1. **Explicit format**: JSON with exact keys `category`, `sentiment`, `reply`, `urgency` — no markdown, no code blocks.
2. **Allowed values**: Enumerated in the prompt (e.g. category: Technical, Billing, General).
3. **Example output**: A concrete JSON example in the prompt for stable formatting.
4. **Validation**: Response is validated against the schema; invalid JSON falls back to defaults (General, Neutral, Medium).
5. **Stripping**: Markdown code blocks are removed before parsing if the model adds them.
