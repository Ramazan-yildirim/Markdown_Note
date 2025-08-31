<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIdHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        // Preflight isteklerini engelleme
        if ($request->getMethod() === 'OPTIONS') {
            $resp = response('')->setStatusCode(204);
            $resp->headers->set('Access-Control-Allow-Origin', '*');
            $resp->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            $resp->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, X-User-Id');
            $resp->headers->set('Access-Control-Max-Age', '86400');
            return $resp;
        }

        $header = $request->header('X-User-Id');
        if ($header === null || $header === '') {
            return response()->json([
                'message' => 'Unauthorized: X-User-Id header missing',
            ], 401);
        }

        // integer cast ve request'e merge
        if (!ctype_digit((string) $header)) {
            return response()->json([
                'message' => 'Unauthorized: X-User-Id must be an integer',
            ], 401);
        }

        $request->merge(['user_id' => (int) $header]);

        /** @var Response $response */
        $response = $next($request);

        // CORS: X-User-Id başlığını izinli başlıklara ekle
        $existing = $response->headers->get('Access-Control-Allow-Headers');
        $allowHeaders = 'Content-Type, Authorization, X-Requested-With, X-User-Id';
        if ($existing) {
            if (stripos($existing, 'X-User-Id') === false) {
                $allowHeaders = $existing . ', X-User-Id';
            } else {
                $allowHeaders = $existing;
            }
        }
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Headers', $allowHeaders);
        $response->headers->set('Access-Control-Expose-Headers', 'X-User-Id');

        return $response;
    }
}
