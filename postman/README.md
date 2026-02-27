# Postman Setup

## 1. Создать токен

Сначала `php artisan db:seed` (если ещё не запускал). Затем:

```bash
php artisan api:token 1 --name=postman
```

Скопируй выведенный токен (64 символа).

## 2. Импорт в Postman

1. **Collection**: File → Import → `TestTaskAIAgent.postman_collection.json`
2. **Environment**: File → Import → `TestTaskAIAgent.postman_environment.json`
3. Выбери Environment "Local" в правом верхнем углу
4. Открой Environment (иконка глаза) → вставь токен в переменную `token`
5. При Docker: baseUrl = `http://localhost:8081`

## 3. Сценарии

| # | Запрос | Ожидание |
|---|--------|----------|
| 1 | POST Create Ticket | 201 |
| 2 | GET Ticket (with AI) | 200 |
| 3 | POST Technical Ticket | 201 |
| 4 | POST General Ticket | 201 |
| 5 | GET without token | 401 |
| 6 | GET invalid token | 401 |
| 7 | GET non-existent ticket | 404 |
| 8 | POST validation error (empty) | 422 |
| 9 | POST missing title | 422 |

**Важно:** для обработки AI запусти `php artisan queue:work` — иначе поля category, sentiment, suggested_reply, urgency будут null после создания.
