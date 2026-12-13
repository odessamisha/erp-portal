<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyOneCToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = config('services.onec.token');
        $providedToken = $request->bearerToken(); // Читает заголовок Authorization: Bearer <token>

        if (empty($expectedToken) || !$providedToken || !hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized: invalid or missing API token',
            ], 401);
        }

        return $next($request);
    }
}
