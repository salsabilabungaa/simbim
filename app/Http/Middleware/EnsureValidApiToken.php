<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidApiToken
{
    /**
     * Handle an incoming API integration request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $envToken = (string) config('simbim.api.token', '');
        $providedToken = $request->bearerToken() ?: (string) $request->header('X-API-Key', '');

        if ($providedToken !== '') {
            $databaseToken = ApiToken::findValidToken($providedToken);

            if ($databaseToken !== null) {
                $databaseToken->markUsed();
                $request->attributes->set('api_token', $databaseToken);

                return $next($request);
            }

            if ($envToken !== '' && hash_equals($envToken, $providedToken)) {
                return $next($request);
            }
        }

        $hasActiveDatabaseToken = ApiToken::query()
            ->where('is_active', true)
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->exists();

        if ($envToken === '' && ! $hasActiveDatabaseToken) {
            return response()->json([
                'message' => 'Token integrasi API belum dikonfigurasi.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json([
            'message' => 'Token API tidak valid atau tidak disertakan.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
