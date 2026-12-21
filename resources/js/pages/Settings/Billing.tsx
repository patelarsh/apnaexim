import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import type { SharedProps, SubscriptionPlanRow } from '@/types';

interface UsageMeterRow {
  metric_key: string;
  entitlement_key: string;
  period_key: string;
  used: number;
  limit: string;
  utilization_pct: number;
  upgrade_recommended: boolean;
}

interface PortabilityRow {
  id: string;
  request_type: string;
  status: string;
  legal_hold: boolean;
  created_at: string;
}

interface ActiveSubscription {
  id: string;
  status: string;
  billing_cycle: string;
  gateway_provider: string;
  plan_version?: number;
  frozen_monthly_price?: string | null;
  frozen_annual_price?: string | null;
  billing_gstin?: string | null;
  billing_address?: string | null;
  trial_ends_at: string | null;
  current_period_end: string | null;
  grace_ends_at: string | null;
  cancelled_at: string | null;
  suspended_at?: string | null;
  plan_code: string;
  plan_name: string;
  monthly_price: string | null;
  annual_price: string | null;
  currency_code: string;
}

interface SubInvoice {
  id: string;
  invoice_number: string;
  total_amount: string;
  currency_code: string;
  status: string;
  issued_at: string;
}

interface SubPayment {
  id: string;
  provider: string;
  provider_payment_id: string | null;
  amount: string;
  currency_code: string;
  status: string;
  created_at: string;
}

export default function SettingsBilling({
  gateway_configured,
  gateway_name,
  plans,
  subscription = null,
  invoices = [],
  payments = [],
  usage = [],
  portability_requests = [],
}: {
  gateway_configured: boolean;
  gateway_name: string;
  plans: SubscriptionPlanRow[];
  subscription?: ActiveSubscription | null;
  invoices?: SubInvoice[];
  payments?: SubPayment[];
  usage?: UsageMeterRow[];
  portability_requests?: PortabilityRow[];
}) {
  const { errors } = usePage<SharedProps>().props;
  const profileForm = useForm({
    billing_gstin: subscription?.billing_gstin ?? '',
    billing_address: subscription?.billing_address ?? '',
  });

  return (
    <AppShell
      title="Subscription & billing"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Billing' }]}
    >
      <Head title="Subscription & Billing" />

      <div className="space-y-5">
        {errors?.billing && (
          <div role="alert" className="border border-[var(--color-danger)] bg-[var(--color-danger-bg)] text-[var(--color-danger)] rounded-[8px] px-4 py-3 text-[13px]">
            {errors.billing}
          </div>
        )}

        <div className="flex flex-wrap items-center justify-between gap-3 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
          <div className="space-y-1">
            <h2 className="text-[15px] font-semibold">Payment provider: {gateway_name}</h2>
            <p className="text-[13px] text-[var(--color-text-muted)]">
              {gateway_configured
                ? 'Razorpay integration is configured via environment credentials. Live billing requires merchant KYC verification.'
                : 'Disabled until Razorpay merchant verification, sandbox/live credentials, and webhook secrets are configured. Stripe remains deferred for future international expansion.'}
            </p>
          </div>
          <StatusTag
            tone={gateway_configured ? 'success' : 'warning'}
            label={gateway_configured ? 'Configured' : 'Not configured'}
          />
        </div>

        {subscription && (
          <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 flex flex-wrap items-center justify-between gap-3">
            <div className="space-y-1 text-[13px]">
              <div className="flex items-center gap-2">
                <span className="font-semibold text-[15px]">Current plan: {subscription.plan_name}</span>
                <StatusTag
                  tone={subscription.status === 'active' ? 'success' : subscription.status === 'grace' ? 'warning' : 'neutral'}
                  label={subscription.status}
                />
              </div>
              <div className="text-[var(--color-text-muted)]">
                Billing cycle: <span className="font-mono">{subscription.billing_cycle}</span>
                {subscription.grace_ends_at && ` | Grace ends: ${subscription.grace_ends_at.slice(0, 10)}`}
                {subscription.trial_ends_at && ` | Trial ends: ${subscription.trial_ends_at.slice(0, 10)}`}
              </div>
            </div>
            <div className="flex items-center gap-2">
              {subscription.status !== 'cancelled' && subscription.status !== 'suspended' ? (
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={() => router.post('/settings/billing/cancel')}
                >
                  Cancel subscription
                </Button>
              ) : (
                <Button
                  variant="primary"
                  size="sm"
                  onClick={() => router.post('/settings/billing/reactivate')}
                >
                  Reactivate subscription
                </Button>
              )}
            </div>
          </div>
        )}

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Billing profile &amp; GSTIN</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                profileForm.post('/settings/billing/profile');
              }}
              className="space-y-3 text-[13px]"
            >
              <div>
                <label htmlFor="billing-gstin" className="block text-[12px] text-[var(--color-text-muted)] mb-1">
                  Organization GSTIN (optional)
                </label>
                <input
                  id="billing-gstin"
                  type="text"
                  value={profileForm.data.billing_gstin}
                  onChange={(e) => profileForm.setData('billing_gstin', e.target.value.toUpperCase())}
                  placeholder="24AABCU9603R1ZM"
                  className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] font-mono"
                />
              </div>
              <div>
                <label htmlFor="billing-address" className="block text-[12px] text-[var(--color-text-muted)] mb-1">
                  Billing address
                </label>
                <input
                  id="billing-address"
                  type="text"
                  value={profileForm.data.billing_address}
                  onChange={(e) => profileForm.setData('billing_address', e.target.value)}
                  className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
                />
              </div>
              <Button type="submit" size="sm" variant="secondary" disabled={profileForm.processing}>
                Save billing profile
              </Button>
            </form>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Data portability &amp; account closure</h2>
            <p className="text-[12px] text-[var(--color-text-muted)]">
              Organization data export and account closure rights remain available regardless of subscription status.
            </p>
            <div className="flex flex-wrap gap-2">
              <Button
                size="sm"
                variant="secondary"
                onClick={() => router.post('/settings/billing/portability', { request_type: 'export' })}
              >
                Request full data export
              </Button>
              <Button
                size="sm"
                variant="secondary"
                onClick={() => router.post('/settings/billing/portability', { request_type: 'account_closure', reason: 'Requested from billing center' })}
              >
                Request account closure
              </Button>
            </div>
            {portability_requests.length > 0 && (
              <ul className="divide-y divide-[var(--color-border)] text-[12px] pt-1">
                {portability_requests.slice(0, 3).map((req) => (
                  <li key={req.id} className="py-1.5 flex items-center justify-between">
                    <span className="font-mono">{req.request_type}</span>
                    <StatusTag tone="neutral" label={req.status} />
                  </li>
                ))}
              </ul>
            )}
          </section>
        </div>

        {usage.length > 0 && (
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
            <div className="px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">Current billing period usage</h2>
            </div>
            <table className="w-full text-left border-collapse text-[12px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2 px-3">Metric</th>
                  <th className="py-2 px-3">Used</th>
                  <th className="py-2 px-3">Entitlement limit</th>
                  <th className="py-2 px-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {usage.map((u) => (
                  <tr key={u.metric_key}>
                    <td className="py-2 px-3 font-mono">{u.metric_key}</td>
                    <td className="py-2 px-3 tabular-nums">{u.used}</td>
                    <td className="py-2 px-3 tabular-nums">{u.limit}</td>
                    <td className="py-2 px-3">
                      <StatusTag
                        tone={u.upgrade_recommended ? 'warning' : 'success'}
                        label={u.upgrade_recommended ? 'Near limit' : 'Within limit'}
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>
        )}

        <section className="space-y-3">
          <h2 className="text-[15px] font-semibold">Configurable subscription plans</h2>
          <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Plan</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Code</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Monthly price</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Annual price</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {plans.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
                      No plans loaded yet. Run PlanSeeder after database initialization.
                    </td>
                  </tr>
                ) : (
                  plans.map((plan) => (
                    <tr key={plan.id}>
                      <td className="py-2.5 px-4 font-medium">{plan.name}</td>
                      <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{plan.code}</td>
                      <td className="py-2.5 px-4 tabular-nums">
                        {plan.monthly_price ? `${plan.currency_code} ${plan.monthly_price}` : 'Unpriced (configure in Admin)'}
                      </td>
                      <td className="py-2.5 px-4 tabular-nums">
                        {plan.annual_price ? `${plan.currency_code} ${plan.annual_price}` : 'Unpriced (configure in Admin)'}
                      </td>
                      <td className="py-2.5 px-4">
                        <StatusTag
                          tone={plan.is_active ? 'success' : 'neutral'}
                          label={plan.is_active ? 'Active' : 'Inactive'}
                        />
                      </td>
                      <td className="py-2.5 px-4 text-right">
                        <Button
                          size="sm"
                          variant="secondary"
                          onClick={() => router.post('/settings/billing/change-plan', { plan_code: plan.code, billing_cycle: 'monthly' })}
                        >
                          Select
                        </Button>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </section>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
            <div className="px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">Subscription invoices</h2>
            </div>
            <table className="w-full text-left border-collapse text-[12px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2 px-3">Number</th>
                  <th className="py-2 px-3">Amount</th>
                  <th className="py-2 px-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {invoices.length === 0 ? (
                  <tr><td colSpan={3} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No invoices yet.</td></tr>
                ) : invoices.map((inv) => (
                  <tr key={inv.id}>
                    <td className="py-2 px-3 font-mono">{inv.invoice_number}</td>
                    <td className="py-2 px-3 tabular-nums">{inv.currency_code} {inv.total_amount}</td>
                    <td className="py-2 px-3"><StatusTag tone={inv.status === 'paid' ? 'success' : 'neutral'} label={inv.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
            <div className="px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">Payment history</h2>
            </div>
            <table className="w-full text-left border-collapse text-[12px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2 px-3">Provider</th>
                  <th className="py-2 px-3">Amount</th>
                  <th className="py-2 px-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {payments.length === 0 ? (
                  <tr><td colSpan={3} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No payments recorded.</td></tr>
                ) : payments.map((p) => (
                  <tr key={p.id}>
                    <td className="py-2 px-3 font-mono">{p.provider}</td>
                    <td className="py-2 px-3 tabular-nums">{p.currency_code} {p.amount}</td>
                    <td className="py-2 px-3"><StatusTag tone={p.status === 'captured' ? 'success' : 'error'} label={p.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>
        </div>
      </div>
    </AppShell>
  );
}
