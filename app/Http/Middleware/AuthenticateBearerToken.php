<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateBearerToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization');

        if ($header === null || !str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Missing or invalid Authorization header'], 401);
        }

        $token = substr($header, 7);

        if ($token === '') {
            return response()->json(['message' => 'Missing bearer token'], 401);
        }

        $apiToken = ApiToken::findByToken($token);

        if ($apiToken === null) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $apiToken->touchLastUsed();
        $request->attributes->set('api_token', $apiToken);
        $request->setUserResolver(fn () => $apiToken->user);

        return $next($request);
    }
}
