<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies OWASP ASVS Level 2 HTTP security headers (never puts frame-ancestors in HTML meta tags).
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $request->headers->get('X-Request-Id') ?: 'req_'.Str::uuid7();
        $nonce = base64_encode(random_bytes(16));

        app()->instance('csp-nonce', $nonce);
        $request->headers->set('X-Request-Id', $requestId);

        /** @var Response $response */
        $response = $next($request);

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('X-Request-Id', $requestId);

        $privatePrefixes = ['dashboard', 'admin', 'settings', 'portal', 'portals', 'api', 'documents', 'finance', 'compliance', 'shipments', 'procurement', 'inventory', 'quality', 'partners', 'products', 'costing', 'commercial', 'masters', 'reports', 'operations', 'integrations', 'automation', 'ai', 'support'];
        $pathFirst = explode('/', ltrim($request->path(), '/'))[0];
        if (app()->environment('local') || in_array($request->getHost(), ['localhost', '127.0.0.1'], true) || in_array($pathFirst, $privatePrefixes, true)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Prevent search indexing of app, admin, API, and verification routes.
        $host = strtolower($request->getHost());
        if (
            str_starts_with($host, 'app.') ||
            str_starts_with($host, 'admin.') ||
            str_starts_with($host, 'api.') ||
            $request->is('admin', 'admin/*', 'api/*', 'dashboard', 'settings/*', 'onboarding', 'verify/*', 'login', 'register', 'forgot-password', 'reset-password*', 'invitations/*', 'mfa/*')
        ) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
