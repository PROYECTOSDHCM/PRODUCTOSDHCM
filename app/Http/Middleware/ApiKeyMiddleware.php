<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawKey = $request->header('X-API-Key');

        if (empty($rawKey)) {
            return response()->json([
                'error' => 'API key missing. Provide the X-API-Key header.',
            ], 401);
        }

        $apiKey = ApiKey::with('user')->where('key', $rawKey)->first();

        if ($apiKey === null) {
            return response()->json([
                'error' => 'Invalid API key.',
            ], 401);
        }

        $apiKey->updateQuietly(['last_used_at' => now()]);

        Auth::login($apiKey->user);

        return $next($request);
    }
}
