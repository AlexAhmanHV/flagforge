<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Support\ApiKeyGenerator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provided = (string) $request->header('X-API-Key', '');
        if ($provided === '') {
            return response()->json([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Missing API key.',
                    'details' => [],
                ],
            ], 401);
        }

        $apiKey = ApiKey::query()
            ->active()
            ->where('key_hash', ApiKeyGenerator::hash($provided))
            ->first();

        if (! $apiKey) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Invalid or revoked API key.',
                    'details' => [],
                ],
            ], 403);
        }

        $request->attributes->set('api_key', $apiKey);
        $request->attributes->set('api_key_id', (string) $apiKey->id);

        $apiKey->forceFill(['last_used_at' => now()])->save();

        return $next($request);
    }
}
