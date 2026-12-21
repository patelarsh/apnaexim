<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Prune expired unaccepted invitations and expire overdue support access grants.
Schedule::call(function (): void {
    DB::table('support_access_grants')
        ->where('status', 'approved')
        ->where('expires_at', '<=', now('UTC'))
        ->update(['status' => 'expired', 'updated_at' => now('UTC')]);
})->everyFiveMinutes()->name('expire-support-access-grants');
