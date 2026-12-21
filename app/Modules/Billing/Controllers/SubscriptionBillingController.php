<?php

declare(strict_types=1);

namespace App\Modules\Billing\Controllers;

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use App\Modules\Billing\Services\UsageMeteringService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class SubscriptionBillingController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly PaymentGatewayInterface $gateway,
        private readonly UsageMeteringService $usage,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenantId = $this->context->tenantId();

        $subscription = DB::table('subscriptions as s')
            ->join('subscription_plans as p', 'p.id', '=', 's.plan_id')
            ->where('s.tenant_id', $tenantId)
            ->select([
                's.id',
                's.status',
                's.billing_cycle',
                's.gateway_provider',
                's.plan_version',
                's.frozen_monthly_price',
                's.frozen_annual_price',
                's.billing_gstin',
                's.billing_address',
                's.trial_ends_at',
                's.current_period_end',
                's.grace_ends_at',
                's.cancelled_at',
                's.suspended_at',
                'p.code as plan_code',
                'p.name as plan_name',
                'p.version as latest_plan_version',
                'p.monthly_price',
                'p.annual_price',
                'p.currency_code',
            ])
            ->orderByDesc('s.created_at')
            ->first();

        $invoices = DB::table('subscription_invoices')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('issued_at')
            ->limit(25)
            ->get()
            ->all();

        $payments = DB::table('subscription_payments')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->all();

        $refunds = DB::table('subscription_refunds')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->all();

        $portabilityRequests = DB::table('data_portability_requests')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->all();

        $addons = DB::table('subscription_addons')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->all();

        $tenantAddons = DB::table('tenant_addons as ta')
            ->join('subscription_addons as sa', 'sa.id', '=', 'ta.addon_id')
            ->where('ta.tenant_id', $tenantId)
            ->select(['ta.id', 'ta.quantity', 'ta.status', 'ta.activated_at', 'sa.code', 'sa.name', 'sa.feature_key'])
            ->get()
            ->all();

        return Inertia::render('Settings/Billing', [
            'gateway_configured' => $this->gateway->isConfigured(),
            'gateway_name' => $this->gateway->isConfigured() ? ucfirst($this->gateway->providerName()).' (Sandbox/Configured)' : 'Razorpay (India)',
            'plans' => DB::table('subscription_plans')->orderBy('sort_order')->get()->all(),
            'subscription' => $subscription,
            'invoices' => $invoices,
            'payments' => $payments,
            'refunds' => $refunds,
            'usage' => $this->usage->summary($tenantId),
            'addons' => $addons,
            'tenant_addons' => $tenantAddons,
            'portability_requests' => $portabilityRequests,
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $sub = DB::table('subscriptions')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->first();

        abort_if($sub === null, 404);

        if ($this->gateway->isConfigured() && ! empty($sub->gateway_subscription_id)) {
            $this->gateway->cancelSubscription((string) $sub->gateway_subscription_id, true);
        }

        DB::table('subscriptions')
            ->where('tenant_id', $tenantId)
            ->where('id', $sub->id)
            ->update(['status' => 'cancelled', 'cancelled_at' => now('UTC'), 'updated_at' => now('UTC')]);

        $this->audit->record(
            action: 'billing.subscription.cancelled',
            resourceType: 'subscription',
            resourceId: (string) $sub->id,
            tenantId: $tenantId,
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null,
        );

        return back()->with('success', 'Subscription marked for cancellation.');
    }

    public function changePlan(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'plan_code' => ['required', 'string', 'max:48'],
            'billing_cycle' => ['required', 'in:monthly,annual'],
        ]);

        if (! $this->gateway->isConfigured()) {
            return back()->withErrors([
                'billing' => 'Online checkout is disabled until Razorpay sandbox credentials and merchant verification are configured.',
            ]);
        }

        $plan = DB::table('subscription_plans')->where('code', $validated['plan_code'])->where('is_active', true)->first();
        abort_if($plan === null, 404);

        $razorpayPlanId = $validated['billing_cycle'] === 'annual'
            ? (string) ($plan->razorpay_annual_plan_id ?? '')
            : (string) ($plan->razorpay_monthly_plan_id ?? '');

        if ($razorpayPlanId === '') {
            return back()->withErrors([
                'billing' => 'Plan switch requires a mapped Razorpay plan_id in platform billing configuration.',
            ]);
        }

        $result = $this->gateway->createSubscription(
            tenantId: $tenantId,
            planCode: (string) $plan->code,
            billingCycle: $validated['billing_cycle'],
            metadata: ['razorpay_plan_id' => $razorpayPlanId],
        );

        DB::table('subscriptions')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(1)
            ->update([
                'plan_id' => $plan->id,
                'plan_version' => $plan->version ?? 1,
                'billing_cycle' => $validated['billing_cycle'],
                'gateway_subscription_id' => $result['gateway_subscription_id'],
                'frozen_monthly_price' => $plan->monthly_price,
                'frozen_annual_price' => $plan->annual_price,
                'updated_at' => now('UTC'),
            ]);

        $this->audit->record(
            action: 'billing.plan.switched',
            resourceType: 'subscription',
            resourceId: (string) $plan->id,
            tenantId: $tenantId,
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null,
        );

        return back()->with('success', 'Subscription checkout initiated.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'billing_gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'billing_address' => ['nullable', 'string', 'max:500'],
        ]);

        DB::table('subscriptions')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(1)
            ->update([
                'billing_gstin' => $validated['billing_gstin'] ?? null,
                'billing_address' => $validated['billing_address'] ?? null,
                'updated_at' => now('UTC'),
            ]);

        $this->audit->record(
            action: 'billing.profile.updated',
            resourceType: 'subscription',
            resourceId: $tenantId,
            tenantId: $tenantId,
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null,
        );

        return back()->with('success', 'Billing profile updated.');
    }

    public function reactivate(): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $sub = DB::table('subscriptions')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->first();

        abort_if($sub === null, 404);

        DB::table('subscriptions')
            ->where('tenant_id', $tenantId)
            ->where('id', $sub->id)
            ->update([
                'status' => 'active',
                'cancelled_at' => null,
                'suspended_at' => null,
                'reactivated_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

        $this->audit->record(
            action: 'billing.subscription.reactivated',
            resourceType: 'subscription',
            resourceId: (string) $sub->id,
            tenantId: $tenantId,
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null,
        );

        return back()->with('success', 'Subscription reactivated.');
    }

    public function requestPortability(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'request_type' => ['required', 'in:export,account_closure'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        // Data export & account closure rights remain available regardless of subscription status.
        $id = (string) Str::uuid7();
        DB::table('data_portability_requests')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'request_type' => $validated['request_type'],
            'status' => 'requested',
            'legal_hold' => false,
            'reason' => $validated['reason'] ?? null,
            'requested_by' => (string) auth()->id(),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record(
            action: 'privacy.portability.requested',
            resourceType: 'data_portability_request',
            resourceId: $id,
            tenantId: $tenantId,
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null,
        );

        return back()->with('success', 'Portability request recorded for compliance processing.');
    }
}
