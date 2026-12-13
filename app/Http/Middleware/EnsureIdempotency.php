<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Idempotency Engine Middleware (Pilar 2)
 *
 * Mencegah duplikasi transaksi mutasi pada network replay, timeout browser, dan double-click.
 * Kunci cache di-scope per aktor (user ID / IP), metode HTTP, dan path URL agar mustahil terjadi
 * cross-user cache poisoning maupun kebocoran data lintas akun.
 */
class EnsureIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $idempotencyKey = trim((string) $request->header('X-Idempotency-Key', ''));

        if ($idempotencyKey === '') {
            return $next($request);
        }

        $actorScope = $request->user()
            ? 'user:' . $request->user()->id
            : 'guest:' . sha1((string) $request->ip());
        $routeScope = strtoupper($request->method()) . ':' . ltrim($request->path(), '/');
        $cacheKey   = 'idempotency_http_resp:' . hash('sha256', "{$actorScope}|{$routeScope}|{$idempotencyKey}");

        $cached = Cache::get($cacheKey);

        if ($cached) {
            return response($cached['content'], $cached['status'])
                ->header('Content-Type', $cached['content_type'] ?? 'application/json')
                ->header('X-Idempotent-Replay', 'true');
        }

        $response = $next($request);

        // Jangan pernah meng-cache respon streaming atau file biner
        if ($response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return $response;
        }

        // Simpan respon sukses (2xx) ke cache selama 120 detik
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $content = $response->getContent();
            if (is_string($content)) {
                Cache::put($cacheKey, [
                    'content'      => $content,
                    'status'       => $response->getStatusCode(),
                    'content_type' => $response->headers->get('Content-Type', 'application/json'),
                ], 120);
            }
        }

        return $response;
    }
}
