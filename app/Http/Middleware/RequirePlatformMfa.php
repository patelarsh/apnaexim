<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces mandatory TOTP MFA on all platform administration routes.
 */
final class RequirePlatformMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! ($user->is_platform_staff ?? false)) {
            abort(403, 'Platform administrator access required.');
        }

        if (empty($user->totp_confirmed_at)) {
            return redirect()->route('mfa.setup')
                ->with('error', 'Two-factor authentication is mandatory for platform administrators.');
        }

        if (! $request->session()->get('mfa_verified_at')) {
            return redirect()->route('mfa.challenge');
        }

        return $next($request);
    }
}
