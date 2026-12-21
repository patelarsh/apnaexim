<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Atomic subscription usage metering & backend entitlement enforcement.
 */
final readonly class UsageMeteringService
{
    public const METRIC_MAP = [
        'users.active' => 'users.max',
        'branches.active' => 'branches.max',
        'documents.monthly' => 'documents.monthly',
        'storage.bytes' => 'storage.bytes',
        'api.requests' => 'api.requests.monthly',
        'automation.executions' => 'automation.monthly',
        'ai.requests' => 'ai.requests.monthly',
        'ai.tokens' => 'ai.tokens.monthly',
        'portal.users' => 'portal.users.max',
        'integration.syncs' => 'integrations.syncs.monthly',
    ];

    public function __construct(
        private EntitlementService $entitlements,
    ) {}

    public function currentPeriodKey(): string
    {
        return now('UTC')->format('Y-m');
    }

    /**
     * Atomically record usage and enforce hard limits on the backend.
     */
    public function recordUsage(
        string $tenantId,
        string $metricKey,
        int $delta = 1,
        ?string $periodKey = null,
        bool $enforceHardLimit = true,
    ): int {
        if ($delta <= 0) {
            return $this->getUsage($tenantId, $metricKey, $periodKey);
        }

        $period = $periodKey ?? $this->currentPeriodKey();
        $entitlementKey = self::METRIC_MAP[$metricKey] ?? $metricKey;
        $limitValue = $this->entitlements->valueFor($tenantId, $entitlementKey);

        // Add any active tenant add-on increments.
        $addonIncrement = (int) DB::table('tenant_addons as ta')
            ->join('subscription_addons as sa', 'sa.id', '=', 'ta.addon_id')
            ->where('ta.tenant_id', $tenantId)
            ->where('ta.status', 'active')
            ->where('sa.feature_key', $entitlementKey)
            ->selectRaw('COALESCE(SUM(ta.quantity * sa.quantity_increment), 0) as extra')
            ->value('extra');

        $hardLimit = null;
        if ($limitValue !== null && strtolower($limitValue) !== 'unlimited' && is_numeric($limitValue)) {
            $hardLimit = (int) $limitValue + $addonIncrement;
        }

        return DB::transaction(function () use ($tenantId, $metricKey, $period, $delta, $hardLimit, $enforceHardLimit): int {
            $row = DB::table('usage_meters')
                ->where('tenant_id', $tenantId)
                ->where('metric_key', $metricKey)
                ->where('period_key', $period)
                ->lockForUpdate()
                ->first();

            $current = $row !== null ? (int) $row->used_count : 0;
            $next = $current + $delta;

            if ($enforceHardLimit && $hardLimit !== null && $next > $hardLimit) {
                throw new DomainException("Usage limit exceeded for {$metricKey} ({$current}/{$hardLimit}). Please upgrade your plan or request an override.");
            }

            $softLimit = $hardLimit !== null ? (int) floor($hardLimit * 0.8) : null;

            if ($row === null) {
                DB::table('usage_meters')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'metric_key' => $metricKey,
                    'period_key' => $period,
                    'used_count' => $next,
                    'soft_limit' => $softLimit,
                    'hard_limit' => $hardLimit,
                    'alert_sent_at' => ($softLimit !== null && $next >= $softLimit) ? now('UTC') : null,
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);
            } else {
                DB::table('usage_meters')
                    ->where('id', $row->id)
                    ->update([
                        'used_count' => $next,
                        'soft_limit' => $softLimit,
                        'hard_limit' => $hardLimit,
                        'alert_sent_at' => $row->alert_sent_at ?? (($softLimit !== null && $next >= $softLimit) ? now('UTC') : null),
                        'updated_at' => now('UTC'),
                    ]);
            }

            return $next;
        });
    }

    public function getUsage(string $tenantId, string $metricKey, ?string $periodKey = null): int
    {
        $period = $periodKey ?? $this->currentPeriodKey();

        return (int) DB::table('usage_meters')
            ->where('tenant_id', $tenantId)
            ->where('metric_key', $metricKey)
            ->where('period_key', $period)
            ->value('used_count');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function summary(string $tenantId, ?string $periodKey = null): array
    {
        $period = $periodKey ?? $this->currentPeriodKey();
        $meters = DB::table('usage_meters')
            ->where('tenant_id', $tenantId)
            ->where('period_key', $period)
            ->get()
            ->keyBy('metric_key');

        $out = [];
        foreach (self::METRIC_MAP as $metricKey => $entitlementKey) {
            $limitRaw = $this->entitlements->valueFor($tenantId, $entitlementKey);
            $meter = $meters->get($metricKey);
            $used = $meter !== null ? (int) $meter->used_count : 0;
            $limit = ($limitRaw !== null && is_numeric($limitRaw)) ? (int) $limitRaw : null;
            $pct = ($limit !== null && $limit > 0) ? (int) min(100, round(($used / $limit) * 100)) : 0;

            $out[] = [
                'metric_key' => $metricKey,
                'entitlement_key' => $entitlementKey,
                'period_key' => $period,
                'used' => $used,
                'limit' => $limitRaw ?? 'not_configured',
                'utilization_pct' => $pct,
                'upgrade_recommended' => $limit !== null && $used >= (int) floor($limit * 0.8),
            ];
        }

        return $out;
    }
}
