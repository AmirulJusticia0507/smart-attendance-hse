<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyInternalToken
{
    /**
     * Pastikan request berasal dari service internal (Python vision/worker).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.vision.key', '');
        $provided = (string) $request->header('X-Internal-Token', '');
        $normalizedExpected = strtolower(trim($expected));
        $weakProductionKey = config('app.env') === 'production'
            && (strlen(trim($expected)) < 32
                || in_array($normalizedExpected, ['change-me', 'changeme', 'local-development-key', 'secret'], true));

        if ($weakProductionKey) {
            return response()->json(
                ['message' => 'Internal authentication is not configured securely.'],
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json(
                ['message' => 'Invalid or missing internal token.'],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        return $next($request);
    }
}
