<?php

declare(strict_types=1);

namespace App\Modules\Billing\Controllers;

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class SubscriptionBillingController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly PaymentGatewayInterface $gateway,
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
                's.trial_ends_at',
                's.current_period_end',
                's.grace_ends_at',
                's.cancelled_at',
                'p.code as plan_code',
                'p.name as plan_name',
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

        return Inertia::render('Settings/Billing', [
            'gateway_configured' => $this->gateway->isConfigured(),
            'gateway_name' => $this->gateway->isConfigured() ? ucfirst($this->gateway->providerName()).' (Sandbox/Configured)' : 'Razorpay (India)',
            'plans' => DB::table('subscription_plans')->orderBy('sort_order')->get()->all(),
            'subscription' => $subscription,
            'invoices' => $invoices,
            'payments' => $payments,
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

        return back()->withErrors([
            'billing' => 'Plan switch requires a mapped Razorpay plan_id in platform billing configuration.',
        ]);
    }
}
