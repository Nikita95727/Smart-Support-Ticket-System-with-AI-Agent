# Postman Setup

## 1. Create token

Run `php artisan db:seed` first (if not done yet). Then:

```bash
php artisan api:token 1 --name=postman
# or with expiry: --expires=+30 days
```

Copy the output token (64 chars). Revoke: `php artisan api:token:revoke {id}`.

## 2. Import into Postman

1. **Collection**: File → Import → `TestTaskAIAgent.postman_collection.json`
2. **Environment**: File → Import → `TestTaskAIAgent.postman_environment.json`
3. Select Environment "Local" in the top-right corner
4. Open Environment (eye icon) → paste token into `token` variable
5. For Docker: baseUrl = `http://localhost:8081`

## 3. Scenarios

| # | Request | Expected |
|---|---------|----------|
| 1 | POST Create Ticket | 201 |
| 2 | GET Ticket (with AI) | 200 |
| 3 | POST Technical Ticket | 201 |
| 4 | POST General Ticket | 201 |
| 5 | GET without token | 401 |
| 6 | GET invalid token | 401 |
| 7 | GET non-existent ticket | 404 |
| 8 | POST validation error (empty) | 422 |
| 9 | POST missing title | 422 |

**Note:** run `php artisan queue:work` for AI processing — otherwise category, sentiment, suggested_reply, urgency stay null after creation.
