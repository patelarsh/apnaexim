<?php

declare(strict_types=1);

namespace App\Modules\Identity\Controllers;

use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final readonly class SecurityController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $currentHash = hash('sha256', $request->session()->getId());

        $sessions = DB::table('user_sessions')
            ->where('user_id', $user?->id)
            ->whereNull('revoked_at')
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(static fn (object $s): array => [
                'id' => (string) $s->id,
                'ip_address' => (string) ($s->ip_address ?? 'Unknown'),
                'user_agent' => (string) ($s->user_agent ?? 'Browser session'),
                'last_seen_at' => (string) $s->last_seen_at,
                'is_current' => hash_equals((string) $s->session_id_hash, $currentHash),
            ])
            ->all();

        $loginHistory = DB::table('login_events')
            ->where('user_id', $user?->id)
            ->orderByDesc('occurred_at')
            ->limit(15)
            ->get(['id', 'outcome', 'ip_address', 'user_agent', 'occurred_at'])
            ->all();

        return Inertia::render('Settings/Security', [
            'sessions' => $sessions,
            'login_history' => $loginHistory,
        ]);
    }

    public function revokeSession(Request $request, string $id): RedirectResponse
    {
        $userId = (string) $request->user()?->id;

        $updated = DB::table('user_sessions')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now('UTC'), 'updated_at' => now('UTC')]);

        if ($updated === 0) {
            abort(404);
        }

        $this->audit->record(action: 'session.revoked', resourceType: 'user_session', resourceId: $id, actorUserId: $userId);

        return redirect()->route('settings.security')->with('success', 'Session revoked.');
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        $userId = (string) $request->user()?->id;
        $currentHash = hash('sha256', $request->session()->getId());

        $count = DB::table('user_sessions')
            ->where('user_id', $userId)
            ->where('session_id_hash', '!=', $currentHash)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now('UTC'), 'updated_at' => now('UTC')]);

        $this->audit->record(
            action: 'session.revoked_all_others',
            resourceType: 'user',
            resourceId: $userId,
            after: ['revoked_count' => $count],
            actorUserId: $userId,
        );

        return redirect()->route('settings.security')->with('success', "Revoked {$count} other session(s).");
    }
}
