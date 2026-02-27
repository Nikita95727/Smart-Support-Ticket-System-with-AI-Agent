#!/usr/bin/env bash
set -e

BASE_URL="${BASE_URL:-http://localhost:8081}"

echo "=== Docker smoke test: $BASE_URL ==="

echo -n "1. GET /api/tickets without token (expect 401)... "
code=$(curl -s -o /dev/null -w "%{http_code}" "$BASE_URL/api/tickets")
[ "$code" = "401" ] && echo "OK" || { echo "FAIL (got $code)"; exit 1; }

echo -n "2. Create token... "
TOKEN=$(docker compose exec -T app php artisan tinker --execute="
\$u = \App\Models\User::factory()->create();
echo \App\Models\ApiToken::createTokenForUser(\$u, 'smoke');
" 2>/dev/null | tail -1 | tr -d '\r\n')
[ -n "$TOKEN" ] && echo "OK" || { echo "FAIL"; exit 1; }

echo -n "3. POST /api/tickets... "
resp=$(curl -s -X POST "$BASE_URL/api/tickets" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title":"Smoke test","description":"Billing invoice wrong charge"}')
id=$(echo "$resp" | grep -o '"id":[0-9]*' | head -1 | cut -d: -f2)
[ -n "$id" ] && echo "OK (id=$id)" || { echo "FAIL"; echo "$resp"; exit 1; }

echo -n "4. GET /api/tickets/$id... "
code=$(curl -s -o /dev/null -w "%{http_code}" -H "Authorization: Bearer $TOKEN" "$BASE_URL/api/tickets/$id")
[ "$code" = "200" ] && echo "OK" || { echo "FAIL (got $code)"; exit 1; }

echo -n "5. GET /api/tickets... "
code=$(curl -s -o /dev/null -w "%{http_code}" -H "Authorization: Bearer $TOKEN" "$BASE_URL/api/tickets")
[ "$code" = "200" ] && echo "OK" || { echo "FAIL (got $code)"; exit 1; }

echo "=== All smoke tests passed ==="
