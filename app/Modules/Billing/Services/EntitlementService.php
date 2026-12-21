<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use Illuminate\Support\Facades\DB;

/**
 * Resolves configurable plan and tenant-override feature entitlements without hardcoded limits.
 */
final class EntitlementService
{
    public function valueFor(string $tenantId, string $featureKey): ?string
    {
        $override = DB::table('feature_entitlements')
            ->where('tenant_id', $tenantId)
            ->where('feature_key', $featureKey)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now('UTC'));
            })
            ->select(['value', 'value_type'])
            ->first();

        if ($override !== null) {
            return (string) $override->value;
        }

        $planValue = DB::table('subscriptions')
            ->join('plan_entitlements', 'plan_entitlements.plan_id', '=', 'subscriptions.plan_id')
            ->where('subscriptions.tenant_id', $tenantId)
            ->whereIn('subscriptions.status', ['trial', 'active', 'past_due', 'grace'])
            ->where('plan_entitlements.feature_key', $featureKey)
            ->orderByDesc('subscriptions.created_at')
            ->select(['plan_entitlements.value', 'plan_entitlements.value_type'])
            ->first();

        return $planValue !== null ? (string) $planValue->value : null;
    }

    public function allows(string $tenantId, string $featureKey): bool
    {
        $value = $this->valueFor($tenantId, $featureKey);

        return $value !== null && in_array(strtolower($value), ['1', 'true', 'yes', 'unlimited'], true);
    }

    public function withinLimit(string $tenantId, string $featureKey, int $currentUsage): bool
    {
        $value = $this->valueFor($tenantId, $featureKey);

        if ($value === null) {
            return false;
        }

        if (strtolower($value) === 'unlimited') {
            return true;
        }

        return is_numeric($value) && $currentUsage < (int) $value;
    }
}
